<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use mysqli_sql_exception;
use Throwable;

final class Appointment
{
    public static function book(int $slotId, int $patientId): array
    {
        $connection = Database::connect();
        $connection->begin_transaction();

        try {
            // Lock only the slot so the time check runs after any competing booking finishes.
            $slot = $connection->execute_query(
                'SELECT a.starts_at, a.doctor_id, d.specialty_id, d.full_name
                 FROM appointment_slots AS a
                 JOIN doctors AS d ON d.id = a.doctor_id
                 WHERE a.id = ?
                 FOR UPDATE OF a',
                [$slotId],
            )->fetch_assoc();

            $status = 'missing';
            if ($slot !== null) {
                try {
                    // Slot timestamps are stored as Moscow local time.
                    $connection->execute_query(
                        "INSERT INTO appointments (appointment_slot_id, patient_id)
                         SELECT id, ? FROM appointment_slots
                         WHERE id = ? AND starts_at > CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+03:00')",
                        [$patientId, $slotId],
                    );
                    $status = $connection->affected_rows === 1 ? 'booked' : 'past';
                } catch (mysqli_sql_exception $error) {
                    if ($error->getCode() !== 1062) {
                        throw $error;
                    }
                    $status = 'occupied';
                }
            }

            $connection->commit();
            return ['status' => $status, 'slot' => $slot];
        } catch (Throwable $error) {
            $connection->rollback();
            throw $error;
        }
    }
}
