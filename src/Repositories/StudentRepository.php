<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class StudentRepository
{
    public function __construct(private Database $database)
    {
    }

    public function allWithStats(): array
    {
        return $this->database->fetchAll(
            'SELECT
                students.id,
                students.student_code,
                students.face_user_id,
                students.full_name,
                students.email,
                students.department,
                students.face_status,
                students.face_samples_count,
                students.face_last_error,
                students.face_last_enrolled_at,
                students.face_last_verified_at,
                students.created_at,
                COALESCE(attendance_summary.attendance_count, 0) AS attendance_count
            FROM students
            LEFT JOIN (
                SELECT student_id, COUNT(*) AS attendance_count
                FROM attendance_records
                GROUP BY student_id
            ) AS attendance_summary ON attendance_summary.student_id = students.id
            ORDER BY students.created_at DESC, students.full_name ASC'
        );
    }

    public function create(array $data): int
    {
        $this->database->execute(
            'INSERT INTO students (
                student_code,
                face_user_id,
                full_name,
                email,
                department,
                password_hash,
                created_at
            ) VALUES (
                :student_code,
                :face_user_id,
                :full_name,
                :email,
                :department,
                :password_hash,
                NOW()
            )',
            [
                'student_code' => $data['student_code'],
                'face_user_id' => $data['face_user_id'],
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'department' => $data['department'],
                'password_hash' => $data['password_hash'],
            ]
        );

        return (int) $this->database->pdo()->lastInsertId();
    }

    public function deleteByStudentCode(string $studentCode): void
    {
        $this->database->execute(
            'DELETE FROM students WHERE student_code = :student_code',
            ['student_code' => $studentCode]
        );
    }

    public function findById(int $studentId): ?array
    {
        return $this->database->fetchOne(
            'SELECT * FROM students WHERE id = :id LIMIT 1',
            ['id' => $studentId]
        );
    }

    public function findByStudentCode(string $studentCode): ?array
    {
        return $this->database->fetchOne(
            'SELECT * FROM students WHERE student_code = :student_code LIMIT 1',
            ['student_code' => $studentCode]
        );
    }
}
