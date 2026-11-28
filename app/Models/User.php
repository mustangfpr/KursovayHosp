<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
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
            'SELECT name, role FROM users WHERE id = ?',
            [$id],
        )->fetch_assoc();
    }
}
