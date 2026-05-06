<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Error | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-side">
            <span class="eyebrow">Setup Check</span>
            <h1>The application needs one more step.</h1>
            <p><?= e($message) ?></p>
            <a class="ghost-button" href="<?= e(base_url()) ?>">Back Home</a>
        </section>

        <section class="auth-card">
            <div class="brand-mark">AH</div>
            <h2>Quick Fix</h2>
            <ol class="setup-list">
                <li>Start Apache and MySQL from XAMPP Control Panel.</li>
                <li>Import <code>database/schema.sql</code> in phpMyAdmin.</li>
                <li>Update <code>config/app.php</code> only if your MySQL credentials differ.</li>
                <li>Refresh the page.</li>
            </ol>
        </section>
    </main>
</body>
</html>
