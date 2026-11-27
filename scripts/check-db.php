<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\DatabaseStatus;

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $connection = Database::connect();
    if (!(new DatabaseStatus($connection))->check()) {
        throw new RuntimeException('Неожиданный результат SELECT 1');
    }
    $connection->close();
    echo "MySQL: SELECT 1 = 1 (mysqli)\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Ошибка подключения к БД: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
