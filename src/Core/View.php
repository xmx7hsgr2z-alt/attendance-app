<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public function __construct(private string $basePath)
    {
    }

    public function render(string $template, array $data = []): string
    {
        $filePath = $this->basePath . '/' . $template . '.php';

        if (!is_file($filePath)) {
            throw new RuntimeException('View not found: ' . $template);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $filePath;

        return (string) ob_get_clean();
    }
}
