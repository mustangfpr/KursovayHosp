<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Schedule;
use DateTimeImmutable;
use DateTimeZone;

final class PatientScheduleController
{
    public function __construct(private AuthController $auth)
    {
    }

    public function index(): void
    {
        if ($this->auth->requireRole('patient') === null) {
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

        $zone = new DateTimeZone('Europe/Moscow');
        $now = new DateTimeImmutable('now', $zone);
        $slots = $doctor !== null
            ? $schedule->upcomingForDoctor($specialtyId, $doctorId, $now->format('Y-m-d H:i:s'))
            : [];
        require dirname(__DIR__) . '/Views/patient-schedule.php';
    }
}
