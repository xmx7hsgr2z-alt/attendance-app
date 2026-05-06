<?php
declare(strict_types=1);

namespace App\Services;

class FaceRecognitionService
{
    private array $requiredModelFiles = [
        'ssd_mobilenetv1_model-weights_manifest.json',
        'ssd_mobilenetv1_model.bin',
        'face_landmark_68_model-weights_manifest.json',
        'face_landmark_68_model.bin',
        'face_recognition_model-weights_manifest.json',
        'face_recognition_model.bin',
    ];

    public function __construct(private array $faceConfig)
    {
    }

    public function status(): array
    {
        if (!$this->isEnabled()) {
            return [
                'enabled' => false,
                'configured' => false,
                'provider' => $this->faceConfig['provider'],
                'required_samples' => (int) $this->faceConfig['required_samples'],
                'minimum_capture_quality' => (float) $this->faceConfig['minimum_capture_quality'],
                'minimum_detection_confidence' => (float) $this->faceConfig['minimum_detection_confidence'],
                'max_descriptor_distance' => (float) $this->faceConfig['max_descriptor_distance'],
                'capture_burst_frames' => (int) $this->faceConfig['capture_burst_frames'],
                'model_url' => base_url('assets/models/face-api'),
                'reason' => 'Face recognition is disabled in configuration.',
            ];
        }

        if (!$this->hasModels()) {
            return [
                'enabled' => true,
                'configured' => false,
                'provider' => $this->faceConfig['provider'],
                'required_samples' => (int) $this->faceConfig['required_samples'],
                'minimum_capture_quality' => (float) $this->faceConfig['minimum_capture_quality'],
                'minimum_detection_confidence' => (float) $this->faceConfig['minimum_detection_confidence'],
                'max_descriptor_distance' => (float) $this->faceConfig['max_descriptor_distance'],
                'capture_burst_frames' => (int) $this->faceConfig['capture_burst_frames'],
                'model_url' => base_url('assets/models/face-api'),
                'reason' => 'Local face-api model files are missing. Rebuild the frontend assets and sync assets/models/face-api.',
            ];
        }

        return [
            'enabled' => true,
            'configured' => true,
            'provider' => $this->faceConfig['provider'],
            'required_samples' => (int) $this->faceConfig['required_samples'],
            'minimum_capture_quality' => (float) $this->faceConfig['minimum_capture_quality'],
            'minimum_detection_confidence' => (float) $this->faceConfig['minimum_detection_confidence'],
            'max_descriptor_distance' => (float) $this->faceConfig['max_descriptor_distance'],
            'capture_burst_frames' => (int) $this->faceConfig['capture_burst_frames'],
            'model_url' => base_url('assets/models/face-api'),
            'reason' => null,
        ];
    }

    public function createCaptureSession(): array
    {
        $this->assertConfigured();

        return [
            'session_id' => $this->generateIdentifier('capture'),
            'mode' => 'browser-webcam',
            'model_url' => base_url('assets/models/face-api'),
            'capture_burst_frames' => (int) $this->faceConfig['capture_burst_frames'],
            'minimum_capture_quality' => (float) $this->faceConfig['minimum_capture_quality'],
            'minimum_detection_confidence' => (float) $this->faceConfig['minimum_detection_confidence'],
        ];
    }

    public function normalizeCapturePayload(array $payload): array
    {
        $this->assertConfigured();

        $descriptor = $this->normalizeDescriptor($payload['descriptor'] ?? []);
        $snapshotBytes = $this->decodeSnapshot((string) ($payload['snapshot'] ?? ''));
        $quality = $this->normalizeQuality($payload['quality'] ?? 0);
        $metadata = $this->sanitizeMetadata(is_array($payload['metadata'] ?? null) ? $payload['metadata'] : []);

        if (($metadata['face_count'] ?? 1) !== 1) {
            throw new FaceRecognitionException('Exactly one face must be visible in the camera frame.');
        }

        if (($metadata['detector_score'] ?? 1.0) < (float) $this->faceConfig['minimum_detection_confidence']) {
            throw new FaceRecognitionException('Face detection confidence was too low. Move closer and improve lighting, then try again.');
        }

        if ($quality < (float) $this->faceConfig['minimum_capture_quality']) {
            throw new FaceRecognitionException('Capture quality was too low. Keep your face centered, uncovered, and well lit.');
        }

        return [
            'descriptor' => $descriptor,
            'snapshot_bytes' => $snapshotBytes,
            'snapshot_sha1' => sha1($snapshotBytes),
            'quality' => $quality,
            'metadata' => $metadata,
        ];
    }

    public function descriptorHash(array $descriptor): string
    {
        return sha1(json_encode($descriptor, JSON_UNESCAPED_SLASHES));
    }

    public function sampleUuid(): string
    {
        return $this->generateIdentifier('sample');
    }

    public function verifyDescriptor(array $probeDescriptor, array $samples): array
    {
        $this->assertConfigured();

        $referenceDescriptors = [];
        $distanceMap = [];

        foreach ($samples as $sample) {
            $descriptorJson = $sample['descriptor_json'] ?? null;
            if (!is_string($descriptorJson) || trim($descriptorJson) === '') {
                continue;
            }

            $descriptor = json_decode($descriptorJson, true);
            if (!is_array($descriptor)) {
                continue;
            }

            $normalized = $this->normalizeDescriptor($descriptor);
            $referenceDescriptors[] = $normalized;
            $distanceMap[] = [
                'sample_uuid' => (string) ($sample['sample_uuid'] ?? ''),
                'distance' => $this->euclideanDistance($probeDescriptor, $normalized),
            ];
        }

        if ($referenceDescriptors === []) {
            throw new FaceRecognitionException('No enrolled face samples were found for this student.');
        }

        usort($distanceMap, static fn(array $left, array $right): int => $left['distance'] <=> $right['distance']);

        $best = $distanceMap[0];
        $topDistances = array_column(array_slice($distanceMap, 0, min(2, count($distanceMap))), 'distance');
        $topAverageDistance = array_sum($topDistances) / count($topDistances);
        $centroidDistance = $this->euclideanDistance($probeDescriptor, $this->averageDescriptor($referenceDescriptors));
        $threshold = (float) $this->faceConfig['max_descriptor_distance'];

        $matched = $best['distance'] <= $threshold;
        if (count($distanceMap) > 1) {
            $matched = $matched && (
                $topAverageDistance <= ($threshold * 1.10)
                || $centroidDistance <= ($threshold * 1.10)
            );
        }

        return [
            'matched' => $matched,
            'distance' => round((float) $best['distance'], 6),
            'top_average_distance' => round((float) $topAverageDistance, 6),
            'centroid_distance' => round((float) $centroidDistance, 6),
            'similarity' => round(max(0.0, min(100.0, 100.0 - ($best['distance'] * 100.0))), 2),
            'sample_uuid' => (string) $best['sample_uuid'],
            'sample_count' => count($distanceMap),
        ];
    }

    private function normalizeDescriptor($descriptor): array
    {
        if (!is_array($descriptor) || count($descriptor) !== 128) {
            throw new FaceRecognitionException('Face descriptor data is missing or malformed.');
        }

        $normalized = [];

        foreach ($descriptor as $value) {
            if (!is_numeric($value)) {
                throw new FaceRecognitionException('Face descriptor values must be numeric.');
            }

            $normalizedValue = (float) $value;
            if (!is_finite($normalizedValue)) {
                throw new FaceRecognitionException('Face descriptor values must be finite numbers.');
            }

            $normalized[] = round($normalizedValue, 8);
        }

        return $normalized;
    }

    private function decodeSnapshot(string $snapshot): string
    {
        if (!preg_match('#^data:image/(?:jpeg|jpg|png);base64,(.+)$#i', $snapshot, $matches)) {
            throw new FaceRecognitionException('A valid webcam snapshot is required to complete face verification.');
        }

        $bytes = base64_decode($matches[1], true);
        if (!is_string($bytes) || $bytes === '') {
            throw new FaceRecognitionException('The webcam snapshot could not be decoded.');
        }

        if (strlen($bytes) > 8 * 1024 * 1024) {
            throw new FaceRecognitionException('The webcam snapshot is too large to process safely.');
        }

        return $bytes;
    }

    private function normalizeQuality($quality): float
    {
        if (!is_numeric($quality)) {
            throw new FaceRecognitionException('Capture quality data is missing.');
        }

        return round(max(0.0, min(100.0, (float) $quality)), 2);
    }

    private function sanitizeMetadata(array $metadata): array
    {
        return [
            'face_count' => max(0, (int) ($metadata['face_count'] ?? 1)),
            'detector_score' => max(0.0, min(1.0, (float) ($metadata['detector_score'] ?? 1.0))),
            'frame_count' => max(1, (int) ($metadata['frame_count'] ?? 1)),
            'average_box_width' => max(0.0, (float) ($metadata['average_box_width'] ?? 0.0)),
            'average_box_height' => max(0.0, (float) ($metadata['average_box_height'] ?? 0.0)),
            'center_offset' => max(0.0, (float) ($metadata['center_offset'] ?? 0.0)),
            'capture_mode' => (string) ($metadata['capture_mode'] ?? 'browser-webcam'),
        ];
    }

    private function averageDescriptor(array $descriptors): array
    {
        $count = count($descriptors);
        $average = array_fill(0, 128, 0.0);

        foreach ($descriptors as $descriptor) {
            foreach ($descriptor as $index => $value) {
                $average[$index] += $value;
            }
        }

        foreach ($average as $index => $value) {
            $average[$index] = $value / max(1, $count);
        }

        return $average;
    }

    private function euclideanDistance(array $left, array $right): float
    {
        $sum = 0.0;

        foreach ($left as $index => $leftValue) {
            $delta = $leftValue - ($right[$index] ?? 0.0);
            $sum += $delta * $delta;
        }

        return sqrt($sum);
    }

    private function hasModels(): bool
    {
        $directory = (string) ($this->faceConfig['model_directory'] ?? '');
        if ($directory === '' || !is_dir($directory)) {
            return false;
        }

        foreach ($this->requiredModelFiles as $fileName) {
            if (!is_file($directory . DIRECTORY_SEPARATOR . $fileName)) {
                return false;
            }
        }

        return true;
    }

    private function isEnabled(): bool
    {
        return (bool) $this->faceConfig['enabled'];
    }

    private function assertConfigured(): void
    {
        $status = $this->status();

        if (!$status['configured']) {
            throw new FaceRecognitionException((string) $status['reason']);
        }
    }

    private function generateIdentifier(string $prefix): string
    {
        return $prefix . '-' . bin2hex(random_bytes(16));
    }
}
