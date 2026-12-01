<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use mysqli_sql_exception;

final class User
{
    public static function createPatient(string $name, string $login, string $passwordHash): bool
    {
        try {
            Database::connect()->execute_query(
                "INSERT INTO users (name, login, password_hash, role) VALUES (?, ?, ?, 'patient')",
                [$name, $login, $passwordHash],
            );
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() === 1062) {
                return false;
            }
            throw $error;
        }

        return true;
    }

    public static function findByLogin(string $login): ?array
    {
        return Database::connect()->execute_query(
            'SELECT id, password_hash, role FROM users WHERE login = ?',
            [$login],
        )->fetch_assoc();
    }

    public static function findById(int $id): ?array
    {
        return Database::connect()->execute_query(
            'SELECT id, name, role FROM users WHERE id = ?',
            [$id],
        )->fetch_assoc();
    }
}
