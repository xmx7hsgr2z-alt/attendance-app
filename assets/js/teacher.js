document.addEventListener("DOMContentLoaded", () => {
    const app = window.AttendanceApp;
    const state = {
        students: [],
        sessions: [],
        faceSystem: null,
        selectedStudentCode: "",
        activeCapture: null,
    };

    const elements = {
        studentMetric: document.getElementById("studentMetric"),
        sessionMetric: document.getElementById("sessionMetric"),
        openMetric: document.getElementById("openMetric"),
        coverageMetric: document.getElementById("coverageMetric"),
        activeSessionBoard: document.getElementById("activeSessionBoard"),
        recentActivityList: document.getElementById("recentActivityList"),
        studentForm: document.getElementById("studentForm"),
        sessionForm: document.getElementById("sessionForm"),
        manualAttendanceForm: document.getElementById("manualAttendanceForm"),
        studentTableBody: document.getElementById("studentTableBody"),
        studentCountTag: document.getElementById("studentCountTag"),
        sessionTableBody: document.getElementById("sessionTableBody"),
        markedTodayTag: document.getElementById("markedTodayTag"),
        manualSessionId: document.getElementById("manualSessionId"),
        manualStudentId: document.getElementById("manualStudentId"),
        recordFilters: document.getElementById("recordFilters"),
        recordDate: document.getElementById("recordDate"),
        recordStudent: document.getElementById("recordStudent"),
        recordSessionId: document.getElementById("recordSessionId"),
        recordTableBody: document.getElementById("recordTableBody"),
        clearRecords: document.getElementById("clearRecords"),
        exportRecords: document.getElementById("exportRecords"),
        sessionDate: document.getElementById("sessionDate"),
        sessionStartTime: document.getElementById("sessionStartTime"),
        faceSystemTag: document.getElementById("faceSystemTag"),
        faceSystemSummary: document.getElementById("faceSystemSummary"),
        faceSelectedStudent: document.getElementById("faceSelectedStudent"),
        facePanelMessage: document.getElementById("facePanelMessage"),
        faceEnrollmentActions: document.getElementById("faceEnrollmentActions"),
        teacherLivenessHost: document.getElementById("teacherLivenessHost"),
    };

    app.initTheme();
    app.initTabs();
    setDefaults();
    bindEvents();
    loadDashboard();

    function setDefaults() {
        const now = new Date();
        const localDate = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
            .toISOString()
            .slice(0, 10);
        const hour = String(now.getHours()).padStart(2, "0");
        const minute = String(now.getMinutes()).padStart(2, "0");

        if (elements.sessionDate) {
            elements.sessionDate.value = localDate;
        }

        if (elements.sessionStartTime) {
            elements.sessionStartTime.value = `${hour}:${minute}`;
        }
    }

    function bindEvents() {
        elements.studentForm.addEventListener("submit", async (event) => {
            event.preventDefault();

            try {
                await app.request("/api/students", {
                    method: "POST",
                    body: Object.fromEntries(new FormData(elements.studentForm).entries()),
                });
                elements.studentForm.reset();
                app.showToast("Student created successfully.");
                await loadDashboard(false);
            } catch (error) {
                app.showToast(error.message);
            }
        });

        elements.sessionForm.addEventListener("submit", async (event) => {
            event.preventDefault();

            try {
                await app.request("/api/sessions", {
                    method: "POST",
                    body: Object.fromEntries(new FormData(elements.sessionForm).entries()),
                });
                app.showToast("Attendance session created.");
                await loadDashboard();
            } catch (error) {
                app.showToast(error.message);
            }
        });

        elements.manualAttendanceForm.addEventListener("submit", async (event) => {
            event.preventDefault();

            try {
                await app.request("/api/attendance/manual", {
                    method: "POST",
                    body: Object.fromEntries(new FormData(elements.manualAttendanceForm).entries()),
                });
                elements.manualAttendanceForm.reset();
                app.showToast("Attendance marked manually.");
                await loadDashboard();
            } catch (error) {
                app.showToast(error.message);
            }
        });

        elements.recordFilters.addEventListener("submit", async (event) => {
            event.preventDefault();
            await loadRecords();
        });

        elements.clearRecords.addEventListener("click", async () => {
            elements.recordDate.value = "";
            elements.recordStudent.value = "";
            elements.recordSessionId.value = "";
            await loadRecords();
        });

        elements.exportRecords.addEventListener("click", () => {
            const params = buildRecordQuery();
            window.location.href = app.url(`/api/export?${params.toString()}`);
        });
    }

    async function loadDashboard(preserveSelection = true) {
        try {
            const payload = await app.request("/api/dashboard");
            state.students = payload.students || [];
            state.sessions = payload.sessions || [];
            state.faceSystem = payload.face_system || null;

            renderMetrics(payload.metrics || {});
            renderOverview(payload.records || []);
            renderStudents();
            renderSessions();
            populateSelects();
            renderRecords(payload.records || []);
            renderFaceSystem();
            syncSelectedStudent(preserveSelection);
        } catch (error) {
            app.showToast(error.message);
        }
    }

    async function loadRecords() {
        try {
            const params = buildRecordQuery();
            const payload = await app.request(`/api/attendance?${params.toString()}`);
            renderRecords(payload.records || []);
        } catch (error) {
            app.showToast(error.message);
        }
    }

    function buildRecordQuery() {
        const params = new URLSearchParams();

        if (elements.recordDate.value) {
            params.set("date", elements.recordDate.value);
        }

        if (elements.recordStudent.value.trim()) {
            params.set("student", elements.recordStudent.value.trim());
        }

        if (elements.recordSessionId.value) {
            params.set("session_id", elements.recordSessionId.value);
        }

        return params;
    }

    function renderMetrics(metrics) {
        elements.studentMetric.textContent = metrics.students || 0;
        elements.sessionMetric.textContent = metrics.sessions || 0;
        elements.openMetric.textContent = metrics.open_sessions || 0;
        elements.coverageMetric.textContent = `${metrics.coverage || 0}%`;
        elements.markedTodayTag.textContent = `${metrics.marked_today || 0} marked today`;
    }

    function renderOverview(records) {
        const activeSessions = state.sessions.filter((session) => Number(session.is_active) === 1);
        elements.activeSessionBoard.innerHTML = "";
        elements.recentActivityList.innerHTML = "";

        if (!activeSessions.length) {
            elements.activeSessionBoard.innerHTML = '<p class="empty-state">No active sessions yet.</p>';
        } else {
            activeSessions.forEach((session) => {
                const item = document.createElement("article");
                item.className = "list-card";
                item.innerHTML = `
                    <strong>${app.escapeHtml(session.title)}</strong>
                    <span>Code: ${app.escapeHtml(session.session_code)}</span>
                    <span>Closes ${app.escapeHtml(app.formatDateTime(session.ends_at))}</span>
                `;
                elements.activeSessionBoard.appendChild(item);
            });
        }

        if (!records.length) {
            elements.recentActivityList.innerHTML = '<p class="empty-state">No attendance activity yet.</p>';
            return;
        }

        records.slice(0, 6).forEach((record) => {
            const item = document.createElement("article");
            item.className = "list-card";
            item.innerHTML = `
                <strong>${app.escapeHtml(record.full_name)} (${app.escapeHtml(record.student_code)})</strong>
                <span>${app.escapeHtml(record.session_title)}</span>
                <span>${app.escapeHtml(app.formatDateTime(record.marked_at))}</span>
            `;
            elements.recentActivityList.appendChild(item);
        });
    }

    function renderStudents() {
        const requiredSamples = Number(state.faceSystem?.required_samples || 0);

        elements.studentCountTag.textContent = `${state.students.length} registered`;
        elements.studentTableBody.innerHTML = "";

        if (!state.students.length) {
            elements.studentTableBody.innerHTML = '<tr><td colspan="6">No students available.</td></tr>';
            return;
        }

        state.students.forEach((student) => {
            const row = document.createElement("tr");
            const tone = faceTone(student.face_status);
            const label = faceLabel(student.face_status);
            const isSelected = student.student_code === state.selectedStudentCode;

            row.innerHTML = `
                <td>${app.escapeHtml(student.student_code)}</td>
                <td>
                    <strong>${app.escapeHtml(student.full_name)}</strong>
                    <div class="table-subtext">${app.escapeHtml(student.email || "No email")}</div>
                </td>
                <td>${app.escapeHtml(student.department || "-")}</td>
                <td>${app.escapeHtml(String(student.attendance_count || 0))}</td>
                <td>
                    <span class="status-tag ${tone}">${app.escapeHtml(label)}</span>
                    <div class="table-subtext">${app.escapeHtml(`${student.face_samples_count || 0}/${requiredSamples || 0} samples`)}</div>
                    ${student.face_last_error ? `<div class="table-subtext warning-copy">${app.escapeHtml(student.face_last_error)}</div>` : ""}
                </td>
                <td></td>
            `;

            const actionCell = row.lastElementChild;
            const actionGroup = document.createElement("div");
            actionGroup.className = "table-action-group";

            const manageButton = document.createElement("button");
            manageButton.type = "button";
            manageButton.className = isSelected ? "primary-button compact-button" : "ghost-button compact-button";
            manageButton.textContent = isSelected ? "Managing" : "Manage Face";
            manageButton.disabled = Boolean(state.activeCapture) && !isSelected;
            manageButton.addEventListener("click", () => {
                state.selectedStudentCode = student.student_code;
                renderStudents();
                renderSelectedStudentPanel(student);
            });

            const deleteButton = document.createElement("button");
            deleteButton.type = "button";
            deleteButton.className = "danger-button compact-button";
            deleteButton.textContent = "Delete";
            deleteButton.disabled = Boolean(state.activeCapture);
            deleteButton.addEventListener("click", async () => {
                const detail = Number(student.face_samples_count || 0) > 0
                    ? " This will also remove the student's saved face samples."
                    : "";
                const confirmed = window.confirm(`Delete ${student.full_name} (${student.student_code})?${detail}`);

                if (!confirmed) {
                    return;
                }

                try {
                    await app.request(`/api/students/${encodeURIComponent(student.student_code)}`, {
                        method: "DELETE",
                    });

                    if (state.selectedStudentCode === student.student_code) {
                        clearCapture(false);
                    }

                    app.showToast("Student removed.");
                    await loadDashboard();
                } catch (error) {
                    app.showToast(error.message);
                }
            });

            actionGroup.appendChild(manageButton);
            actionGroup.appendChild(deleteButton);
            actionCell.appendChild(actionGroup);
            elements.studentTableBody.appendChild(row);
        });
    }

    function renderSessions() {
        elements.sessionTableBody.innerHTML = "";

        if (!state.sessions.length) {
            elements.sessionTableBody.innerHTML = '<tr><td colspan="7">No sessions created yet.</td></tr>';
            return;
        }

        state.sessions.forEach((session) => {
            const row = document.createElement("tr");
            const statusLabel = Number(session.is_active) === 1
                ? "Active"
                : session.status === "closed"
                    ? "Closed"
                    : "Scheduled";

            row.innerHTML = `
                <td>${app.escapeHtml(session.title)}</td>
                <td>
                    <div class="code-cell">
                        <strong>${app.escapeHtml(session.session_code)}</strong>
                        <button class="ghost-button compact-button" type="button">Copy</button>
                    </div>
                </td>
                <td>${app.escapeHtml(app.formatDate(session.attendance_date))}</td>
                <td>${app.escapeHtml(app.formatDateTime(session.starts_at))}<br><span class="table-subtext">to ${app.escapeHtml(app.formatDateTime(session.ends_at))}</span></td>
                <td><span class="status-tag ${statusLabel.toLowerCase()}">${app.escapeHtml(statusLabel)}</span></td>
                <td>${app.escapeHtml(String(session.marked_count || 0))}</td>
                <td></td>
            `;

            row.querySelector(".code-cell button").addEventListener("click", async () => {
                try {
                    await app.copyText(session.session_code);
                    app.showToast("Session code copied.");
                } catch (error) {
                    app.showToast(error.message);
                }
            });

            const actionCell = row.lastElementChild;
            if (session.status === "open") {
                const closeButton = document.createElement("button");
                closeButton.type = "button";
                closeButton.className = "secondary-button compact-button";
                closeButton.textContent = "Close";
                closeButton.addEventListener("click", async () => {
                    try {
                        await app.request(`/api/sessions/${session.id}/close`, {
                            method: "POST",
                        });
                        app.showToast("Session closed.");
                        await loadDashboard();
                    } catch (error) {
                        app.showToast(error.message);
                    }
                });
                actionCell.appendChild(closeButton);
            } else {
                actionCell.textContent = "Closed";
            }

            elements.sessionTableBody.appendChild(row);
        });
    }

    function renderRecords(records) {
        elements.recordTableBody.innerHTML = "";

        if (!records.length) {
            elements.recordTableBody.innerHTML = '<tr><td colspan="8">No attendance records found.</td></tr>';
            return;
        }

        records.forEach((record) => {
            const row = document.createElement("tr");
            row.innerHTML = `
                <td>${app.escapeHtml(record.full_name)} (${app.escapeHtml(record.student_code)})</td>
                <td>${app.escapeHtml(record.department || "-")}</td>
                <td>${app.escapeHtml(record.session_title)}</td>
                <td>${app.escapeHtml(record.session_code)}</td>
                <td>${app.escapeHtml(app.formatDate(record.attendance_date))}</td>
                <td>${app.escapeHtml(app.formatDateTime(record.marked_at))}</td>
                <td>${app.escapeHtml(String(record.marked_via || "").toUpperCase())}</td>
                <td>${app.escapeHtml(record.note || "-")}</td>
            `;
            elements.recordTableBody.appendChild(row);
        });
    }

    function populateSelects() {
        populateSelect(elements.manualStudentId, state.students, "id", (student) => `${student.student_code} - ${student.full_name}`);
        populateSelect(elements.manualSessionId, state.sessions, "id", (session) => `${session.title} (${session.session_code})`);
        populateSelect(elements.recordSessionId, state.sessions, "id", (session) => `${session.title} (${session.session_code})`, true);
    }

    function populateSelect(element, items, valueKey, labelBuilder, includeBlank = false) {
        if (!element) {
            return;
        }

        element.innerHTML = "";

        if (includeBlank) {
            const blank = document.createElement("option");
            blank.value = "";
            blank.textContent = "All Sessions";
            element.appendChild(blank);
        }

        items.forEach((item) => {
            const option = document.createElement("option");
            option.value = item[valueKey];
            option.textContent = labelBuilder(item);
            element.appendChild(option);
        });

        if (!items.length && !includeBlank) {
            const option = document.createElement("option");
            option.value = "";
            option.textContent = "No options available";
            element.appendChild(option);
        }
    }

    function renderFaceSystem() {
        const system = state.faceSystem;

        if (!system) {
            elements.faceSystemTag.textContent = "Unavailable";
            elements.faceSystemTag.className = "status-tag failed";
            elements.faceSystemSummary.innerHTML = '<p class="empty-state">Face configuration could not be loaded.</p>';
            return;
        }

        elements.faceSystemTag.textContent = system.configured ? "Local Models Ready" : "Setup Needed";
        elements.faceSystemTag.className = `status-tag ${system.configured ? "ready" : "failed"}`;
        elements.faceSystemSummary.innerHTML = `
            <div class="info-row"><span>Provider</span><strong>${app.escapeHtml(system.provider)}</strong></div>
            <div class="info-row"><span>Required samples</span><strong>${app.escapeHtml(String(system.required_samples))}</strong></div>
            <div class="info-row"><span>Capture quality</span><strong>${app.escapeHtml(String(system.minimum_capture_quality))}+</strong></div>
            <div class="info-row"><span>Detection confidence</span><strong>${app.escapeHtml(String(system.minimum_detection_confidence))}</strong></div>
            <div class="info-row"><span>Max distance</span><strong>${app.escapeHtml(String(system.max_descriptor_distance))}</strong></div>
            ${system.reason ? `<p class="warning-copy">${app.escapeHtml(system.reason)}</p>` : '<p class="table-subtext">Capture several clean samples in good light to improve local matching accuracy.</p>'}
        `;
    }

    function syncSelectedStudent(preserveSelection) {
        if (!preserveSelection) {
            clearCapture(false);
            return;
        }

        const student = getSelectedStudent();
        if (!student) {
            state.selectedStudentCode = "";
            clearCapture(false);
            return;
        }

        renderSelectedStudentPanel(student);
        renderStudents();
    }

    function getSelectedStudent() {
        return state.students.find((student) => student.student_code === state.selectedStudentCode) || null;
    }

    function renderSelectedStudentPanel(student) {
        if (!student) {
            elements.faceSelectedStudent.innerHTML = '<p class="empty-state">Choose a student to start face enrollment.</p>';
            elements.facePanelMessage.textContent = "Select a student, then capture several clean webcam samples to build a stronger local face profile.";
            elements.faceEnrollmentActions.innerHTML = "";
            hideCaptureHost();
            return;
        }

        const requiredSamples = Number(state.faceSystem?.required_samples || 0);
        const canReset = Number(student.face_samples_count || 0) > 0
            || String(student.face_status || "") !== "not_started"
            || Boolean(student.face_last_error);

        elements.faceSelectedStudent.innerHTML = `
            <div class="info-row"><span>Student</span><strong>${app.escapeHtml(student.full_name)}</strong></div>
            <div class="info-row"><span>Student ID</span><strong>${app.escapeHtml(student.student_code)}</strong></div>
            <div class="info-row"><span>Face status</span><strong>${app.escapeHtml(faceLabel(student.face_status))}</strong></div>
            <div class="info-row"><span>Samples</span><strong>${app.escapeHtml(`${student.face_samples_count || 0}/${requiredSamples || 0}`)}</strong></div>
            <div class="info-row"><span>Last enrolled</span><strong>${app.escapeHtml(student.face_last_enrolled_at ? app.formatDateTime(student.face_last_enrolled_at) : "Not yet")}</strong></div>
            <div class="info-row"><span>Last verified</span><strong>${app.escapeHtml(student.face_last_verified_at ? app.formatDateTime(student.face_last_verified_at) : "Not yet")}</strong></div>
            ${student.face_last_error ? `<p class="warning-copy">${app.escapeHtml(student.face_last_error)}</p>` : ""}
        `;

        if (state.activeCapture && state.activeCapture.studentCode === student.student_code) {
            elements.facePanelMessage.textContent = `Camera capture is running for ${student.full_name}. Keep the face centered and capture one clean sample at a time.`;
        } else if (!state.faceSystem?.configured) {
            elements.facePanelMessage.textContent = state.faceSystem?.reason || "Complete the local model setup before capturing enrollment samples.";
        } else if (student.face_status === "ready") {
            elements.facePanelMessage.textContent = "This student is ready for face attendance. You can still capture extra samples if you want a stronger local profile.";
        } else if (Number(student.face_samples_count || 0) > 0) {
            elements.facePanelMessage.textContent = `Capture ${Math.max(0, requiredSamples - Number(student.face_samples_count || 0))} more sample(s) to finish this profile.`;
        } else {
            elements.facePanelMessage.textContent = "Start the camera and capture the first sample with the face centered and clearly visible.";
        }

        renderFaceActions(student, canReset);
    }

    function renderFaceActions(student, canReset) {
        elements.faceEnrollmentActions.innerHTML = "";

        const captureButton = document.createElement("button");
        captureButton.type = "button";
        captureButton.className = "primary-button";
        captureButton.textContent = Number(student.face_samples_count || 0) > 0 ? "Capture Another Sample" : "Capture First Sample";
        captureButton.disabled = Boolean(state.activeCapture) || !state.faceSystem?.configured;
        captureButton.addEventListener("click", () => startEnrollment(student));

        const resetButton = document.createElement("button");
        resetButton.type = "button";
        resetButton.className = "secondary-button";
        resetButton.textContent = "Reset Face Profile";
        resetButton.disabled = Boolean(state.activeCapture) || !canReset;
        resetButton.addEventListener("click", () => resetEnrollment(student));

        elements.faceEnrollmentActions.appendChild(captureButton);
        elements.faceEnrollmentActions.appendChild(resetButton);
    }

    async function startEnrollment(student) {
        if (!state.faceSystem?.configured) {
            app.showToast(state.faceSystem?.reason || "Local face recognition is not configured yet.");
            return;
        }

        if (!window.AttendanceFaceCapture) {
            app.showToast("The local face capture bundle is missing. Rebuild the frontend assets.");
            return;
        }

        state.selectedStudentCode = student.student_code;
        renderStudents();
        renderSelectedStudentPanel(student);

        try {
            const payload = await app.request(
                `/api/students/${encodeURIComponent(student.student_code)}/face-enrollment/start`,
                { method: "POST" }
            );

            state.activeCapture = {
                studentCode: student.student_code,
                sessionId: payload.capture_session?.session_id || "",
            };

            renderSelectedStudentPanel(student);
            showCaptureHost();

            window.AttendanceFaceCapture.mount(elements.teacherLivenessHost, {
                title: `Enrollment sample for ${student.full_name}`,
                instruction: "Use a plain front-facing pose, no fast movement, and steady light before pressing capture.",
                modelUrl: payload.capture_session.model_url,
                burstFrames: payload.capture_session.capture_burst_frames,
                minimumScore: payload.capture_session.minimum_detection_confidence,
                onCapture: async (capture) => {
                    await finalizeEnrollment(payload.capture_session.session_id, capture);
                },
                onError: (error) => {
                    clearCapture();
                    app.showToast(normalizeCaptureError(error));
                },
                onCancel: () => {
                    clearCapture();
                    app.showToast("Enrollment capture cancelled.");
                },
            });
        } catch (error) {
            clearCapture();
            app.showToast(error.message);
        }
    }

    async function finalizeEnrollment(sessionId, capture) {
        try {
            const payload = await app.request(`/api/face/enrollment/${encodeURIComponent(sessionId)}/complete`, {
                method: "POST",
                body: capture,
            });
            clearCapture(true, true);
            app.showToast(payload.message || "Enrollment sample added successfully.");
            await loadDashboard();
        } catch (error) {
            clearCapture();
            app.showToast(error.message);
            await loadDashboard();
        }
    }

    async function resetEnrollment(student) {
        const confirmed = window.confirm(
            `Reset the entire face profile for ${student.full_name} (${student.student_code})? This removes all saved samples.`
        );

        if (!confirmed) {
            return;
        }

        try {
            await app.request(`/api/students/${encodeURIComponent(student.student_code)}/face-enrollment/reset`, {
                method: "POST",
            });
            clearCapture();
            app.showToast("Face profile reset.");
            await loadDashboard();
        } catch (error) {
            app.showToast(error.message);
        }
    }

    function clearCapture(preserveSelection = true, keepPanelCopy = false) {
        if (window.AttendanceFaceCapture && elements.teacherLivenessHost) {
            window.AttendanceFaceCapture.unmount(elements.teacherLivenessHost);
        }

        hideCaptureHost();
        state.activeCapture = null;

        if (!preserveSelection) {
            state.selectedStudentCode = "";
        }

        if (!keepPanelCopy) {
            renderSelectedStudentPanel(getSelectedStudent());
        }
    }

    function showCaptureHost() {
        elements.teacherLivenessHost.hidden = false;
    }

    function hideCaptureHost() {
        elements.teacherLivenessHost.hidden = true;
        elements.teacherLivenessHost.innerHTML = "";
    }

    function faceTone(status) {
        switch (String(status || "")) {
            case "ready":
                return "ready";
            case "in_progress":
                return "in_progress";
            case "failed":
                return "failed";
            default:
                return "not_started";
        }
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
