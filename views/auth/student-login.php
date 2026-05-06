<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-side">
            <span class="eyebrow">Student Portal</span>
            <h1>Mark attendance with a live session code.</h1>
            <p>Students can sign in, submit the class code, and track their attendance percentage from a simple dashboard.</p>
            <a class="ghost-button" href="<?= e(base_url()) ?>">Back Home</a>
        </section>

        <section class="auth-card">
            <div class="brand-mark">AH</div>
            <h2>Student Sign In</h2>
            <?php require __DIR__ . '/../partials/alerts.php'; ?>
            <form method="post" action="<?= e(base_url('student-login')) ?>" class="stack-form">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <label class="field">
                    <span>Student ID</span>
                    <input type="text" name="student_code" autocomplete="username" required>
                </label>
                <label class="field">
                    <span>Password</span>
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <button class="primary-button wide-button" type="submit">Open Portal</button>
            </form>
        </section>
    </main>
</body>
</html>
