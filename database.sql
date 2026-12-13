CREATE DATABASE IF NOT EXISTS apex_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE apex_lab;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE readiness_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    log_date DATE NOT NULL,
    sleep_hours DECIMAL(3,1) NOT NULL,
    soreness_level TINYINT NOT NULL,
    energy_level TINYINT NOT NULL,
    readiness_score TINYINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE exercises (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    muscle_group VARCHAR(50) NOT NULL,
    equipment VARCHAR(50) NOT NULL
);

CREATE TABLE workout_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    session_date DATE NOT NULL,
    status ENUM('PLANNED', 'ACTIVE', 'COMPLETED') DEFAULT 'PLANNED',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE exercise_sets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    exercise_id INT NOT NULL,
    set_order INT NOT NULL DEFAULT 1,
    weight DECIMAL(6,2) NOT NULL,
    reps INT NOT NULL,
    rpe DECIMAL(3,1) NOT NULL DEFAULT 8.0,
    is_pr TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES workout_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE
);

INSERT INTO users (username, full_name, password_hash) VALUES (
    'athlete',
    'Raka Telemetry',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);

INSERT INTO exercises (name, muscle_group, equipment) VALUES
('Barbell Back Squat', 'Legs / Quads', 'Barbell'),
('Weighted Pull-Up', 'Back / Lats', 'Pull-Up Bar'),
('Incline Bench Press', 'Chest / Front Delts', 'Barbell'),
('Romanian Deadlift', 'Hamstrings / Glutes', 'Barbell'),
('Assault Bike Sprint', 'Conditioning / Cardio', 'Air Bike');

INSERT INTO readiness_logs (user_id, log_date, sleep_hours, soreness_level, energy_level, readiness_score) VALUES
(1, CURDATE(), 7.8, 3, 8, 84);

INSERT INTO workout_sessions (user_id, title, session_date, status, notes) VALUES
(1, 'Lower Body Power & Explosive Drive', CURDATE(), 'ACTIVE', 'Fokus kecepatan bar dan kontrol eksentrik'),
(1, 'Upper Pull & Conditioning Threshold', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'PLANNED', 'Targetkan progres beban pull-up');

INSERT INTO exercise_sets (session_id, exercise_id, set_order, weight, reps, rpe, is_pr) VALUES
(1, 1, 1, 100.00, 5, 7.5, 0),
(1, 1, 2, 110.00, 4, 8.5, 1);
