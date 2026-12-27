<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Schedule;
use DateTimeImmutable;
use DateTimeZone;

final class ScheduleController
{
    public function __construct(private AuthController $auth)
    {
    }

    public function handle(bool $submit): void
    {
        if ($this->auth->requireRole('receptionist') === null) {
            return;
        }
        if ($submit && !$this->auth->validCsrfToken()) {
            http_response_code(403);
            echo 'Не удалось подтвердить запрос. Откройте расписание снова.';
            return;
        }

        $zone = new DateTimeZone('Europe/Moscow');
        $schedule = Schedule::connect();
        $doctorId = '';
        $date = '';
        $time = '';
        $error = '';

        if ($submit) {
            $doctorId = is_string($_POST['doctor_id'] ?? null) ? $_POST['doctor_id'] : '';
            $date = is_string($_POST['date'] ?? null) ? $_POST['date'] : '';
            $time = is_string($_POST['time'] ?? null) ? $_POST['time'] : '';
            $doctor = filter_var($doctorId, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 4294967295],
            ]);
            $startsAt = $this->parseStart($date, $time, $zone);

            $status = 422;
            if ($doctor === false) {
                $error = 'Выберите врача из списка.';
            } elseif ($startsAt === null) {
                $error = 'Укажите корректные дату и время приёма.';
            } elseif ($startsAt <= new DateTimeImmutable('now', $zone)) {
                $error = 'Время приёма должно быть в будущем.';
            } else {
                $result = $schedule->addSlot($doctor, $startsAt->format('Y-m-d H:i:s'));
                if ($result === 'added') {
                    $_SESSION['slot_added'] = true;
                    header('Location: /reception/schedule', true, 303);
                    return;
                }
                if ($result === 'past') {
                    $error = 'Время приёма должно быть в будущем.';
                } elseif ($result === 'missing') {
                    $error = 'Врач не найден. Выберите врача из списка.';
                } else {
                    $status = 409;
                    $error = 'У этого врача уже есть приём на указанное время.';
                }
            }
            http_response_code($status);
        }

        $added = $_SESSION['slot_added'] ?? false;
        unset($_SESSION['slot_added']);
        $csrfToken = $this->auth->csrfToken();
        $doctors = $schedule->doctors();
        $now = new DateTimeImmutable('now', $zone);
        $slots = $schedule->upcoming($now->format('Y-m-d H:i:s'));
        require dirname(__DIR__) . '/Views/schedule.php';
    }

    private function parseStart(string $date, string $time, DateTimeZone $zone): ?DateTimeImmutable
    {
        $input = "$date $time";
        if (!preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}\z/', $input)) {
            return null;
        }

        $startsAt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $input, $zone);
        return $startsAt !== false && $startsAt->format('Y-m-d H:i') === $input ? $startsAt : null;
    }
}
