<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="dashboard-body" data-base-url="<?= e($baseUrl) ?>" data-csrf-token="<?= e($csrfToken) ?>">
    <div class="student-shell">
        <header class="topbar student-topbar">
            <div>
                <span class="eyebrow">Student Portal</span>
                <h1><?= e($user['name'] ?? 'Student') ?></h1>
                <p class="subtle-copy">Student ID: <?= e($user['student_code'] ?? '-') ?></p>
            </div>
            <div class="topbar-actions">
                <label class="theme-toggle">
                    <input id="themeToggle" type="checkbox">
                    <span>Dark Mode</span>
                </label>
                <a class="ghost-button" href="<?= e(base_url('logout')) ?>">Logout</a>
            </div>
        </header>

        <section class="metric-grid">
            <article class="metric-card">
                <span>Attendance</span>
                <strong id="studentPercentage">0%</strong>
            </article>
            <article class="metric-card">
                <span>Present Sessions</span>
                <strong id="studentPresent">0</strong>
            </article>
            <article class="metric-card">
                <span>Total Sessions</span>
                <strong id="studentTotal">0</strong>
            </article>
            <article class="metric-card">
                <span>Today</span>
                <strong id="studentToday">Not Marked</strong>
            </article>
        </section>

        <div class="content-grid split-grid">
            <section class="panel">
                <div class="panel-head">
                    <h2>Mark Attendance</h2>
                    <span id="studentFaceSystemTag" class="status-tag subtle">Checking Face System</span>
                </div>
                <p class="subtle-copy">Enter the attendance code, then complete a local webcam face check to mark yourself present.</p>
                <div id="studentFaceStatus" class="info-stack face-brief">
                    <p class="empty-state">Loading your face enrollment status.</p>
                </div>
                <form id="attendanceCodeForm" class="stack-form">
                    <label class="field">
                        <span>Attendance Code</span>
                        <input id="attendanceCode" name="code" type="text" maxlength="6" placeholder="Enter 6-character code" required>
                    </label>
                    <button id="attendanceSubmit" class="primary-button" type="submit">Start Face Check</button>
                </form>
                <p id="attendancePanelMessage" class="subtle-copy">Face verification is required before attendance will be recorded.</p>
                <div id="studentAttendanceSession" class="stack-list"></div>
                <div id="studentLivenessHost" class="liveness-host" hidden></div>

                <div class="progress-block">
                    <div class="progress-head">
                        <strong>Attendance Progress</strong>
                        <span id="progressLabel">0%</span>
                    </div>
                    <div class="progress-track">
                        <div id="progressFill" class="progress-fill"></div>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2>Open Sessions</h2>
                    <span class="status-tag subtle">Available Now</span>
                </div>
                <div id="openSessionList" class="stack-list">
                    <p class="empty-state">No session is active right now.</p>
                </div>
            </section>
        </div>

        <section class="panel">
            <div class="panel-head">
                <h2>Attendance History</h2>
                <button id="refreshSummary" class="secondary-button" type="button">Refresh</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Session</th>
                            <th>Date</th>
                            <th>Marked At</th>
                            <th>Via</th>
                        </tr>
                    </thead>
                    <tbody id="studentRecordTableBody">
                        <tr><td colspan="4">No attendance records yet.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div id="toast" class="toast" aria-live="polite"></div>
    <script src="<?= e(asset('js/common.js')) ?>"></script>
    <script src="<?= e(asset('dist/face-recognition.js')) ?>"></script>
    <script src="<?= e(asset('js/student.js')) ?>"></script>
</body>
</html>
