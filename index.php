<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\FaceApiController;
use App\Controllers\PageController;
use App\Controllers\StudentApiController;
use App\Controllers\TeacherApiController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\View;
use App\Repositories\AttendanceRepository;
use App\Repositories\FaceRepository;
use App\Repositories\StudentRepository;
use App\Services\AuthService;
use App\Services\CsrfService;
use App\Services\FaceAssetService;
use App\Services\FaceRecognitionService;
use App\Services\FaceWorkflowService;

$view = new View(ROOT_PATH . '/views');
$database = new Database(app_config('db'));
$auth = new AuthService($database);
$csrf = new CsrfService();
$students = new StudentRepository($database);
$attendance = new AttendanceRepository($database);
$faces = new FaceRepository($database);
$faceRecognition = new FaceRecognitionService(app_config('face'));
$faceAssets = new FaceAssetService();
$faceWorkflow = new FaceWorkflowService($students, $attendance, $faces, $faceRecognition, $faceAssets);

$pageController = new PageController($view, $auth, $csrf);
$authController = new AuthController($view, $auth, $csrf);
$teacherApiController = new TeacherApiController($view, $auth, $csrf, $students, $attendance, $faceWorkflow);
$studentApiController = new StudentApiController($view, $auth, $csrf, $students, $attendance, $faceWorkflow);
$faceApiController = new FaceApiController($view, $auth, $csrf, $students, $faceWorkflow);

$router = new Router();
require ROOT_PATH . '/routes.php';

$request = Request::capture();

try {
    $router->dispatch($request);
} catch (Throwable $throwable) {
    $message = 'Something went wrong while loading the application.';

    if ($throwable instanceof PDOException || stripos($throwable->getMessage(), 'SQLSTATE') !== false) {
        $message = 'Database connection failed. Import database/schema.sql in phpMyAdmin and verify the database settings in config/app.php.';
    }

    if (strpos($request->path(), '/api/') === 0) {
        Response::json([
            'success' => false,
            'message' => $message,
        ], 500);
    }

    Response::html($view->render('error', [
        'appName' => app_config('app_name'),
        'baseUrl' => base_url(),
        'csrfToken' => $csrf->token(),
        'user' => $auth->user(),
        'flashes' => pull_flashes(),
        'message' => $message,
    ]), 500);
}
