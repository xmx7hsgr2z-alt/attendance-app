<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\StudentRepository;
use App\Services\FaceRecognitionException;
use App\Services\FaceWorkflowService;
use RuntimeException;

class FaceApiController extends BaseController
{
    public function __construct(
        \App\Core\View $view,
        \App\Services\AuthService $auth,
        \App\Services\CsrfService $csrf,
        private StudentRepository $students,
        private FaceWorkflowService $workflow
    ) {
        parent::__construct($view, $auth, $csrf);
    }

    public function startEnrollment(Request $request, string $studentCode): void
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

        try {
            $payload = $this->workflow->startEnrollment($this->auth->user() ?? [], $student);
        } catch (RuntimeException|FaceRecognitionException $exception) {
            Response::json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        Response::json(array_merge([
            'success' => true,
            'message' => 'Face enrollment session started.',
        ], $payload));
    }

    public function completeEnrollment(Request $request, string $sessionUuid): void
    {
        $this->ensureTeacherApi();
        $this->validateApiCsrf($request);

        try {
            $payload = $this->workflow->completeEnrollment($sessionUuid, (array) $request->input());
        } catch (RuntimeException|FaceRecognitionException $exception) {
            Response::json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        Response::json(array_merge([
            'success' => true,
            'message' => 'Enrollment sample added successfully.',
        ], $payload));
    }

    public function resetEnrollment(Request $request, string $studentCode): void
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

        try {
            $this->workflow->resetEnrollment($student);
        } catch (RuntimeException|FaceRecognitionException $exception) {
            Response::json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        Response::json([
            'success' => true,
            'message' => 'Face enrollment data reset successfully.',
        ]);
    }

    public function startAttendance(Request $request): void
    {
        $this->ensureStudentApi();
        $this->validateApiCsrf($request);

        $student = $this->students->findById((int) ($this->auth->user()['id'] ?? 0));
        $attendanceCode = strtoupper(trim((string) $request->input('code', '')));

        if ($student === null) {
            Response::json([
                'success' => false,
                'message' => 'Student account not found.',
            ], 404);
        }

        if (!preg_match('/^[A-Z0-9]{6}$/', $attendanceCode)) {
            Response::json([
                'success' => false,
                'message' => 'Enter the 6-character attendance code exactly as shared.',
            ], 422);
        }

        try {
            $payload = $this->workflow->startAttendance($student, $attendanceCode);
        } catch (RuntimeException|FaceRecognitionException $exception) {
            Response::json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        Response::json(array_merge([
            'success' => true,
            'message' => 'Face attendance session started.',
        ], $payload));
    }

    public function completeAttendance(Request $request, string $sessionUuid): void
    {
        $this->ensureStudentApi();
        $this->validateApiCsrf($request);

        $student = $this->students->findById((int) ($this->auth->user()['id'] ?? 0));
        $attendanceCode = strtoupper(trim((string) $request->input('code', '')));

        if ($student === null) {
            Response::json([
                'success' => false,
                'message' => 'Student account not found.',
            ], 404);
        }

        try {
            $payload = $this->workflow->completeAttendance($sessionUuid, $student, $attendanceCode, (array) $request->input());
        } catch (RuntimeException|FaceRecognitionException $exception) {
            Response::json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        Response::json(array_merge([
            'success' => true,
            'message' => 'Attendance marked successfully.',
        ], $payload));
    }
}
