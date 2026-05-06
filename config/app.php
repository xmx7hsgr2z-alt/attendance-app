<?php
declare(strict_types=1);

return [
    'app_name' => getenv('APP_NAME') ?: 'Attendance Hub',
    'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Kolkata',
    'session_name' => getenv('APP_SESSION_NAME') ?: 'attendance_hub_session',
    'storage_path' => ROOT_PATH . '/storage',
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'database' => getenv('DB_DATABASE') ?: 'attendance_system',
        'username' => getenv('DB_USERNAME') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
    ],
    'face' => [
        'enabled' => filter_var(getenv('FACE_ENABLED') ?: 'true', FILTER_VALIDATE_BOOLEAN),
        'provider' => getenv('FACE_PROVIDER') ?: 'browser-face-api',
        'required_samples' => max(1, (int) (getenv('FACE_REQUIRED_SAMPLES') ?: 3)),
        'minimum_capture_quality' => (float) (getenv('FACE_MIN_CAPTURE_QUALITY') ?: 78),
        'minimum_detection_confidence' => (float) (getenv('FACE_MIN_DETECTION_CONFIDENCE') ?: 0.82),
        'max_descriptor_distance' => (float) (getenv('FACE_MAX_DESCRIPTOR_DISTANCE') ?: 0.48),
        'capture_burst_frames' => max(1, min(5, (int) (getenv('FACE_CAPTURE_BURST_FRAMES') ?: 3))),
        'challenge_type' => getenv('FACE_CAPTURE_MODE') ?: 'multi-frame-webcam',
        'model_directory' => ROOT_PATH . '/assets/models/face-api',
        'image_directory' => ROOT_PATH . '/storage/faces',
        'verification_directory' => ROOT_PATH . '/storage/verifications',
    ],
];
