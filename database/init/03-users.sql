SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    login VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('patient', 'receptionist') NOT NULL,
    CONSTRAINT uq_users_login UNIQUE (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Demo hashes were generated with PHP password_hash() and PASSWORD_DEFAULT.
INSERT INTO users (name, login, password_hash, role) VALUES
    ('Смирнова Алиса', 'patient_demo', '$2y$12$JzGvWmg75AvgDPVjlpwYz.4CiunGEUqOI2S7ZEsTBbRsMzQPmAkPi', 'patient'),
    ('Крылов Максим', 'reception_demo', '$2y$12$9qonfB4EDkqRtUEZnw3SXuyLw8TX7OsYjDtj/bwB5ZGBXpFbhRk9.', 'receptionist')
ON DUPLICATE KEY UPDATE login = users.login;
