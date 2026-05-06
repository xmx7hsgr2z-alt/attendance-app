<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-side">
            <span class="eyebrow">Teacher Portal</span>
            <h1>Run attendance from a clean XAMPP-ready dashboard.</h1>
            <p>Manage students, launch session codes, mark attendance manually when needed, and export records in one place.</p>
            <a class="ghost-button" href="<?= e(base_url()) ?>">Back Home</a>
        </section>

        <section class="auth-card">
            <div class="brand-mark">AH</div>
            <h2>Teacher Sign In</h2>
            <?php require __DIR__ . '/../partials/alerts.php'; ?>
            <form method="post" action="<?= e(base_url('teacher-login')) ?>" class="stack-form">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <label class="field">
                    <span>Username</span>
                    <input type="text" name="username" autocomplete="username" required>
                </label>
                <label class="field">
                    <span>Password</span>
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <button class="primary-button wide-button" type="submit">Enter Dashboard</button>
            </form>
            <p class="footnote">Default account: <strong>admin</strong> / <strong>admin123</strong></p>
        </section>
    </main>
</body>
</html>
