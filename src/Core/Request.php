<?php
declare(strict_types=1);

namespace App\Core;

class Request
{
    private ?array $jsonPayload = null;

    public function __construct(
        private string $method,
        private string $path,
        private array $query,
        private array $post,
        private array $server,
        private array $files
    ) {
    }

    public static function capture(): self
    {
        $requestUri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $path = $requestUri;

        if (APP_BASE_PATH !== '' && strpos($path, APP_BASE_PATH) === 0) {
            $path = substr($path, strlen(APP_BASE_PATH)) ?: '/';
        }

        if (strpos($path, '/index.php/') === 0) {
            $path = substr($path, strlen('/index.php'));
        } elseif ($path === '/index.php') {
            $path = '/';
        }

        $path = '/' . trim($path, '/');

        if ($path === '//') {
            $path = '/';
        }

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $path,
            $_GET,
            $_POST,
            $_SERVER,
            $_FILES
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function input(?string $key = null, $default = null)
    {
        $payload = array_merge($this->post, $this->json());

        if ($key === null) {
            return $payload;
        }

        return $payload[$key] ?? $default;
    }

    public function query(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    public function header(string $key, ?string $default = null): ?string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $key));

        if ($key === 'Content-Type') {
            $serverKey = 'CONTENT_TYPE';
        }

        $value = $this->server[$serverKey] ?? $default;

        return $value !== null ? (string) $value : null;
    }

    public function json(): array
    {
        if ($this->jsonPayload !== null) {
            return $this->jsonPayload;
        }

        $contentType = strtolower((string) $this->header('Content-Type', ''));

        if (strpos($contentType, 'application/json') === false) {
            $this->jsonPayload = [];
            return $this->jsonPayload;
        }

        $rawPayload = file_get_contents('php://input');

        if (!is_string($rawPayload) || trim($rawPayload) === '') {
            $this->jsonPayload = [];
            return $this->jsonPayload;
        }

        $decoded = json_decode($rawPayload, true);
        $this->jsonPayload = is_array($decoded) ? $decoded : [];

        return $this->jsonPayload;
    }
}
