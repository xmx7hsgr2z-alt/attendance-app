<?php
declare(strict_types=1);

define('ROOT_PATH', __DIR__);

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$scriptDirectory = str_replace('\\', '/', dirname($scriptName));
$basePath = $scriptDirectory === '/' || $scriptDirectory === '\\' ? '' : rtrim($scriptDirectory, '/');

define('APP_BASE_PATH', $basePath);

$appConfig = require ROOT_PATH . '/config/app.php';
require ROOT_PATH . '/src/Support/helpers.php';

date_default_timezone_set($appConfig['timezone']);

ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');

$useSecureCookies = request_is_https();

if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
        'httponly' => true,
        'path' => APP_BASE_PATH !== '' ? APP_BASE_PATH : '/',
        'samesite' => 'Lax',
        'secure' => $useSecureCookies,
    ]);
} else {
    session_set_cookie_params(
        0,
        (APP_BASE_PATH !== '' ? APP_BASE_PATH : '/') . '; samesite=Lax',
        '',
        $useSecureCookies,
        true
    );
}

session_name($appConfig['session_name']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$composerAutoload = ROOT_PATH . '/vendor/autoload.php';

if (is_file($composerAutoload)) {
    require $composerAutoload;
}

spl_autoload_register(static function (string $className): void {
    $prefix = 'App\\';

    if (strpos($className, $prefix) !== 0) {
        return;
    }

    $relativeClass = substr($className, strlen($prefix));
    $filePath = ROOT_PATH . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($filePath)) {
        require $filePath;
    }
});

foreach ([
    app_config('storage_path'),
    app_config('face.image_directory'),
    app_config('face.verification_directory'),
] as $directoryPath) {
    if (is_string($directoryPath) && $directoryPath !== '' && !is_dir($directoryPath)) {
        mkdir($directoryPath, 0775, true);
    }
}
