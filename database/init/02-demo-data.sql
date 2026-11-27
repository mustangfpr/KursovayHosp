SET NAMES utf8mb4;

CREATE TEMPORARY TABLE demo_doctors (
    full_name VARCHAR(150) PRIMARY KEY,
    specialty VARCHAR(100) NOT NULL,
    day_offset TINYINT UNSIGNED NOT NULL,
    start_time TIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO demo_doctors (full_name, specialty, day_offset, start_time) VALUES
    ('Лаврова Анна Михайловна', 'Терапия', 0, '09:00:00'),
    ('Соколов Илья Андреевич', 'Терапия', 1, '10:00:00'),
    ('Ветрова Ольга Сергеевна', 'Кардиология', 2, '11:00:00'),
    ('Рябинин Павел Олегович', 'Кардиология', 3, '14:00:00'),
    ('Орлова Мария Денисовна', 'Неврология', 4, '15:00:00');

START TRANSACTION;

INSERT INTO specialties (name)
SELECT DISTINCT demo.specialty
FROM demo_doctors AS demo
WHERE NOT EXISTS (
    SELECT 1 FROM specialties AS s WHERE s.name = demo.specialty
);

INSERT INTO doctors (full_name, specialty_id)
SELECT demo.full_name, s.id
FROM demo_doctors AS demo
JOIN specialties AS s ON s.name = demo.specialty
WHERE NOT EXISTS (
    SELECT 1 FROM doctors AS d
    WHERE d.full_name = demo.full_name AND d.specialty_id = s.id
);

-- Keep the original dates when applying the seed to an existing schedule.
SET @seed_schedule = NOT EXISTS (
    SELECT 1
    FROM appointment_slots AS a
    JOIN doctors AS d ON d.id = a.doctor_id
    JOIN specialties AS s ON s.id = d.specialty_id
    JOIN demo_doctors AS demo ON demo.full_name = d.full_name AND demo.specialty = s.name
);

-- Appointment times are local to the clinic (Moscow).
SET @first_day = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+03:00')) + INTERVAL 1 DAY;

INSERT INTO appointment_slots (doctor_id, starts_at)
SELECT d.id, TIMESTAMP(DATE_ADD(@first_day, INTERVAL (demo.day_offset + days.offset_days) DAY), demo.start_time)
FROM demo_doctors AS demo
JOIN specialties AS s ON s.name = demo.specialty
JOIN doctors AS d ON d.specialty_id = s.id AND d.full_name = demo.full_name
CROSS JOIN (SELECT 0 AS offset_days UNION ALL SELECT 4 UNION ALL SELECT 9) AS days
WHERE @seed_schedule;

COMMIT;

DROP TEMPORARY TABLE demo_doctors;
