<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use mysqli;
use mysqli_sql_exception;

final class Schedule
{
    public function __construct(private mysqli $connection)
    {
    }

    public static function connect(): self
    {
        return new self(Database::connect());
    }

    public function doctors(): array
    {
        return $this->connection->query(
            'SELECT d.id, d.full_name, s.name AS specialty
             FROM doctors AS d
             JOIN specialties AS s ON s.id = d.specialty_id
             ORDER BY d.full_name, d.id',
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function specialties(): array
    {
        return $this->connection->query(
            'SELECT id, name FROM specialties ORDER BY name, id',
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function doctorsForSpecialty(int $specialtyId): array
    {
        return $this->connection->execute_query(
            'SELECT id, full_name
             FROM doctors
             WHERE specialty_id = ?
             ORDER BY full_name, id',
            [$specialtyId],
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function upcomingForDoctor(int $specialtyId, int $doctorId, string $now): array
    {
        return $this->connection->execute_query(
            'SELECT a.id, a.starts_at
             FROM appointment_slots AS a
             JOIN doctors AS d ON d.id = a.doctor_id
             LEFT JOIN appointments AS booking ON booking.appointment_slot_id = a.id
             WHERE d.specialty_id = ? AND a.doctor_id = ? AND a.starts_at > ?
                 AND booking.appointment_slot_id IS NULL
             ORDER BY a.starts_at',
            [$specialtyId, $doctorId, $now],
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function upcoming(string $now): array
    {
        return $this->connection->execute_query(
            'SELECT d.full_name, s.name AS specialty, a.starts_at,
                    booking.appointment_slot_id IS NOT NULL AS booked
             FROM appointment_slots AS a
             JOIN doctors AS d ON d.id = a.doctor_id
             JOIN specialties AS s ON s.id = d.specialty_id
             LEFT JOIN appointments AS booking ON booking.appointment_slot_id = a.id
             WHERE a.starts_at > ?
             ORDER BY a.starts_at, d.full_name, d.id',
            [$now],
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function addSlot(int $doctorId, string $startsAt): string
    {
        try {
            $this->connection->execute_query(
                "INSERT INTO appointment_slots (doctor_id, starts_at)
                 SELECT ?, ?
                 WHERE CAST(? AS DATETIME) > CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+03:00')",
                [$doctorId, $startsAt, $startsAt],
            );
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() === 1062) {
                return 'duplicate';
            }
            if ($error->getCode() === 1452) {
                return 'missing';
            }
            throw $error;
        }

        return $this->connection->affected_rows === 1 ? 'added' : 'past';
    }
}
