<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\PatientAppointmentsController;
use App\Controllers\PatientScheduleController;
use App\Controllers\ScheduleController;

require dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: text/html; charset=utf-8');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$methods = match ($path) {
    '/', '/index.php', '/patient', '/reception' => ['GET', 'HEAD'],
    '/login', '/register', '/patient/appointments', '/patient/schedule', '/reception/schedule' => ['GET', 'HEAD', 'POST'],
    '/logout' => ['POST'],
    default => [],
};

if ($methods === []) {
    http_response_code(404);
    echo 'Страница не найдена';
    exit;
}
if (!in_array($method, $methods, true)) {
    http_response_code(405);
    header('Allow: ' . implode(', ', $methods));
    exit;
}
if ($path === '/' || $path === '/index.php') {
    (new HomeController())->index();
    exit;
}

$auth = new AuthController();
match ($path) {
    '/login' => $method === 'POST' ? $auth->login() : $auth->showLogin(),
    '/register' => $method === 'POST' ? $auth->register() : $auth->showRegister(),
    '/patient' => $auth->cabinet('patient', 'Кабинет пациента'),
    '/patient/appointments' => (new PatientAppointmentsController($auth))->handle($method === 'POST'),
    '/patient/schedule' => (new PatientScheduleController($auth))->handle($method === 'POST'),
    '/reception' => $auth->cabinet('receptionist', 'Кабинет регистратуры'),
    '/reception/schedule' => (new ScheduleController($auth))->handle($method === 'POST'),
    '/logout' => $auth->logout(),
};
