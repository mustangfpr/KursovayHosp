<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Appointment;
use App\Models\Schedule;
use DateTimeImmutable;
use DateTimeZone;

final class PatientScheduleController
{
    public function __construct(private AuthController $auth)
    {
    }

    public function handle(bool $submit): void
    {
        $patient = $this->auth->requireRole('patient');
        if ($patient === null) {
            return;
        }

        $zone = new DateTimeZone('Europe/Moscow');
        if ($submit) {
            $this->book((int) $patient['id'], $zone);
            return;
        }

        $filters = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
        $specialtyId = filter_input(INPUT_GET, 'specialty_id', FILTER_VALIDATE_INT, $filters);
        $doctorId = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT, $filters);

        $schedule = Schedule::connect();
        $specialties = $schedule->specialties();
        $specialtiesById = array_column($specialties, 'name', 'id');
        $specialty = is_int($specialtyId) ? ($specialtiesById[$specialtyId] ?? null) : null;
        $doctors = $specialty !== null ? $schedule->doctorsForSpecialty($specialtyId) : [];
        $doctorsById = array_column($doctors, 'full_name', 'id');
        $doctor = is_int($doctorId) ? ($doctorsById[$doctorId] ?? null) : null;

        $error = match (true) {
            $specialtyId !== null && $specialty === null => 'Выберите специальность из списка.',
            $doctorId !== null && $doctor === null => 'Выберите врача заново из списка выбранной специальности.',
            default => '',
        };

        $now = new DateTimeImmutable('now', $zone);
        $slots = $doctor !== null
            ? $schedule->upcomingForDoctor($specialtyId, $doctorId, $now->format('Y-m-d H:i:s'))
            : [];
        $notice = $_SESSION['appointment_notice'] ?? null;
        unset($_SESSION['appointment_notice']);
        $csrfToken = $this->auth->csrfToken();
        require dirname(__DIR__) . '/Views/patient-schedule.php';
    }

    private function book(int $patientId, DateTimeZone $zone): void
    {
        if (!$this->auth->validCsrfToken()) {
            http_response_code(403);
            echo 'Не удалось подтвердить запрос. Откройте расписание снова.';
            return;
        }

        $slotId = filter_input(INPUT_POST, 'appointment_slot_id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4294967295],
        ]);
        $outcome = is_int($slotId)
            ? Appointment::book($slotId, $patientId)
            : ['status' => 'missing', 'slot' => null];
        $slot = $outcome['slot'];
        $location = '/patient/schedule';

        if ($slot !== null) {
            $location .= '?' . http_build_query([
                'specialty_id' => $slot['specialty_id'],
                'doctor_id' => $slot['doctor_id'],
            ]);
        }

        $message = match ($outcome['status']) {
            'booked' => sprintf(
                'Вы записаны на приём. Врач — %s. %s по Москве.',
                $slot['full_name'],
                (new DateTimeImmutable($slot['starts_at'], $zone))->format('d.m.Y в H:i'),
            ),
            'occupied' => 'Это время уже занято. Выберите другое.',
            'past' => 'Это время уже прошло. Выберите другое.',
            'missing' => 'Время приёма не найдено. Выберите другое.',
        };
        $_SESSION['appointment_notice'] = ['success' => $outcome['status'] === 'booked', 'message' => $message];
        header('Location: ' . $location, true, 303);
    }
}
