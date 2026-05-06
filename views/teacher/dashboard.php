<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="dashboard-body" data-base-url="<?= e($baseUrl) ?>" data-csrf-token="<?= e($csrfToken) ?>">
    <div class="app-shell">
        <aside class="sidebar">
            <div class="sidebar-head">
                <div class="brand-mark">AH</div>
                <div>
                    <strong><?= e($appName) ?></strong>
                    <span>Teacher Workspace</span>
                </div>
            </div>

            <nav class="section-nav" aria-label="Teacher sections">
                <button class="nav-link active" type="button" data-section="overview">Overview</button>
                <button class="nav-link" type="button" data-section="students">Students</button>
                <button class="nav-link" type="button" data-section="sessions">Sessions</button>
                <button class="nav-link" type="button" data-section="records">Records</button>
            </nav>

            <div class="sidebar-foot">
                <p class="muted-label">Signed in as</p>
                <strong><?= e($user['username'] ?? 'Teacher') ?></strong>
            </div>
        </aside>

        <main class="main-panel">
            <header class="topbar">
                <div>
                    <span class="eyebrow">Teacher Dashboard</span>
                    <h1>Attendance operations in one clean flow.</h1>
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
                    <span>Students</span>
                    <strong id="studentMetric">0</strong>
                </article>
                <article class="metric-card">
                    <span>Sessions</span>
                    <strong id="sessionMetric">0</strong>
                </article>
                <article class="metric-card">
                    <span>Open Right Now</span>
                    <strong id="openMetric">0</strong>
                </article>
                <article class="metric-card">
                    <span>Coverage</span>
                    <strong id="coverageMetric">0%</strong>
                </article>
            </section>

            <section id="overviewSection" class="dashboard-section active">
                <div class="section-header">
                    <div>
                        <span class="eyebrow">Overview</span>
                        <h2>Live activity</h2>
                    </div>
                </div>

                <div class="content-grid split-grid">
                    <article class="panel">
                        <div class="panel-head">
                            <h3>Active Sessions</h3>
                            <span class="status-tag">Live</span>
                        </div>
                        <div id="activeSessionBoard" class="stack-list">
                            <p class="empty-state">No active sessions yet.</p>
                        </div>
                    </article>

                    <article class="panel">
                        <div class="panel-head">
                            <h3>Recent Activity</h3>
                            <span class="status-tag subtle">Latest Records</span>
                        </div>
                        <div id="recentActivityList" class="stack-list">
                            <p class="empty-state">No attendance activity yet.</p>
                        </div>
                    </article>
                </div>
            </section>

            <section id="studentsSection" class="dashboard-section">
                <div class="section-header">
                    <div>
                        <span class="eyebrow">Student Directory</span>
                        <h2>Add students and build their face profiles</h2>
                    </div>
                </div>

                <div class="content-grid split-grid">
                    <article class="panel">
                        <form id="studentForm" class="stack-form">
                            <div class="field-grid">
                                <label class="field">
                                    <span>Student ID</span>
                                    <input id="studentCode" name="student_code" type="text" required>
                                </label>
                                <label class="field">
                                    <span>Full Name</span>
                                    <input id="studentName" name="full_name" type="text" required>
                                </label>
                                <label class="field">
                                    <span>Email</span>
                                    <input id="studentEmail" name="email" type="email">
                                </label>
                                <label class="field">
                                    <span>Department</span>
                                    <input id="studentDepartment" name="department" type="text">
                                </label>
                                <label class="field field-span">
                                    <span>Password</span>
                                    <input id="studentPassword" name="password" type="password" required>
                                </label>
                            </div>
                            <button class="primary-button" type="submit">Create Student</button>
                        </form>
                    </article>

                    <article class="panel">
                        <div class="panel-head">
                            <h3>Students</h3>
                            <span class="status-tag subtle" id="studentCountTag">0 registered</span>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Department</th>
                                        <th>Attendance</th>
                                        <th>Face</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="studentTableBody">
                                    <tr><td colspan="6">No students available.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                </div>

                <article class="panel face-panel">
                    <div class="panel-head">
                        <div>
                            <span class="eyebrow">High-Accuracy Face ID</span>
                            <h3>Enrollment Studio</h3>
                        </div>
                        <span id="faceSystemTag" class="status-tag subtle">Checking Models</span>
                    </div>

                    <div class="content-grid split-grid">
                        <div class="stack-list">
                            <article class="list-card">
                                <strong>System Status</strong>
                                <div id="faceSystemSummary" class="info-stack">
                                    <p class="empty-state">Loading face verification settings.</p>
                                </div>
                            </article>

                            <article class="list-card">
                                <strong>Selected Student</strong>
                                <div id="faceSelectedStudent" class="info-stack">
                                    <p class="empty-state">Choose a student to start face enrollment.</p>
                                </div>
                            </article>
                        </div>

                        <div class="face-stage-card">
                            <div class="panel-head">
                                <h3>Capture Stage</h3>
                                <span class="status-tag subtle">Local Webcam Match</span>
                            </div>
                            <p id="facePanelMessage" class="subtle-copy">Select a student, then capture several clean webcam samples to build a stronger local face profile.</p>
                            <div id="faceEnrollmentActions" class="button-row"></div>
                            <div id="teacherLivenessHost" class="liveness-host" hidden></div>
                        </div>
                    </div>
                </article>
            </section>

            <section id="sessionsSection" class="dashboard-section">
                <div class="section-header">
                    <div>
                        <span class="eyebrow">Attendance Sessions</span>
                        <h2>Create codes and mark attendance</h2>
                    </div>
                </div>

                <div class="content-grid split-grid">
                    <article class="panel">
                        <form id="sessionForm" class="stack-form">
                            <div class="field-grid">
                                <label class="field field-span">
                                    <span>Session Title</span>
                                    <input id="sessionTitle" name="title" type="text" placeholder="Morning Programming Lab" required>
                                </label>
                                <label class="field">
                                    <span>Date</span>
                                    <input id="sessionDate" name="attendance_date" type="date" required>
                                </label>
                                <label class="field">
                                    <span>Start Time</span>
                                    <input id="sessionStartTime" name="start_time" type="time" required>
                                </label>
                                <label class="field">
                                    <span>Duration (minutes)</span>
                                    <input id="sessionDuration" name="duration_minutes" type="number" min="15" max="720" value="90" required>
                                </label>
                            </div>
                            <button class="primary-button" type="submit">Create Session</button>
                        </form>
                    </article>

                    <article class="panel">
                        <div class="panel-head">
                            <h3>Manual Attendance</h3>
                            <span class="status-tag subtle">Fallback Tool</span>
                        </div>
                        <form id="manualAttendanceForm" class="stack-form">
                            <label class="field">
                                <span>Session</span>
                                <select id="manualSessionId" name="session_id" required></select>
                            </label>
                            <label class="field">
                                <span>Student</span>
                                <select id="manualStudentId" name="student_id" required></select>
                            </label>
                            <label class="field">
                                <span>Note</span>
                                <input id="manualNote" name="note" type="text" placeholder="Optional note">
                            </label>
                            <button class="secondary-button" type="submit">Mark Present</button>
                        </form>
                    </article>
                </div>

                <article class="panel">
                    <div class="panel-head">
                        <h3>Session List</h3>
                        <span class="status-tag" id="markedTodayTag">0 marked today</span>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Session</th>
                                    <th>Code</th>
                                    <th>Date</th>
                                    <th>Window</th>
                                    <th>Status</th>
                                    <th>Marked</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="sessionTableBody">
                                <tr><td colspan="7">No sessions created yet.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>

            <section id="recordsSection" class="dashboard-section">
                <div class="section-header">
                    <div>
                        <span class="eyebrow">Attendance Records</span>
                        <h2>Filter and export records</h2>
                    </div>
                </div>

                <article class="panel">
                    <form id="recordFilters" class="filter-bar">
                        <label class="field">
                            <span>Date</span>
                            <input id="recordDate" type="date">
                        </label>
                        <label class="field">
                            <span>Student Search</span>
                            <input id="recordStudent" type="search" placeholder="ID, name, or department">
                        </label>
                        <label class="field">
                            <span>Session</span>
                            <select id="recordSessionId"></select>
                        </label>
                        <div class="button-row">
                            <button class="secondary-button" type="submit">Apply Filter</button>
                            <button id="clearRecords" class="ghost-button" type="button">Clear</button>
                            <button id="exportRecords" class="primary-button" type="button">Export CSV</button>
                        </div>
                    </form>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Department</th>
                                    <th>Session</th>
                                    <th>Code</th>
                                    <th>Date</th>
                                    <th>Marked At</th>
                                    <th>Via</th>
                                    <th>Note</th>
                                </tr>
                            </thead>
                            <tbody id="recordTableBody">
                                <tr><td colspan="8">No attendance records found.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>
        </main>
    </div>

    <div id="toast" class="toast" aria-live="polite"></div>
    <script src="<?= e(asset('js/common.js')) ?>"></script>
    <script src="<?= e(asset('dist/face-recognition.js')) ?>"></script>
    <script src="<?= e(asset('js/teacher.js')) ?>"></script>
</body>
</html>
