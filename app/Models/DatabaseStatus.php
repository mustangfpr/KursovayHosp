<?php

declare(strict_types=1);

namespace App\Models;

use mysqli;

final class DatabaseStatus
{
    public function __construct(private mysqli $connection)
    {
    }

    public function check(): bool
    {
        $result = $this->connection->query('SELECT 1');
        $row = $result->fetch_row();
        $result->free();

        return (int) ($row[0] ?? 0) === 1;
    }
}
