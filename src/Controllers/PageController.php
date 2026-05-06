<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

class PageController extends BaseController
{
    public function home(Request $request): void
    {
        if ($this->auth->isTeacher()) {
            Response::redirect(base_url('dashboard'));
        }

        if ($this->auth->isStudent()) {
            Response::redirect(base_url('student-dashboard'));
        }

        $this->render('home');
    }

    public function teacherLogin(Request $request): void
    {
        if ($this->auth->isTeacher()) {
            Response::redirect(base_url('dashboard'));
        }

        $this->render('auth/teacher-login');
    }

    public function studentLogin(Request $request): void
    {
        if ($this->auth->isStudent()) {
            Response::redirect(base_url('student-dashboard'));
        }

        $this->render('auth/student-login');
    }

    public function dashboard(Request $request): void
    {
        $this->ensureTeacherPage();
        $this->render('teacher/dashboard');
    }

    public function studentDashboard(Request $request): void
    {
        $this->ensureStudentPage();
        $this->render('student/dashboard');
    }
}
