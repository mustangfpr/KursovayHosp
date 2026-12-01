<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Appointment;
use DateTimeZone;

final class PatientAppointmentsController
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

        $patientId = (int) $patient['id'];
        if ($submit) {
            $this->cancel($patientId);
            return;
        }

        $cancelled = $_SESSION['appointment_cancelled'] ?? null;
        unset($_SESSION['appointment_cancelled']);
        $appointments = Appointment::upcomingForPatient($patientId);
        $csrfToken = $this->auth->csrfToken();
        $zone = new DateTimeZone('Europe/Moscow');
        require dirname(__DIR__) . '/Views/patient-appointments.php';
    }

    private function cancel(int $patientId): void
    {
        if (!$this->auth->validCsrfToken()) {
            http_response_code(403);
            echo 'Не удалось подтвердить запрос. Откройте «Мои записи» снова.';
            return;
        }

        $appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4294967295],
        ]);
        $_SESSION['appointment_cancelled'] = is_int($appointmentId)
            && Appointment::cancel($appointmentId, $patientId);
        header('Location: /patient/appointments', true, 303);
    }
}
