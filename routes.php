<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\FaceApiController;
use App\Controllers\PageController;
use App\Controllers\StudentApiController;
use App\Controllers\TeacherApiController;

$router->get('/', [$pageController, 'home']);
$router->get('/teacher-login', [$pageController, 'teacherLogin']);
$router->post('/teacher-login', [$authController, 'teacherLogin']);
$router->get('/student-login', [$pageController, 'studentLogin']);
$router->post('/student-login', [$authController, 'studentLogin']);
$router->get('/dashboard', [$pageController, 'dashboard']);
$router->get('/student-dashboard', [$pageController, 'studentDashboard']);
$router->get('/logout', [$authController, 'logout']);

$router->get('/api/dashboard', [$teacherApiController, 'dashboard']);
$router->post('/api/students', [$teacherApiController, 'storeStudent']);
$router->delete('/api/students/{studentCode}', [$teacherApiController, 'deleteStudent']);
$router->post('/api/students/{studentCode}/face-enrollment/start', [$faceApiController, 'startEnrollment']);
$router->post('/api/students/{studentCode}/face-enrollment/reset', [$faceApiController, 'resetEnrollment']);
$router->post('/api/face/enrollment/{sessionUuid}/complete', [$faceApiController, 'completeEnrollment']);
$router->post('/api/sessions', [$teacherApiController, 'storeSession']);
$router->post('/api/sessions/{sessionId}/close', [$teacherApiController, 'closeSession']);
$router->post('/api/attendance/manual', [$teacherApiController, 'markManualAttendance']);
$router->get('/api/attendance', [$teacherApiController, 'attendanceRecords']);
$router->get('/api/export', [$teacherApiController, 'export']);

$router->get('/api/student/summary', [$studentApiController, 'summary']);
$router->post('/api/student/face-attendance/start', [$faceApiController, 'startAttendance']);
$router->post('/api/student/face-attendance/{sessionUuid}/complete', [$faceApiController, 'completeAttendance']);
