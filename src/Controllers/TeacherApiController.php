<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\AttendanceRepository;
use App\Repositories\StudentRepository;
use App\Services\FaceRecognitionException;
use App\Services\FaceWorkflowService;
use PDOException;
use RuntimeException;

class TeacherApiController extends BaseController
{
    public function __construct(
        \App\Core\View $view,
        \App\Services\AuthService $auth,
        \App\Services\CsrfService $csrf,
        private StudentRepository $students,
        private AttendanceRepository $attendance,
        private FaceWorkflowService $faceWorkflow
    ) {
        parent::__construct($view, $auth, $csrf);
    }

    public function dashboard(Request $request): void
    {
        $this->ensureTeacherApi();

        Response::json([
            'success' => true,
            'metrics' => $this->attendance->metrics(),
            'students' => $this->students->allWithStats(),
            'sessions' => $this->attendance->recentSessions(),
            'records' => $this->attendance->attendanceRecords([], 60),
            'face_system' => $this->faceWorkflow->systemStatus(),
        ]);
    }

    public function storeStudent(Request $request): void
    {
        $this->ensureTeacherApi();
        $this->validateApiCsrf($request);

        $studentCode = strtoupper(trim((string) $request->input('student_code', '')));
        $fullName = trim((string) $request->input('full_name', ''));
        $email = trim((string) $request->input('email', ''));
        $department = trim((string) $request->input('department', ''));
        $password = (string) $request->input('password', '');

        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $studentCode)) {
            Response::json([
                'success' => false,
                'message' => 'Student ID must be 3 to 30 characters using letters, numbers, dash, or underscore.',
            ], 422);
        }

        if ($fullName === '' || mb_strlen($fullName) > 150) {
            Response::json([
                'success' => false,
                'message' => 'Enter a student name up to 150 characters.',
            ], 422);
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::json([
                'success' => false,
                'message' => 'Enter a valid email address or leave it blank.',
            ], 422);
        }

        if (mb_strlen($department) > 120) {
            Response::json([
                'success' => false,
                'message' => 'Department must be 120 characters or fewer.',
            ], 422);
        }

        if (strlen($password) < 6) {
            Response::json([
                'success' => false,
                'message' => 'Student password must be at least 6 characters.',
            ], 422);
        }

        try {
            $this->students->create([
                'student_code' => $studentCode,
                'face_user_id' => 'student:' . $studentCode,
                'full_name' => $fullName,
                'email' => $email !== '' ? $email : null,
                'department' => $department !== '' ? $department : null,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                Response::json([
                    'success' => false,
                    'message' => 'That student ID already exists.',
                ], 409);
            }

            throw $exception;
        }

        Response::json([
            'success' => true,
            'message' => 'Student created successfully.',
        ], 201);
    }

    public function deleteStudent(Request $request, string $studentCode): void
    {
        $this->ensureTeacherApi();
        $this->validateApiCsrf($request);

        $student = $this->students->findByStudentCode(strtoupper($studentCode));
        if ($student === null) {
            Response::json([
                'success' => false,
                'message' => 'Student not found.',
            ], 404);
        }

        if (
            (int) ($student['face_samples_count'] ?? 0) > 0
            || in_array((string) ($student['face_status'] ?? 'not_started'), ['in_progress', 'ready', 'failed'], true)
        ) {
            try {
                $this->faceWorkflow->resetEnrollment($student);
            } catch (RuntimeException|FaceRecognitionException $exception) {
                Response::json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ], 422);
            }
        }

        $this->students->deleteByStudentCode((string) $student['student_code']);

        Response::json([
            'success' => true,
            'message' => 'Student and linked face profile removed successfully.',
        ]);
    }

    public function storeSession(Request $request): void
    {
        $this->ensureTeacherApi();
        $this->validateApiCsrf($request);

        $title = trim((string) $request->input('title', ''));
        $attendanceDate = trim((string) $request->input('attendance_date', ''));
        $startTime = trim((string) $request->input('start_time', ''));
        $durationMinutes = (int) $request->input('duration_minutes', 90);

        if ($title === '' || mb_strlen($title) > 150) {
            Response::json([
                'success' => false,
                'message' => 'Enter a session title up to 150 characters.',
            ], 422);
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
            Response::json([
                'success' => false,
                'message' => 'Choose a valid attendance date.',
            ], 422);
        }

        if (!preg_match('/^\d{2}:\d{2}$/', $startTime)) {
            Response::json([
                'success' => false,
                'message' => 'Choose a valid start time.',
            ], 422);
        }

        if ($durationMinutes < 15 || $durationMinutes > 720) {
            Response::json([
                'success' => false,
                'message' => 'Duration must be between 15 and 720 minutes.',
            ], 422);
        }

        $startsAt = new \DateTimeImmutable($attendanceDate . ' ' . $startTime . ':00');
        $endsAt = $startsAt->modify('+' . $durationMinutes . ' minutes');

        $sessionId = $this->attendance->createSession([
            'title' => $title,
            'attendance_date' => $attendanceDate,
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt->format('Y-m-d H:i:s'),
            'created_by' => (int) ($this->auth->user()['id'] ?? 0),
        ]);

        Response::json([
            'success' => true,
            'message' => 'Attendance session created.',
            'session_id' => $sessionId,
        ], 201);
    }

    public function closeSession(Request $request, string $sessionId): void
    {
        $this->ensureTeacherApi();
        $this->validateApiCsrf($request);

        $this->attendance->closeSession((int) $sessionId);

        Response::json([
            'success' => true,
            'message' => 'Attendance session closed.',
        ]);
    }

    public function markManualAttendance(Request $request): void
    {
        $this->ensureTeacherApi();
        $this->validateApiCsrf($request);

        $sessionId = (int) $request->input('session_id', 0);
        $studentId = (int) $request->input('student_id', 0);
        $note = trim((string) $request->input('note', ''));

        if ($sessionId <= 0 || $studentId <= 0) {
            Response::json([
                'success' => false,
                'message' => 'Choose both a session and a student.',
            ], 422);
        }

        if (mb_strlen($note) > 255) {
            Response::json([
                'success' => false,
                'message' => 'Manual note must be 255 characters or fewer.',
            ], 422);
        }

        try {
            $record = $this->attendance->markAttendanceManually($sessionId, $studentId, $note !== '' ? $note : null);
        } catch (RuntimeException $exception) {
            Response::json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        Response::json([
            'success' => true,
            'message' => 'Attendance marked manually.',
            'record' => $record,
        ]);
    }

    public function attendanceRecords(Request $request): void
    {
        $this->ensureTeacherApi();

        $records = $this->attendance->attendanceRecords([
            'date' => trim((string) $request->query('date', '')),
            'student' => trim((string) $request->query('student', '')),
            'session_id' => trim((string) $request->query('session_id', '')),
        ]);

        Response::json([
            'success' => true,
            'records' => $records,
        ]);
    }

    public function export(Request $request): void
    {
        $this->ensureTeacherApi();

        $rows = $this->attendance->exportRows([
            'date' => trim((string) $request->query('date', '')),
            'student' => trim((string) $request->query('student', '')),
            'session_id' => trim((string) $request->query('session_id', '')),
        ]);

        $csvRows = [];

        foreach ($rows as $row) {
            $csvRows[] = [
                $row['student_code'],
                $row['full_name'],
                $row['department'],
                $row['session_title'],
                $row['session_code'],
                $row['attendance_date'],
                $row['marked_at'],
                strtoupper((string) $row['marked_via']),
                $row['note'],
            ];
        }

        Response::csv(
            'attendance-export-' . date('Ymd-His') . '.csv',
            ['Student ID', 'Student Name', 'Department', 'Session', 'Code', 'Date', 'Marked At', 'Via', 'Note'],
            $csvRows
        );
    }
}
