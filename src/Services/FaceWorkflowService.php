<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AttendanceRepository;
use App\Repositories\FaceRepository;
use App\Repositories\StudentRepository;
use RuntimeException;

class FaceWorkflowService
{
    public function __construct(
        private StudentRepository $students,
        private AttendanceRepository $attendance,
        private FaceRepository $faces,
        private FaceRecognitionService $recognition,
        private FaceAssetService $assets
    ) {
    }

    public function systemStatus(): array
    {
        return $this->recognition->status();
    }

    public function studentFaceProfile(array $student): array
    {
        return [
            'face_user_id' => $student['face_user_id'],
            'face_status' => $student['face_status'],
            'face_samples_count' => (int) $student['face_samples_count'],
            'face_required_samples' => (int) app_config('face.required_samples'),
            'face_ready' => $student['face_status'] === 'ready',
            'face_last_error' => $student['face_last_error'],
            'face_last_enrolled_at' => $student['face_last_enrolled_at'],
            'face_last_verified_at' => $student['face_last_verified_at'],
        ];
    }

    public function startEnrollment(array $teacherUser, array $student): array
    {
        $captureSession = $this->recognition->createCaptureSession();

        $this->faces->createLivenessSession([
            'session_uuid' => $captureSession['session_id'],
            'student_id' => (int) $student['id'],
            'attendance_session_id' => null,
            'purpose' => 'enrollment',
            'initiated_by_role' => 'teacher',
            'initiated_by_identifier' => (string) ($teacherUser['username'] ?? 'teacher'),
            'challenge_type' => (string) app_config('face.challenge_type'),
        ]);

        return [
            'capture_session' => $captureSession,
            'student_face' => $this->studentFaceProfile($student),
            'face_system' => $this->systemStatus(),
        ];
    }

    public function completeEnrollment(string $sessionUuid, array $payload): array
    {
        $session = $this->faces->findLivenessSession($sessionUuid);
        if ($session === null || $session['purpose'] !== 'enrollment') {
            throw new RuntimeException('That enrollment session could not be found.');
        }

        if ($session['status'] !== 'created') {
            throw new RuntimeException('This enrollment session has already been processed.');
        }

        $student = $this->students->findById((int) $session['student_id']);
        if ($student === null) {
            throw new RuntimeException('The student linked to this enrollment session no longer exists.');
        }

        try {
            $capture = $this->recognition->normalizeCapturePayload($payload);
        } catch (FaceRecognitionException $exception) {
            $this->markEnrollmentFailure($sessionUuid, $student, $exception->getMessage());
            throw $exception;
        }

        $imagePath = $this->assets->saveEnrollmentImage(
            (string) $student['student_code'],
            $sessionUuid,
            $capture['snapshot_bytes']
        );

        $livenessRow = $this->faces->findLivenessSession($sessionUuid);
        $this->faces->createFaceSample([
            'student_id' => (int) $student['id'],
            'liveness_session_id' => (int) ($livenessRow['id'] ?? 0),
            'sample_uuid' => $this->recognition->sampleUuid(),
            'descriptor_hash' => $this->recognition->descriptorHash($capture['descriptor']),
            'capture_source' => 'browser-webcam',
            'descriptor_json' => json_encode($capture['descriptor'], JSON_UNESCAPED_SLASHES),
            'image_path' => $imagePath,
            'quality_score' => $capture['quality'],
        ]);

        $sampleCount = $this->faces->countFaceSamples((int) $student['id']);
        $faceStatus = $sampleCount >= (int) app_config('face.required_samples') ? 'ready' : 'in_progress';
        $now = date('Y-m-d H:i:s');

        $this->faces->updateStudentFaceState((int) $student['id'], [
            'face_status' => $faceStatus,
            'face_samples_count' => $sampleCount,
            'face_last_error' => null,
            'face_last_enrolled_at' => $now,
            'face_last_verified_at' => $student['face_last_verified_at'],
        ]);

        $this->faces->completeLivenessSession($sessionUuid, [
            'status' => 'completed',
            'liveness_confidence' => $capture['quality'],
            'error_message' => null,
            'reference_image_path' => $imagePath,
            'reference_image_sha1' => $capture['snapshot_sha1'],
            'raw_result_json' => json_encode($capture['metadata'], JSON_UNESCAPED_SLASHES),
        ]);

        $updatedStudent = $this->students->findById((int) $student['id']);

        return [
            'student_face' => $this->studentFaceProfile($updatedStudent ?? $student),
            'face_system' => $this->systemStatus(),
        ];
    }

    public function resetEnrollment(array $student): void
    {
        $samples = $this->faces->faceSamplesForStudent((int) $student['id']);

        foreach ($samples as $sample) {
            $this->assets->deleteRelativePath($sample['image_path'] ?? null);
        }

        $this->assets->deleteStudentFaceDirectory((string) $student['student_code']);
        $this->assets->deleteStudentVerificationDirectory((string) $student['student_code']);
        $this->faces->clearStudentFaceData((int) $student['id']);
        $this->faces->updateStudentFaceState((int) $student['id'], [
            'face_status' => 'not_started',
            'face_samples_count' => 0,
            'face_last_error' => null,
            'face_last_enrolled_at' => null,
            'face_last_verified_at' => $student['face_last_verified_at'],
        ]);
    }

    public function startAttendance(array $student, string $attendanceCode): array
    {
        if ($student['face_status'] !== 'ready') {
            throw new RuntimeException('Face attendance is not ready for this account yet. Ask the teacher to complete enrollment first.');
        }

        $attendanceSession = $this->attendance->findSessionByCode($attendanceCode);
        if ($attendanceSession === null) {
            throw new RuntimeException('That attendance code was not found.');
        }

        if ($attendanceSession['status'] !== 'open') {
            throw new RuntimeException('This attendance session is already closed.');
        }

        $captureSession = $this->recognition->createCaptureSession();

        $this->faces->createLivenessSession([
            'session_uuid' => $captureSession['session_id'],
            'student_id' => (int) $student['id'],
            'attendance_session_id' => (int) $attendanceSession['id'],
            'purpose' => 'attendance',
            'initiated_by_role' => 'student',
            'initiated_by_identifier' => (string) $student['student_code'],
            'challenge_type' => (string) app_config('face.challenge_type'),
        ]);

        return [
            'capture_session' => $captureSession,
            'attendance_session' => [
                'title' => $attendanceSession['title'],
                'ends_at' => $attendanceSession['ends_at'],
            ],
            'student_face' => $this->studentFaceProfile($student),
            'face_system' => $this->systemStatus(),
        ];
    }

    public function completeAttendance(string $sessionUuid, array $student, string $attendanceCode, array $payload): array
    {
        $session = $this->faces->findLivenessSession($sessionUuid);
        if ($session === null || $session['purpose'] !== 'attendance') {
            throw new RuntimeException('That face attendance session could not be found.');
        }

        if ((int) $session['student_id'] !== (int) $student['id']) {
            throw new RuntimeException('This face attendance session does not belong to the current student.');
        }

        if ($session['status'] !== 'created') {
            throw new RuntimeException('This face attendance session has already been processed.');
        }

        $livenessRowId = (int) $session['id'];
        $attendanceSession = $this->attendance->findSessionByCode($attendanceCode);

        if ($attendanceSession === null || (int) $attendanceSession['id'] !== (int) $session['attendance_session_id']) {
            throw new RuntimeException('The attendance code no longer matches this face attendance session.');
        }

        try {
            $capture = $this->recognition->normalizeCapturePayload($payload);
        } catch (FaceRecognitionException $exception) {
            $this->faces->completeLivenessSession($sessionUuid, [
                'status' => 'failed',
                'liveness_confidence' => null,
                'error_message' => $exception->getMessage(),
                'reference_image_path' => null,
                'reference_image_sha1' => null,
                'raw_result_json' => null,
            ]);

            $this->faces->createVerificationAttempt([
                'student_id' => (int) $student['id'],
                'attendance_session_id' => (int) $attendanceSession['id'],
                'liveness_session_id' => $livenessRowId,
                'expected_user_id' => (string) $student['face_user_id'],
                'matched_user_id' => null,
                'match_similarity' => null,
                'liveness_confidence' => null,
                'success' => false,
                'failure_reason' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $verificationImagePath = $this->assets->saveVerificationImage(
            (string) $student['student_code'],
            $sessionUuid,
            $capture['snapshot_bytes']
        );

        $samples = $this->faces->faceSamplesForStudent((int) $student['id']);

        try {
            $match = $this->recognition->verifyDescriptor($capture['descriptor'], $samples);
        } catch (FaceRecognitionException $exception) {
            $this->faces->completeLivenessSession($sessionUuid, [
                'status' => 'failed',
                'liveness_confidence' => $capture['quality'],
                'error_message' => $exception->getMessage(),
                'reference_image_path' => $verificationImagePath,
                'reference_image_sha1' => $capture['snapshot_sha1'],
                'raw_result_json' => json_encode([
                    'capture' => $capture['metadata'],
                ], JSON_UNESCAPED_SLASHES),
            ]);

            $this->faces->createVerificationAttempt([
                'student_id' => (int) $student['id'],
                'attendance_session_id' => (int) $attendanceSession['id'],
                'liveness_session_id' => $livenessRowId,
                'expected_user_id' => (string) $student['face_user_id'],
                'matched_user_id' => null,
                'match_similarity' => null,
                'liveness_confidence' => $capture['quality'],
                'success' => false,
                'failure_reason' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $expectedUserId = (string) $student['face_user_id'];

        if (!$match['matched']) {
            $message = 'Face verification did not match the enrolled student profile with enough confidence.';

            $this->faces->completeLivenessSession($sessionUuid, [
                'status' => 'failed',
                'liveness_confidence' => $capture['quality'],
                'error_message' => $message,
                'reference_image_path' => $verificationImagePath,
                'reference_image_sha1' => $capture['snapshot_sha1'],
                'raw_result_json' => json_encode([
                    'capture' => $capture['metadata'],
                    'match' => $match,
                ], JSON_UNESCAPED_SLASHES),
            ]);

            $this->faces->createVerificationAttempt([
                'student_id' => (int) $student['id'],
                'attendance_session_id' => (int) $attendanceSession['id'],
                'liveness_session_id' => $livenessRowId,
                'expected_user_id' => $expectedUserId,
                'matched_user_id' => null,
                'match_similarity' => $match['similarity'],
                'liveness_confidence' => $capture['quality'],
                'success' => false,
                'failure_reason' => $message,
            ]);

            throw new FaceRecognitionException($message);
        }

        $record = $this->attendance->markAttendanceByCode(
            $attendanceCode,
            (int) $student['id'],
            'face',
            sprintf('Quality %.2f, descriptor distance %.4f', $capture['quality'], $match['distance'])
        );

        $this->faces->completeLivenessSession($sessionUuid, [
            'status' => 'completed',
            'liveness_confidence' => $capture['quality'],
            'error_message' => null,
            'reference_image_path' => $verificationImagePath,
            'reference_image_sha1' => $capture['snapshot_sha1'],
            'raw_result_json' => json_encode([
                'capture' => $capture['metadata'],
                'match' => $match,
            ], JSON_UNESCAPED_SLASHES),
        ]);

        $this->faces->createVerificationAttempt([
            'student_id' => (int) $student['id'],
            'attendance_session_id' => (int) $attendanceSession['id'],
            'liveness_session_id' => $livenessRowId,
            'expected_user_id' => $expectedUserId,
            'matched_user_id' => $expectedUserId,
            'match_similarity' => $match['similarity'],
            'liveness_confidence' => $capture['quality'],
            'success' => true,
            'failure_reason' => null,
        ]);

        $this->faces->updateStudentFaceState((int) $student['id'], [
            'face_status' => (string) $student['face_status'],
            'face_samples_count' => (int) $student['face_samples_count'],
            'face_last_error' => null,
            'face_last_enrolled_at' => $student['face_last_enrolled_at'],
            'face_last_verified_at' => date('Y-m-d H:i:s'),
        ]);

        return [
            'record' => $record,
            'scores' => [
                'capture_quality' => $capture['quality'],
                'match_similarity' => $match['similarity'],
                'match_distance' => $match['distance'],
            ],
        ];
    }

    private function markEnrollmentFailure(string $sessionUuid, array $student, string $message): void
    {
        $this->faces->completeLivenessSession($sessionUuid, [
            'status' => 'failed',
            'liveness_confidence' => null,
            'error_message' => $message,
            'reference_image_path' => null,
            'reference_image_sha1' => null,
            'raw_result_json' => null,
        ]);

        $this->faces->updateStudentFaceState((int) $student['id'], [
            'face_status' => (int) $student['face_samples_count'] > 0 ? 'in_progress' : 'failed',
            'face_samples_count' => (int) $student['face_samples_count'],
            'face_last_error' => $message,
            'face_last_enrolled_at' => $student['face_last_enrolled_at'],
            'face_last_verified_at' => $student['face_last_verified_at'],
        ]);
    }
}
