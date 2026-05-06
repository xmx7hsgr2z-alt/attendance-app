<?php
declare(strict_types=1);

function array_get(array $source, ?string $key, $default = null)
{
    if ($key === null || $key === '') {
        return $source;
    }

    $segments = explode('.', $key);
    $value = $source;

    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}

function app_config(?string $key = null, $default = null)
{
    global $appConfig;

    if ($key === null) {
        return $appConfig;
    }

    return array_get($appConfig, $key, $default);
}

function base_url(string $path = ''): string
{
    $base = APP_BASE_PATH;

    if ($path === '') {
        return $base !== '' ? $base : '/';
    }

    return ($base !== '' ? $base : '') . '/' . ltrim($path, '/');
}

function request_host(): string
{
    return strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost'));
}

function request_is_https(): bool
{
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    if ($https !== '' && $https !== 'off') {
        return true;
    }

    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($forwardedProto === 'https') {
        return true;
    }

    return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function request_is_localhost(): bool
{
    $host = preg_replace('/:\d+$/', '', request_host());

    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

function asset(string $path): string
{
    return base_url('assets/' . ltrim($path, '/'));
}

function storage_path(string $path = ''): string
{
    $basePath = rtrim((string) app_config('storage_path'), '/\\');

    if ($path === '') {
        return $basePath;
    }

    return $basePath . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
}

function relative_storage_path(string $absolutePath): string
{
    $basePath = rtrim(storage_path(), '/\\');
    $normalizedAbsolute = str_replace('\\', '/', $absolutePath);
    $normalizedBase = str_replace('\\', '/', $basePath);

    if (strpos($normalizedAbsolute, $normalizedBase) !== 0) {
        return $absolutePath;
    }

    return ltrim(substr($normalizedAbsolute, strlen($normalizedBase)), '/');
}

function ensure_directory(string $directoryPath): void
{
    if (!is_dir($directoryPath)) {
        mkdir($directoryPath, 0775, true);
    }
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][$type][] = $message;
}

function pull_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $flashes;
}

function active_user(): ?array
{
    $user = $_SESSION['auth'] ?? null;

    return is_array($user) ? $user : null;
}
