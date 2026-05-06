<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="marketing-body">
    <main class="marketing-shell">
        <section class="hero-card">
            <div class="hero-copy">
                <span class="eyebrow">Rebuilt For XAMPP</span>
                <h1><?= e($appName) ?></h1>
                <p class="lead">
                    A clean PHP 8 and MySQL attendance system built for XAMPP, with teacher and student portals,
                    live session codes, reporting, and no Python runtime issues.
                </p>
                <div class="hero-actions">
                    <a class="primary-button" href="<?= e(base_url('teacher-login')) ?>">Teacher Login</a>
                    <a class="secondary-button" href="<?= e(base_url('student-login')) ?>">Student Login</a>
                </div>
            </div>
            <div class="hero-panel">
                <article class="spotlight-card">
                    <h2>Stable Workflow</h2>
                    <p>Create a session, share the code, let students mark attendance, and export records at any time.</p>
                </article>
                <article class="spotlight-card">
                    <h2>Modern Stack</h2>
                    <p>PHP 8, PDO, MySQL, session auth, CSRF protection, and a lightweight dashboard frontend.</p>
                </article>
                <article class="spotlight-card">
                    <h2>Easy To Host</h2>
                    <p>Drop the project into <code>htdocs</code>, import the schema in phpMyAdmin, and open it in Apache.</p>
                </article>
            </div>
        </section>
    </main>
</body>
</html>
