<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class AuthService
{
    public function __construct(private Database $database)
    {
    }

    public function user(): ?array
    {
        $user = $_SESSION['auth'] ?? null;

        return is_array($user) ? $user : null;
    }

    public function isTeacher(): bool
    {
        return ($this->user()['role'] ?? null) === 'teacher';
    }

    public function isStudent(): bool
    {
        return ($this->user()['role'] ?? null) === 'student';
    }

    public function attemptTeacher(string $username, string $password): bool
    {
        $teacher = $this->database->fetchOne(
            'SELECT id, username, password_hash, role FROM users WHERE username = :username LIMIT 1',
            ['username' => $username]
        );

        if ($teacher === null || !password_verify($password, $teacher['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['auth'] = [
            'id' => (int) $teacher['id'],
            'username' => $teacher['username'],
            'role' => 'teacher',
        ];

        return true;
    }

    public function attemptStudent(string $studentCode, string $password): bool
    {
        $student = $this->database->fetchOne(
            'SELECT id, student_code, full_name, password_hash, created_at FROM students WHERE student_code = :student_code LIMIT 1',
            ['student_code' => $studentCode]
        );

        if ($student === null || !password_verify($password, $student['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['auth'] = [
            'id' => (int) $student['id'],
            'student_code' => $student['student_code'],
            'name' => $student['full_name'],
            'created_at' => $student['created_at'],
            'role' => 'student',
        ];

        return true;
    }

    public function logout(): void
    {
        unset($_SESSION['auth']);
        session_regenerate_id(true);
    }
}
