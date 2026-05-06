<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

class AuthController extends BaseController
{
    public function teacherLogin(Request $request): void
    {
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            flash('error', 'Security validation failed. Please try again.');
            Response::redirect(base_url('teacher-login'));
        }

        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');

        if ($username === '' || $password === '') {
            flash('error', 'Enter both username and password.');
            Response::redirect(base_url('teacher-login'));
        }

        if (!$this->auth->attemptTeacher($username, $password)) {
            flash('error', 'Those teacher credentials did not match.');
            Response::redirect(base_url('teacher-login'));
        }

        flash('success', 'Welcome back.');
        Response::redirect(base_url('dashboard'));
    }

    public function studentLogin(Request $request): void
    {
        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            flash('error', 'Security validation failed. Please try again.');
            Response::redirect(base_url('student-login'));
        }

        $studentCode = strtoupper(trim((string) $request->input('student_code', '')));
        $password = (string) $request->input('password', '');

        if ($studentCode === '' || $password === '') {
            flash('error', 'Enter both student ID and password.');
            Response::redirect(base_url('student-login'));
        }

        if (!$this->auth->attemptStudent($studentCode, $password)) {
            flash('error', 'Those student credentials did not match.');
            Response::redirect(base_url('student-login'));
        }

        flash('success', 'Signed in successfully.');
        Response::redirect(base_url('student-dashboard'));
    }

    public function logout(Request $request): void
    {
        $this->auth->logout();
        flash('success', 'You have been signed out.');
        Response::redirect(base_url());
    }
}
