document.addEventListener("DOMContentLoaded", () => {
    const app = window.AttendanceApp;
    const state = {
        faceSystem: null,
        studentFace: null,
        pendingAttendance: null,
    };

    const elements = {
        percentage: document.getElementById("studentPercentage"),
        present: document.getElementById("studentPresent"),
        total: document.getElementById("studentTotal"),
        today: document.getElementById("studentToday"),
        progressLabel: document.getElementById("progressLabel"),
        progressFill: document.getElementById("progressFill"),
        attendanceCodeForm: document.getElementById("attendanceCodeForm"),
        attendanceCode: document.getElementById("attendanceCode"),
        attendanceSubmit: document.getElementById("attendanceSubmit"),
        attendancePanelMessage: document.getElementById("attendancePanelMessage"),
        studentAttendanceSession: document.getElementById("studentAttendanceSession"),
        studentLivenessHost: document.getElementById("studentLivenessHost"),
        openSessionList: document.getElementById("openSessionList"),
        studentRecordTableBody: document.getElementById("studentRecordTableBody"),
        refreshSummary: document.getElementById("refreshSummary"),
        studentFaceStatus: document.getElementById("studentFaceStatus"),
        studentFaceSystemTag: document.getElementById("studentFaceSystemTag"),
    };

    app.initTheme();
    bindEvents();
    loadSummary();

    function bindEvents() {
        elements.attendanceCodeForm.addEventListener("submit", async (event) => {
            event.preventDefault();
            await startAttendanceFlow();
        });

        elements.refreshSummary.addEventListener("click", loadSummary);
    }

    async function loadSummary() {
        try {
            const payload = await app.request("/api/student/summary");
            state.faceSystem = payload.face_system || null;
            state.studentFace = payload.student_face || null;
            renderSummary(payload.summary || {});
            renderFaceStatus();
        } catch (error) {
            app.showToast(error.message);
        }
    }

    function renderSummary(summary) {
        const percentage = Number(summary.percentage || 0);
        const prettyPercentage = Number.isInteger(percentage) ? percentage.toString() : percentage.toFixed(1);

        elements.percentage.textContent = `${prettyPercentage}%`;
        elements.present.textContent = summary.present_total || 0;
        elements.total.textContent = summary.session_total || 0;
        elements.today.textContent = summary.today_marked ? "Marked" : "Not Marked";
        elements.progressLabel.textContent = `${prettyPercentage}%`;
        elements.progressFill.style.width = `${Math.max(0, Math.min(100, percentage))}%`;

        renderOpenSessions(summary.active_sessions || []);
        renderRecords(summary.records || []);
    }

    function renderOpenSessions(sessions) {
        elements.openSessionList.innerHTML = "";

        if (!sessions.length) {
            elements.openSessionList.innerHTML = '<p class="empty-state">No session is active right now.</p>';
            return;
        }

        sessions.forEach((session) => {
            const item = document.createElement("article");
            item.className = "list-card";
            item.innerHTML = `
                <strong>${app.escapeHtml(session.title)}</strong>
                <span>${app.escapeHtml(app.formatDate(session.attendance_date))}</span>
                <span>Open until ${app.escapeHtml(app.formatDateTime(session.ends_at))}</span>
            `;
            elements.openSessionList.appendChild(item);
        });
    }

    function renderRecords(records) {
        elements.studentRecordTableBody.innerHTML = "";

        if (!records.length) {
            elements.studentRecordTableBody.innerHTML = '<tr><td colspan="4">No attendance records yet.</td></tr>';
            return;
        }

        records.forEach((record) => {
            const row = document.createElement("tr");
            row.innerHTML = `
                <td>${app.escapeHtml(record.session_title)}</td>
                <td>${app.escapeHtml(app.formatDate(record.attendance_date))}</td>
                <td>${app.escapeHtml(app.formatDateTime(record.marked_at))}</td>
                <td>${app.escapeHtml(String(record.marked_via || "").toUpperCase())}</td>
            `;
            elements.studentRecordTableBody.appendChild(row);
        });
    }

    function renderFaceStatus() {
        const faceSystem = state.faceSystem;
        const studentFace = state.studentFace;

        if (!faceSystem || !studentFace) {
            elements.studentFaceSystemTag.textContent = "Unavailable";
            elements.studentFaceSystemTag.className = "status-tag failed";
            elements.studentFaceStatus.innerHTML = '<p class="empty-state">Face verification status is unavailable right now.</p>';
            elements.attendancePanelMessage.textContent = "Refresh the page and try again.";
            updateAttendanceFormState();
            return;
        }

        elements.studentFaceSystemTag.textContent = faceSystem.configured ? "Local Models Ready" : "Setup Needed";
        elements.studentFaceSystemTag.className = `status-tag ${faceSystem.configured ? "ready" : "failed"}`;
        elements.studentFaceStatus.innerHTML = `
            <div class="info-row"><span>Enrollment status</span><strong>${app.escapeHtml(faceLabel(studentFace.face_status))}</strong></div>
            <div class="info-row"><span>Samples on file</span><strong>${app.escapeHtml(`${studentFace.face_samples_count}/${studentFace.face_required_samples}`)}</strong></div>
            <div class="info-row"><span>Last verification</span><strong>${app.escapeHtml(studentFace.face_last_verified_at ? app.formatDateTime(studentFace.face_last_verified_at) : "Not yet")}</strong></div>
            ${studentFace.face_last_error ? `<p class="warning-copy">${app.escapeHtml(studentFace.face_last_error)}</p>` : '<p class="table-subtext">Use the same device and steady light for the most reliable local face check.</p>'}
        `;

        if (state.pendingAttendance) {
            elements.attendancePanelMessage.textContent = "Camera capture is in progress. Keep your face centered and let the local verification finish.";
        } else if (!faceSystem.configured) {
            elements.attendancePanelMessage.textContent = faceSystem.reason || "Local face verification is not configured yet.";
        } else if (!studentFace.face_ready) {
            elements.attendancePanelMessage.textContent = "Your teacher still needs to finish your face enrollment before you can mark attendance.";
        } else {
            elements.attendancePanelMessage.textContent = "Enter the code shared by your teacher, then complete the webcam face check.";
        }

        updateAttendanceFormState();
    }

    async function startAttendanceFlow() {
        if (!state.faceSystem?.configured) {
            app.showToast(state.faceSystem?.reason || "Local face recognition is not configured yet.");
            return;
        }

        if (!state.studentFace?.face_ready) {
            app.showToast("Face enrollment is not ready for this account yet.");
            return;
        }

        if (!window.AttendanceFaceCapture) {
            app.showToast("The local face capture bundle is missing. Rebuild the frontend assets.");
            return;
        }

        const code = elements.attendanceCode.value.trim().toUpperCase();
        if (!/^[A-Z0-9]{6}$/.test(code)) {
            app.showToast("Enter the 6-character attendance code exactly as shared.");
            return;
        }

        try {
            const payload = await app.request("/api/student/face-attendance/start", {
                method: "POST",
                body: { code },
            });

            state.pendingAttendance = {
                sessionId: payload.capture_session?.session_id || "",
                code,
                captureSession: payload.capture_session || null,
                attendanceSession: payload.attendance_session || null,
            };

            renderPendingAttendanceSession();
            renderFaceStatus();
            showCaptureHost();

            window.AttendanceFaceCapture.mount(elements.studentLivenessHost, {
                title: "Attendance face check",
                instruction: "Look straight at the camera, stay still for a moment, and press capture when your face is centered.",
                modelUrl: payload.capture_session.model_url,
                burstFrames: payload.capture_session.capture_burst_frames,
                minimumScore: payload.capture_session.minimum_detection_confidence,
                onCapture: async (capture) => {
                    await completeAttendance(payload.capture_session.session_id, code, capture);
                },
                onError: (error) => {
                    clearPendingAttendance();
                    app.showToast(normalizeCaptureError(error));
                },
                onCancel: () => {
                    clearPendingAttendance();
                    app.showToast("Face verification cancelled.");
                },
            });
        } catch (error) {
            clearPendingAttendance();
            app.showToast(error.message);
        }
    }

    async function completeAttendance(sessionId, code, capture) {
        try {
            const payload = await app.request(`/api/student/face-attendance/${encodeURIComponent(sessionId)}/complete`, {
                method: "POST",
                body: {
                    code,
                    ...capture,
                },
            });

            clearPendingAttendance();
            elements.attendanceCodeForm.reset();
            app.showToast(payload.message || "Attendance marked successfully.");
            await loadSummary();
        } catch (error) {
            clearPendingAttendance();
            app.showToast(error.message);
            await loadSummary();
        }
    }

    function renderPendingAttendanceSession() {
        elements.studentAttendanceSession.innerHTML = "";

        if (!state.pendingAttendance?.attendanceSession) {
            return;
        }

        const session = state.pendingAttendance.attendanceSession;
        const item = document.createElement("article");
        item.className = "list-card";
        item.innerHTML = `
            <strong>${app.escapeHtml(session.title)}</strong>
            <span>Attendance code: ${app.escapeHtml(state.pendingAttendance.code)}</span>
            <span>Verification closes ${app.escapeHtml(app.formatDateTime(session.ends_at))}</span>
        `;
        elements.studentAttendanceSession.appendChild(item);
    }

    function updateAttendanceFormState() {
        const ready = Boolean(state.faceSystem?.configured && state.studentFace?.face_ready && !state.pendingAttendance);

        elements.attendanceCode.disabled = !ready;
        elements.attendanceSubmit.disabled = !ready;
        elements.attendanceSubmit.textContent = state.pendingAttendance ? "Verifying..." : "Start Face Check";
    }

    function clearPendingAttendance() {
        if (window.AttendanceFaceCapture && elements.studentLivenessHost) {
            window.AttendanceFaceCapture.unmount(elements.studentLivenessHost);
        }

        hideCaptureHost();
        state.pendingAttendance = null;
        elements.studentAttendanceSession.innerHTML = "";
        renderFaceStatus();
    }

    function showCaptureHost() {
        elements.studentLivenessHost.hidden = false;
    }

    function hideCaptureHost() {
        elements.studentLivenessHost.hidden = true;
        elements.studentLivenessHost.innerHTML = "";
    }

    function faceLabel(status) {
        switch (String(status || "")) {
            case "ready":
                return "Ready";
            case "in_progress":
                return "In Progress";
            case "failed":
                return "Needs Retry";
            default:
                return "Not Started";
        }
    }

    function normalizeCaptureError(error) {
        if (!error) {
            return "Face capture failed. Please try again.";
        }

        if (typeof error === "string") {
            return error;
        }

        if (typeof error.message === "string" && error.message.trim() !== "") {
            return error.message;
        }

        return "Face capture failed. Please try again.";
    }
});
