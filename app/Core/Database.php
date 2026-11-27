<?php

declare(strict_types=1);

namespace App\Core;

use mysqli;
use RuntimeException;

final class Database
{
    public static function connect(): mysqli
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';
        foreach ($config as $key => $value) {
            if ($value === false || $value === '') {
                throw new RuntimeException("Не задан параметр БД: {$key}");
            }
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $connection = mysqli_init();
        $connection->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
        $connection->real_connect(
            $config['host'],
            $config['user'],
            $config['password'],
            $config['database'],
            (int) $config['port'],
        );
        $connection->set_charset('utf8mb4');

        return $connection;
    }
}
