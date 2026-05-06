<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use DateTimeImmutable;
use RuntimeException;

class AttendanceRepository
{
    public function __construct(private Database $database)
    {
    }

    public function metrics(): array
    {
        $studentCount = (int) $this->database->fetchValue('SELECT COUNT(*) FROM students');
        $sessionCount = (int) $this->database->fetchValue('SELECT COUNT(*) FROM attendance_sessions');
        $openSessionCount = (int) $this->database->fetchValue(
            "SELECT COUNT(*) FROM attendance_sessions WHERE status = 'open' AND NOW() BETWEEN starts_at AND ends_at"
        );
        $markedToday = (int) $this->database->fetchValue(
            'SELECT COUNT(*)
            FROM attendance_records
            INNER JOIN attendance_sessions ON attendance_sessions.id = attendance_records.session_id
            WHERE attendance_sessions.attendance_date = CURDATE()'
        );
        $markedTotal = (int) $this->database->fetchValue('SELECT COUNT(*) FROM attendance_records');
        $coverage = ($studentCount > 0 && $sessionCount > 0)
            ? round(($markedTotal / ($studentCount * $sessionCount)) * 100, 1)
            : 0.0;

        return [
            'students' => $studentCount,
            'sessions' => $sessionCount,
            'open_sessions' => $openSessionCount,
            'marked_today' => $markedToday,
            'coverage' => $coverage,
        ];
    }

    public function recentSessions(int $limit = 20): array
    {
        $limit = max(1, min($limit, 100));

        return $this->database->fetchAll(
            "SELECT
                attendance_sessions.id,
                attendance_sessions.title,
                attendance_sessions.session_code,
                attendance_sessions.attendance_date,
                attendance_sessions.starts_at,
                attendance_sessions.ends_at,
                attendance_sessions.status,
                attendance_sessions.created_at,
                COALESCE(attendance_summary.marked_count, 0) AS marked_count,
                CASE
                    WHEN attendance_sessions.status = 'open' AND NOW() BETWEEN attendance_sessions.starts_at AND attendance_sessions.ends_at THEN 1
                    ELSE 0
                END AS is_active
            FROM attendance_sessions
            LEFT JOIN (
                SELECT session_id, COUNT(*) AS marked_count
                FROM attendance_records
                GROUP BY session_id
            ) AS attendance_summary ON attendance_summary.session_id = attendance_sessions.id
            ORDER BY attendance_sessions.starts_at DESC
            LIMIT {$limit}"
        );
    }

    public function activeSessions(): array
    {
        return $this->database->fetchAll(
            "SELECT id, title, session_code, attendance_date, starts_at, ends_at
            FROM attendance_sessions
            WHERE status = 'open' AND NOW() BETWEEN starts_at AND ends_at
            ORDER BY ends_at ASC"
        );
    }

    public function createSession(array $data): int
    {
        $code = $this->generateUniqueCode();

        $this->database->execute(
            'INSERT INTO attendance_sessions (
                title,
                session_code,
                attendance_date,
                starts_at,
                ends_at,
                status,
                created_by,
                created_at
            ) VALUES (
                :title,
                :session_code,
                :attendance_date,
                :starts_at,
                :ends_at,
                :status,
                :created_by,
                NOW()
            )',
            [
                'title' => $data['title'],
                'session_code' => $code,
                'attendance_date' => $data['attendance_date'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'status' => 'open',
                'created_by' => $data['created_by'],
            ]
        );

        return (int) $this->database->pdo()->lastInsertId();
    }

    public function closeSession(int $sessionId): void
    {
        $this->database->execute(
            "UPDATE attendance_sessions
            SET status = 'closed', ends_at = LEAST(ends_at, NOW())
            WHERE id = :id",
            ['id' => $sessionId]
        );
    }

    public function findSessionByCode(string $code): ?array
    {
        return $this->database->fetchOne(
            'SELECT * FROM attendance_sessions WHERE session_code = :session_code LIMIT 1',
            ['session_code' => strtoupper($code)]
        );
    }

    public function markAttendanceByCode(
        string $code,
        int $studentId,
        string $markedVia = 'face',
        ?string $note = null
    ): array {
        $session = $this->findSessionByCode($code);

        if ($session === null) {
            throw new RuntimeException('That attendance code was not found.');
        }

        if ($session['status'] !== 'open') {
            throw new RuntimeException('This attendance session is already closed.');
        }

        $now = new DateTimeImmutable('now');
        $startsAt = new DateTimeImmutable($session['starts_at']);
        $endsAt = new DateTimeImmutable($session['ends_at']);

        if ($now < $startsAt || $now > $endsAt) {
            throw new RuntimeException('This attendance window is not active right now.');
        }

        return $this->insertAttendanceRecord((int) $session['id'], $studentId, $markedVia, $note);
    }

    public function markAttendanceManually(int $sessionId, int $studentId, ?string $note): array
    {
        $session = $this->database->fetchOne(
            'SELECT id FROM attendance_sessions WHERE id = :id LIMIT 1',
            ['id' => $sessionId]
        );

        if ($session === null) {
            throw new RuntimeException('Choose a valid attendance session.');
        }

        return $this->insertAttendanceRecord($sessionId, $studentId, 'manual', $note);
    }

    public function attendanceRecords(array $filters = [], int $limit = 250): array
    {
        $limit = max(1, min($limit, 500));
        $where = [];
        $params = [];

        if (!empty($filters['date'])) {
            $where[] = 'attendance_sessions.attendance_date = :attendance_date';
            $params['attendance_date'] = $filters['date'];
        }

        if (!empty($filters['student'])) {
            $where[] = '(students.student_code LIKE :student OR students.full_name LIKE :student OR COALESCE(students.department, \'\') LIKE :student)';
            $params['student'] = '%' . $filters['student'] . '%';
        }

        if (!empty($filters['session_id'])) {
            $where[] = 'attendance_sessions.id = :session_id';
            $params['session_id'] = (int) $filters['session_id'];
        }

        $sql = 'SELECT
                attendance_records.id,
                students.student_code,
                students.full_name,
                students.department,
                attendance_sessions.title AS session_title,
                attendance_sessions.session_code,
                attendance_sessions.attendance_date,
                attendance_records.marked_at,
                attendance_records.marked_via,
                attendance_records.note
            FROM attendance_records
            INNER JOIN students ON students.id = attendance_records.student_id
            INNER JOIN attendance_sessions ON attendance_sessions.id = attendance_records.session_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= " ORDER BY attendance_records.marked_at DESC LIMIT {$limit}";

        return $this->database->fetchAll($sql, $params);
    }

    public function exportRows(array $filters = []): array
    {
        return $this->attendanceRecords($filters, 5000);
    }

    public function studentSummary(int $studentId, string $createdAt): array
    {
        $sessionTotal = (int) $this->database->fetchValue(
            'SELECT COUNT(*)
            FROM attendance_sessions
            WHERE attendance_date >= DATE(:created_at)',
            ['created_at' => $createdAt]
        );

        $presentTotal = (int) $this->database->fetchValue(
            'SELECT COUNT(*)
            FROM attendance_records
            INNER JOIN attendance_sessions ON attendance_sessions.id = attendance_records.session_id
            WHERE attendance_records.student_id = :student_id
                AND attendance_sessions.attendance_date >= DATE(:created_at)',
            [
                'student_id' => $studentId,
                'created_at' => $createdAt,
            ]
        );

        $todayMarked = (int) $this->database->fetchValue(
            'SELECT COUNT(*)
            FROM attendance_records
            INNER JOIN attendance_sessions ON attendance_sessions.id = attendance_records.session_id
            WHERE attendance_records.student_id = :student_id
                AND attendance_sessions.attendance_date = CURDATE()',
            ['student_id' => $studentId]
        ) > 0;

        $percentage = $sessionTotal > 0 ? round(($presentTotal / $sessionTotal) * 100, 1) : 0.0;
        $records = $this->database->fetchAll(
            'SELECT
                attendance_sessions.title AS session_title,
                attendance_sessions.attendance_date,
                attendance_records.marked_at,
                attendance_records.marked_via
            FROM attendance_records
            INNER JOIN attendance_sessions ON attendance_sessions.id = attendance_records.session_id
            WHERE attendance_records.student_id = :student_id
            ORDER BY attendance_records.marked_at DESC
            LIMIT 20',
            ['student_id' => $studentId]
        );

        $activeSessions = $this->database->fetchAll(
            "SELECT title, attendance_date, starts_at, ends_at
            FROM attendance_sessions
            WHERE status = 'open' AND NOW() BETWEEN starts_at AND ends_at
            ORDER BY ends_at ASC"
        );

        return [
            'percentage' => $percentage,
            'present_total' => $presentTotal,
            'session_total' => $sessionTotal,
            'today_marked' => $todayMarked,
            'records' => $records,
            'active_sessions' => $activeSessions,
        ];
    }

    private function insertAttendanceRecord(int $sessionId, int $studentId, string $markedVia, ?string $note): array
    {
        $existing = $this->database->fetchValue(
            'SELECT COUNT(*) FROM attendance_records WHERE session_id = :session_id AND student_id = :student_id',
            [
                'session_id' => $sessionId,
                'student_id' => $studentId,
            ]
        );

        if ((int) $existing > 0) {
            throw new RuntimeException('Attendance has already been marked for this session.');
        }

        $studentExists = $this->database->fetchValue(
            'SELECT COUNT(*) FROM students WHERE id = :id',
            ['id' => $studentId]
        );

        if ((int) $studentExists === 0) {
            throw new RuntimeException('Choose a valid student.');
        }

        $this->database->execute(
            'INSERT INTO attendance_records (session_id, student_id, marked_via, note, marked_at)
            VALUES (:session_id, :student_id, :marked_via, :note, NOW())',
            [
                'session_id' => $sessionId,
                'student_id' => $studentId,
                'marked_via' => $markedVia,
                'note' => $note,
            ]
        );

        return $this->database->fetchOne(
            'SELECT
                students.full_name,
                attendance_sessions.title AS session_title,
                attendance_records.marked_at
            FROM attendance_records
            INNER JOIN students ON students.id = attendance_records.student_id
            INNER JOIN attendance_sessions ON attendance_sessions.id = attendance_records.session_id
            WHERE attendance_records.session_id = :session_id
                AND attendance_records.student_id = :student_id
            LIMIT 1',
            [
                'session_id' => $sessionId,
                'student_id' => $studentId,
            ]
        ) ?? [];
    }

    private function generateUniqueCode(): string
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = '';

            for ($index = 0; $index < 6; $index++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }

            $exists = (int) $this->database->fetchValue(
                'SELECT COUNT(*) FROM attendance_sessions WHERE session_code = :session_code',
                ['session_code' => $code]
            );

            if ($exists === 0) {
                return $code;
            }
        }

        throw new RuntimeException('Unable to generate a unique attendance code.');
    }
}
