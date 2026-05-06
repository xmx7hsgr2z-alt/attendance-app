<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\AuthService;
use App\Services\CsrfService;

abstract class BaseController
{
    public function __construct(
        protected View $view,
        protected AuthService $auth,
        protected CsrfService $csrf
    ) {
    }

    protected function render(string $template, array $data = [], int $status = 200): void
    {
        $defaultData = [
            'appName' => app_config('app_name'),
            'baseUrl' => base_url(),
            'csrfToken' => $this->csrf->token(),
            'user' => $this->auth->user(),
            'flashes' => pull_flashes(),
        ];

        Response::html($this->view->render($template, array_merge($defaultData, $data)), $status);
    }

    protected function ensureTeacherPage(): void
    {
        if ($this->auth->isTeacher()) {
            return;
        }

        flash('error', 'Please sign in as a teacher to continue.');
        Response::redirect(base_url('teacher-login'));
    }

    protected function ensureStudentPage(): void
    {
        if ($this->auth->isStudent()) {
            return;
        }

        flash('error', 'Please sign in as a student to continue.');
        Response::redirect(base_url('student-login'));
    }

    protected function ensureTeacherApi(): void
    {
        if ($this->auth->isTeacher()) {
            return;
        }

        Response::json([
            'success' => false,
            'message' => 'Teacher login required.',
        ], 401);
    }

    protected function ensureStudentApi(): void
    {
        if ($this->auth->isStudent()) {
            return;
        }

        Response::json([
            'success' => false,
            'message' => 'Student login required.',
        ], 401);
    }

    protected function validateApiCsrf(Request $request): void
    {
        $token = (string) ($request->header('X-CSRF-Token') ?? $request->input('_token', ''));

        if ($this->csrf->validate($token)) {
            return;
        }

        Response::json([
            'success' => false,
            'message' => 'Your session token is invalid. Refresh the page and try again.',
        ], 419);
    }
}
