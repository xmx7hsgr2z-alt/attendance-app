import * as faceapi from "@vladmandic/face-api";

const instances = new Map();
let modelPromise = null;
let loadedModelUrl = "";

async function ensureFaceApi(modelUrl) {
    if (!modelPromise || loadedModelUrl !== modelUrl) {
        loadedModelUrl = modelUrl;
        modelPromise = (async () => {
            await configureBackend();
            await Promise.all([
                faceapi.nets.ssdMobilenetv1.loadFromUri(modelUrl),
                faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl),
                faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl),
            ]);
        })();
    }

    return modelPromise;
}

async function configureBackend() {
    try {
        await faceapi.tf.setBackend("webgl");
    } catch (error) {
        await faceapi.tf.setBackend("cpu");
    }

    await faceapi.tf.ready();

    if (faceapi.tf?.env?.().flagRegistry?.CANVAS2D_WILL_READ_FREQUENTLY) {
        faceapi.tf.env().set("CANVAS2D_WILL_READ_FREQUENTLY", true);
    }
}

function createShell(element, options) {
    element.innerHTML = `
        <div class="local-face-shell">
            <div class="camera-stage">
                <video class="camera-preview" autoplay muted playsinline></video>
                <canvas class="camera-overlay"></canvas>
            </div>
            <div class="camera-copy">
                ${options.title ? `<h3>${escapeHtml(options.title)}</h3>` : ""}
                ${options.instruction ? `<p>${escapeHtml(options.instruction)}</p>` : ""}
                <p class="camera-status">Loading local face models and camera...</p>
            </div>
            <div class="camera-controls">
                <button type="button" class="primary-button camera-capture-button">Capture</button>
                <button type="button" class="ghost-button camera-cancel-button">Cancel</button>
            </div>
        </div>
    `;

    return {
        video: element.querySelector("video"),
        canvas: element.querySelector("canvas"),
        status: element.querySelector(".camera-status"),
        captureButton: element.querySelector(".camera-capture-button"),
        cancelButton: element.querySelector(".camera-cancel-button"),
    };
}

async function mount(element, options) {
    if (!element) {
        throw new Error("A target element is required for the local face capture widget.");
    }

    unmount(element);

    const refs = createShell(element, options);
    const instance = {
        busy: false,
        destroyed: false,
        element,
        options,
        refs,
        previewTimer: null,
        stream: null,
    };

    instances.set(element, instance);

    refs.captureButton.disabled = true;
    refs.cancelButton.addEventListener("click", () => {
        options.onCancel?.();
        unmount(element);
    });

    try {
        refs.status.textContent = "Loading local face models...";
        await ensureFaceApi(options.modelUrl);

        refs.status.textContent = "Starting camera...";
        instance.stream = await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: {
                facingMode: "user",
                width: { ideal: 1280 },
                height: { ideal: 720 },
            },
        });

        refs.video.srcObject = instance.stream;
        await waitForVideo(refs.video);

        refs.canvas.width = refs.video.videoWidth;
        refs.canvas.height = refs.video.videoHeight;
        refs.captureButton.disabled = false;
        refs.status.textContent = "Face detected? Keep centered and press capture.";

        refs.captureButton.addEventListener("click", async () => {
            if (instance.busy) {
                return;
            }

            instance.busy = true;
            refs.captureButton.disabled = true;

            try {
                refs.status.textContent = "Capturing clean frames...";
                const capture = await captureBurst(instance);
                refs.status.textContent = `Capture ready. Quality ${capture.quality.toFixed(1)}.`;
                await options.onCapture?.(capture);
            } catch (error) {
                refs.status.textContent = error?.message || "Face capture failed.";
                options.onError?.(error);
            } finally {
                instance.busy = false;
                if (!instance.destroyed) {
                    refs.captureButton.disabled = false;
                }
            }
        });

        instance.previewTimer = window.setInterval(async () => {
            if (instance.busy || instance.destroyed) {
                return;
            }

            try {
                const preview = await analyzeFrame(instance);
                drawOverlay(refs.canvas, preview);
                refs.status.textContent = `Face ready. Score ${preview.detectorScore.toFixed(2)} | Quality ${preview.quality.toFixed(1)}`;
            } catch (error) {
                drawOverlay(refs.canvas, null);
                refs.status.textContent = error?.message || "Align one face inside the camera frame.";
            }
        }, 700);
    } catch (error) {
        console.error('[FaceCapture] Camera/Media Error:', {
            name: error.name,
            message: error.message,
            stack: error.stack,
            isSecureContext: window.isSecureContext,
            userAgent: navigator.userAgent.substring(0, 100)
        });
        
        let userMessage = 'Camera failed to start.';
        if (error.name === 'NotAllowedError') {
            userMessage = 'Camera permission denied. Enable in browser/site settings.';
        } else if (!window.isSecureContext) {
            userMessage = 'HTTPS required. Use https://localhost/attendance-app (accept cert warning).';
        } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
            userMessage = 'No camera detected. Check device connection.';
        } else if (error.name === 'NotReadableError') {
            userMessage = 'Camera in use by another app.';
        } else if (error.name === 'OverconstrainedError') {
            userMessage = 'No camera matches requirements. Try different device.';
        }
        
        refs.status.textContent = userMessage;
        options.onError?.(error);
    }
}

async function captureBurst(instance) {
    const burstFrames = Math.max(1, Number(instance.options.burstFrames || 3));
    const samples = [];

    for (let index = 0; index < burstFrames; index += 1) {
        if (index > 0) {
            await delay(200);
        }

        samples.push(await analyzeFrame(instance));
    }

    return mergeSamples(samples);
}

async function analyzeFrame(instance) {
    const { refs, options } = instance;

    if (!refs.video || refs.video.readyState < 2) {
        throw new Error("Camera is not ready yet.");
    }

    const detectionOptions = new faceapi.SsdMobilenetv1Options({
        minConfidence: Number(options.minimumScore || 0.5),
        maxResults: 2,
    });

    const results = await faceapi
        .detectAllFaces(refs.video, detectionOptions)
        .withFaceLandmarks()
        .withFaceDescriptors();

    if (!results.length) {
        throw new Error("No face detected. Move closer and face the camera directly.");
    }

    if (results.length > 1) {
        throw new Error("Only one face should be visible during capture.");
    }

    const result = results[0];
    const box = result.detection.box;
    const detectorScore = Number(result.detection.score || 0);
    const centerOffset = normalizedCenterOffset(box, refs.video.videoWidth, refs.video.videoHeight);
    const quality = scoreQuality({
        box,
        centerOffset,
        detectorScore,
        width: refs.video.videoWidth,
        height: refs.video.videoHeight,
    });

    return {
        descriptor: Array.from(result.descriptor || []),
        snapshot: videoSnapshot(refs.video),
        detectorScore,
        faceCount: 1,
        boxWidth: box.width,
        boxHeight: box.height,
        centerOffset,
        quality,
        box,
    };
}

function mergeSamples(samples) {
    const descriptorLength = samples[0].descriptor.length;
    const averagedDescriptor = Array.from({ length: descriptorLength }, (_, index) => {
        const total = samples.reduce((sum, sample) => sum + Number(sample.descriptor[index] || 0), 0);
        return Number((total / samples.length).toFixed(8));
    });

    const detectorScore = samples.reduce((sum, sample) => sum + sample.detectorScore, 0) / samples.length;
    const averageBoxWidth = samples.reduce((sum, sample) => sum + sample.boxWidth, 0) / samples.length;
    const averageBoxHeight = samples.reduce((sum, sample) => sum + sample.boxHeight, 0) / samples.length;
    const centerOffset = samples.reduce((sum, sample) => sum + sample.centerOffset, 0) / samples.length;
    const quality = samples.reduce((sum, sample) => sum + sample.quality, 0) / samples.length;
    const last = samples[samples.length - 1];

    return {
        descriptor: averagedDescriptor,
        snapshot: last.snapshot,
        quality: Number(quality.toFixed(2)),
        metadata: {
            face_count: 1,
            detector_score: Number(detectorScore.toFixed(4)),
            frame_count: samples.length,
            average_box_width: Number(averageBoxWidth.toFixed(2)),
            average_box_height: Number(averageBoxHeight.toFixed(2)),
            center_offset: Number(centerOffset.toFixed(4)),
            capture_mode: "multi-frame-webcam",
        },
    };
}

function scoreQuality({ box, centerOffset, detectorScore, width, height }) {
    const sizeRatio = Math.min(box.width / Math.max(1, width), box.height / Math.max(1, height));
    const sizeScore = clamp(sizeRatio / 0.22, 0, 1);
    const centeredScore = 1 - clamp(centerOffset / 0.35, 0, 1);

    return (
        detectorScore * 55 +
        sizeScore * 25 +
        centeredScore * 20
    );
}

function normalizedCenterOffset(box, width, height) {
    const faceCenterX = box.x + (box.width / 2);
    const faceCenterY = box.y + (box.height / 2);
    const deltaX = Math.abs(faceCenterX - (width / 2)) / Math.max(1, width / 2);
    const deltaY = Math.abs(faceCenterY - (height / 2)) / Math.max(1, height / 2);

    return Math.sqrt((deltaX * deltaX) + (deltaY * deltaY));
}

function drawOverlay(canvas, preview) {
    const context = canvas.getContext("2d");
    if (!context) {
        return;
    }

    context.clearRect(0, 0, canvas.width, canvas.height);

    if (!preview?.box) {
        return;
    }

    context.lineWidth = 3;
    context.strokeStyle = "rgba(69, 194, 179, 0.95)";
    context.fillStyle = "rgba(69, 194, 179, 0.12)";
    context.beginPath();
    context.rect(preview.box.x, preview.box.y, preview.box.width, preview.box.height);
    context.fill();
    context.stroke();
}

function videoSnapshot(video) {
    const canvas = document.createElement("canvas");
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const context = canvas.getContext("2d");
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    return canvas.toDataURL("image/jpeg", 0.92);
}

function waitForVideo(video) {
    return new Promise((resolve, reject) => {
        const onLoaded = () => {
            cleanup();
            video.play().then(resolve).catch(reject);
        };

        const onError = () => {
            cleanup();
            reject(new Error("Unable to start the webcam video stream."));
        };

        const cleanup = () => {
            video.removeEventListener("loadedmetadata", onLoaded);
            video.removeEventListener("error", onError);
        };

        if (video.readyState >= 1) {
            onLoaded();
            return;
        }

        video.addEventListener("loadedmetadata", onLoaded, { once: true });
        video.addEventListener("error", onError, { once: true });
    });
}

function unmount(element) {
    const instance = instances.get(element);
    if (!instance) {
        return;
    }

    instance.destroyed = true;

    if (instance.previewTimer) {
        window.clearInterval(instance.previewTimer);
    }

    if (instance.stream) {
        instance.stream.getTracks().forEach((track) => track.stop());
    }

    element.innerHTML = "";
    instances.delete(element);
}

function escapeHtml(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
}

function delay(duration) {
    return new Promise((resolve) => window.setTimeout(resolve, duration));
}

window.AttendanceFaceCapture = {
    mount,
    unmount,
};
