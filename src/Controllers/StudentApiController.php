<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\AttendanceRepository;
use App\Repositories\StudentRepository;
use App\Services\FaceWorkflowService;

class StudentApiController extends BaseController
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

    public function summary(Request $request): void
    {
        $this->ensureStudentApi();

        $user = $this->auth->user();
        $student = $this->students->findById((int) ($user['id'] ?? 0));

        if ($student === null) {
            Response::json([
                'success' => false,
                'message' => 'Student account not found.',
            ], 404);
        }

        $summary = $this->attendance->studentSummary(
            (int) ($user['id'] ?? 0),
            (string) ($user['created_at'] ?? date('Y-m-d H:i:s'))
        );

        Response::json([
            'success' => true,
            'summary' => $summary,
            'student_face' => $this->faceWorkflow->studentFaceProfile($student),
            'face_system' => $this->faceWorkflow->systemStatus(),
        ]);
    }
}
