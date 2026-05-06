<?php
declare(strict_types=1);

namespace App\Services;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class FaceAssetService
{
    public function saveEnrollmentImage(string $studentCode, string $sessionUuid, string $bytes): string
    {
        return $this->saveImage(
            storage_path('faces/' . $this->sanitizeSegment($studentCode)),
            'enrollment-' . $sessionUuid . '.jpg',
            $bytes
        );
    }

    public function saveVerificationImage(string $studentCode, string $sessionUuid, string $bytes): string
    {
        return $this->saveImage(
            storage_path('verifications/' . $this->sanitizeSegment($studentCode)),
            'verification-' . $sessionUuid . '.jpg',
            $bytes
        );
    }

    public function deleteRelativePath(?string $relativePath): void
    {
        if (!is_string($relativePath) || $relativePath === '') {
            return;
        }

        $absolutePath = storage_path($relativePath);

        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }

    public function deleteStudentFaceDirectory(string $studentCode): void
    {
        $this->deleteDirectory(storage_path('faces/' . $this->sanitizeSegment($studentCode)));
    }

    public function deleteStudentVerificationDirectory(string $studentCode): void
    {
        $this->deleteDirectory(storage_path('verifications/' . $this->sanitizeSegment($studentCode)));
    }

    private function deleteDirectory(string $directoryPath): void
    {
        if (!is_dir($directoryPath)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directoryPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
                continue;
            }

            unlink($item->getPathname());
        }

        rmdir($directoryPath);
    }

    private function sanitizeSegment(string $value): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $value) ?: 'face';
    }

    private function saveImage(string $directoryPath, string $fileName, string $bytes): string
    {
        ensure_directory($directoryPath);

        $filePath = $directoryPath . DIRECTORY_SEPARATOR . $fileName;
        file_put_contents($filePath, $bytes);

        return relative_storage_path($filePath);
    }
}
