<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use RuntimeException;

final class AuthController
{
    public function __construct()
    {
        session_name('polyclinic');
        if (!session_start([
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'cookie_path' => '/',
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'cache_limiter' => 'nocache',
        ])) {
            throw new RuntimeException('Не удалось запустить сессию');
        }
    }

    public function showLogin(string $error = '', string $login = ''): void
    {
        $csrfToken = $this->csrfToken();
        $registered = $_SESSION['registration_complete'] ?? false;
        unset($_SESSION['registration_complete']);
        require dirname(__DIR__) . '/Views/login.php';
    }

    public function login(): void
    {
        if (!$this->validCsrfToken()) {
            $this->forbidden('Не удалось подтвердить запрос. Откройте форму входа снова.');
            return;
        }

        $login = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
        $password = $_POST['password'] ?? null;
        if ($login !== '' && strlen($login) <= 400 && is_string($password)
            && $password !== '' && strlen($password) <= 72 && !str_contains($password, "\0")) {
            $user = User::findByLogin($login);
            if ($user !== null && password_verify($password, $user['password_hash'])) {
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('Не удалось обновить идентификатор сессии');
                }
                $_SESSION = ['user_id' => (int) $user['id']];
                $this->redirect($user['role'] === 'patient' ? '/patient' : '/reception');
                return;
            }
        }

        http_response_code(401);
        $this->showLogin('Неверный логин или пароль', $login);
    }

    public function showRegister(string $error = '', string $name = '', string $login = ''): void
    {
        $csrfToken = $this->csrfToken();
        require dirname(__DIR__) . '/Views/register.php';
    }

    public function register(): void
    {
        if (!$this->validCsrfToken()) {
            $this->forbidden('Не удалось подтвердить запрос. Откройте форму регистрации снова.');
            return;
        }

        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $login = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
        $password = $_POST['password'] ?? null;
        $confirmation = $_POST['password_confirmation'] ?? null;

        $error = match (true) {
            $name === '', $login === '', !is_string($password), $password === '',
            !is_string($confirmation), $confirmation === '' => 'Заполните все поля.',
            !preg_match('/\A[^\x00\r\n]{1,150}\z/u', $name) => 'Введите имя длиной до 150 символов.',
            !preg_match('/\A[^\x00\r\n]{1,100}\z/u', $login) => 'Введите логин длиной до 100 символов.',
            $password !== $confirmation => 'Пароли не совпадают.',
            strlen($password) > 72, str_contains($password, "\0") => 'Введите пароль длиной не более 72 байт без нулевых символов.',
            default => '',
        };
        if ($error !== '') {
            http_response_code(422);
            $this->showRegister($error, $name, $login);
            return;
        }

        if (!User::createPatient($name, $login, password_hash($password, PASSWORD_DEFAULT))) {
            http_response_code(409);
            $this->showRegister('Этот логин уже занят. Выберите другой.', $name, $login);
            return;
        }

        $_SESSION['registration_complete'] = true;
        $this->redirect('/login');
    }

    public function cabinet(string $role, string $title): void
    {
        $user = $this->requireRole($role);
        if ($user === null) {
            return;
        }

        $name = $user['name'];
        $csrfToken = $this->csrfToken();
        require dirname(__DIR__) . '/Views/cabinet.php';
    }

    public function requireRole(string $role): ?array
    {
        $id = $_SESSION['user_id'] ?? null;
        $user = is_int($id) ? User::findById($id) : null;
        if ($user === null) {
            $this->redirect('/login');
            return null;
        }
        if ($user['role'] !== $role) {
            $this->forbidden('У вас нет доступа к этой странице.');
            return null;
        }

        return $user;
    }

    public function logout(): void
    {
        if (!$this->validCsrfToken()) {
            $this->forbidden('Не удалось подтвердить запрос на выход.');
            return;
        }

        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        if (!session_destroy()) {
            throw new RuntimeException('Не удалось завершить сессию');
        }

        $this->redirect('/');
    }

    public function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public function validCsrfToken(): bool
    {
        $expected = $_SESSION['csrf_token'] ?? null;
        $actual = $_POST['csrf_token'] ?? null;

        return is_string($expected) && is_string($actual) && hash_equals($expected, $actual);
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
    }

    private function forbidden(string $message): void
    {
        http_response_code(403);
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }
}
