<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class FaceRepository
{
    public function __construct(private Database $database)
    {
    }

    public function createLivenessSession(array $data): int
    {
        $this->database->execute(
            'INSERT INTO face_liveness_sessions (
                session_uuid,
                student_id,
                attendance_session_id,
                purpose,
                initiated_by_role,
                initiated_by_identifier,
                status,
                challenge_type,
                created_at
            ) VALUES (
                :session_uuid,
                :student_id,
                :attendance_session_id,
                :purpose,
                :initiated_by_role,
                :initiated_by_identifier,
                :status,
                :challenge_type,
                NOW()
            )',
            [
                'session_uuid' => $data['session_uuid'],
                'student_id' => $data['student_id'],
                'attendance_session_id' => $data['attendance_session_id'],
                'purpose' => $data['purpose'],
                'initiated_by_role' => $data['initiated_by_role'],
                'initiated_by_identifier' => $data['initiated_by_identifier'],
                'status' => $data['status'] ?? 'created',
                'challenge_type' => $data['challenge_type'],
            ]
        );

        return (int) $this->database->pdo()->lastInsertId();
    }

    public function findLivenessSession(string $sessionUuid): ?array
    {
        return $this->database->fetchOne(
            'SELECT * FROM face_liveness_sessions WHERE session_uuid = :session_uuid LIMIT 1',
            ['session_uuid' => $sessionUuid]
        );
    }

    public function completeLivenessSession(string $sessionUuid, array $data): void
    {
        $this->database->execute(
            'UPDATE face_liveness_sessions
            SET status = :status,
                liveness_confidence = :liveness_confidence,
                error_message = :error_message,
                reference_image_path = :reference_image_path,
                reference_image_sha1 = :reference_image_sha1,
                raw_result_json = :raw_result_json,
                completed_at = NOW()
            WHERE session_uuid = :session_uuid',
            [
                'status' => $data['status'],
                'liveness_confidence' => $data['liveness_confidence'],
                'error_message' => $data['error_message'],
                'reference_image_path' => $data['reference_image_path'],
                'reference_image_sha1' => $data['reference_image_sha1'],
                'raw_result_json' => $data['raw_result_json'],
                'session_uuid' => $sessionUuid,
            ]
        );
    }

    public function createFaceSample(array $data): int
    {
        $this->database->execute(
            'INSERT INTO face_samples (
                student_id,
                liveness_session_id,
                sample_uuid,
                descriptor_hash,
                capture_source,
                descriptor_json,
                image_path,
                quality_score,
                created_at
            ) VALUES (
                :student_id,
                :liveness_session_id,
                :sample_uuid,
                :descriptor_hash,
                :capture_source,
                :descriptor_json,
                :image_path,
                :quality_score,
                NOW()
            )',
            [
                'student_id' => $data['student_id'],
                'liveness_session_id' => $data['liveness_session_id'],
                'sample_uuid' => $data['sample_uuid'],
                'descriptor_hash' => $data['descriptor_hash'],
                'capture_source' => $data['capture_source'],
                'descriptor_json' => $data['descriptor_json'],
                'image_path' => $data['image_path'],
                'quality_score' => $data['quality_score'],
            ]
        );

        return (int) $this->database->pdo()->lastInsertId();
    }

    public function countFaceSamples(int $studentId): int
    {
        return (int) $this->database->fetchValue(
            'SELECT COUNT(*) FROM face_samples WHERE student_id = :student_id',
            ['student_id' => $studentId]
        );
    }

    public function faceSamplesForStudent(int $studentId): array
    {
        return $this->database->fetchAll(
            'SELECT * FROM face_samples WHERE student_id = :student_id ORDER BY created_at ASC',
            ['student_id' => $studentId]
        );
    }

    public function updateStudentFaceState(int $studentId, array $data): void
    {
        $this->database->execute(
            'UPDATE students
            SET face_status = :face_status,
                face_samples_count = :face_samples_count,
                face_last_error = :face_last_error,
                face_last_enrolled_at = :face_last_enrolled_at,
                face_last_verified_at = :face_last_verified_at
            WHERE id = :student_id',
            [
                'face_status' => $data['face_status'],
                'face_samples_count' => $data['face_samples_count'],
                'face_last_error' => $data['face_last_error'],
                'face_last_enrolled_at' => $data['face_last_enrolled_at'],
                'face_last_verified_at' => $data['face_last_verified_at'],
                'student_id' => $studentId,
            ]
        );
    }

    public function createVerificationAttempt(array $data): int
    {
        $this->database->execute(
            'INSERT INTO face_verification_attempts (
                student_id,
                attendance_session_id,
                liveness_session_id,
                expected_user_id,
                matched_user_id,
                match_similarity,
                liveness_confidence,
                success,
                failure_reason,
                created_at
            ) VALUES (
                :student_id,
                :attendance_session_id,
                :liveness_session_id,
                :expected_user_id,
                :matched_user_id,
                :match_similarity,
                :liveness_confidence,
                :success,
                :failure_reason,
                NOW()
            )',
            [
                'student_id' => $data['student_id'],
                'attendance_session_id' => $data['attendance_session_id'],
                'liveness_session_id' => $data['liveness_session_id'],
                'expected_user_id' => $data['expected_user_id'],
                'matched_user_id' => $data['matched_user_id'],
                'match_similarity' => $data['match_similarity'],
                'liveness_confidence' => $data['liveness_confidence'],
                'success' => $data['success'] ? 1 : 0,
                'failure_reason' => $data['failure_reason'],
            ]
        );

        return (int) $this->database->pdo()->lastInsertId();
    }

    public function clearStudentFaceData(int $studentId): void
    {
        $this->database->execute(
            'DELETE FROM face_verification_attempts WHERE student_id = :student_id',
            ['student_id' => $studentId]
        );

        $this->database->execute(
            'DELETE FROM face_samples WHERE student_id = :student_id',
            ['student_id' => $studentId]
        );

        $this->database->execute(
            'DELETE FROM face_liveness_sessions WHERE student_id = :student_id',
            ['student_id' => $studentId]
        );
    }
}
