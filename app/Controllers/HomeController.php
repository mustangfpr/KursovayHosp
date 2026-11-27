<?php

declare(strict_types=1);

namespace App\Controllers;

final class HomeController
{
    public function index(): void
    {
        $title = 'Поликлиника';
        require dirname(__DIR__) . '/Views/home.php';
    }
}
