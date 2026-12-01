CREATE TABLE IF NOT EXISTS appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_slot_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    CONSTRAINT uq_appointments_slot UNIQUE (appointment_slot_id),
    CONSTRAINT fk_appointments_slot
        FOREIGN KEY (appointment_slot_id) REFERENCES appointment_slots (id),
    CONSTRAINT fk_appointments_patient
        FOREIGN KEY (patient_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
