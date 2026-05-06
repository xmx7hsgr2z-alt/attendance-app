<?php
declare(strict_types=1);

namespace App\Core;

class Response
{
    private static function sendSecurityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(self), microphone=(), geolocation=(), fullscreen=(self)');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; connect-src 'self'; media-src 'self' blob:; font-src 'self'");

        if (request_is_https() && !request_is_localhost()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function html(string $content, int $status = 200): void
    {
        http_response_code($status);
        self::sendSecurityHeaders();
        header('Content-Type: text/html; charset=UTF-8');
        echo $content;
        exit;
    }

    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        self::sendSecurityHeaders();
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $location): void
    {
        header('Location: ' . $location);
        exit;
    }

    public static function csv(string $filename, array $headers, array $rows): void
    {
        http_response_code(200);
        self::sendSecurityHeaders();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $stream = fopen('php://output', 'wb');

        if ($stream === false) {
            self::json([
                'success' => false,
                'message' => 'Unable to stream the export file.',
            ], 500);
        }

        fputcsv($stream, $headers);

        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }

        fclose($stream);
        exit;
    }
}
