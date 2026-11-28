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

    public function cabinet(string $role, string $title): void
    {
        $id = $_SESSION['user_id'] ?? null;
        $user = is_int($id) ? User::findById($id) : null;
        if ($user === null) {
            $this->redirect('/login');
            return;
        }
        if ($user['role'] !== $role) {
            $this->forbidden('У вас нет доступа к этому кабинету.');
            return;
        }

        $name = $user['name'];
        $csrfToken = $this->csrfToken();
        require dirname(__DIR__) . '/Views/cabinet.php';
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

    private function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    private function validCsrfToken(): bool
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
