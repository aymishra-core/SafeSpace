-- AI Safe Space Driven Analysis Production
-- The administrator account uses admin@universalai.in and the faculty role.
-- MySQL 8+ / MariaDB 10.4+. Import into an empty database.
--
--   mysql -u safe_space -p safe_space < schema.sql
--
-- Tables: users, overall_survey_responses, allocations.
-- Passwords are stored with password_hash() (VARCHAR 255). One survey row per student.

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'counsellor', 'faculty') NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    reg_number VARCHAR(100) DEFAULT NULL,
    course VARCHAR(255) DEFAULT NULL,
    department VARCHAR(255) DEFAULT NULL,
    academic_year VARCHAR(50) DEFAULT NULL,
    batch VARCHAR(50) DEFAULT NULL,
    division VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_reg_number (reg_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS overall_survey_responses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    responses TEXT NULL,
    time_tracking TEXT NULL,
    completed TINYINT(1) NOT NULL DEFAULT 0,
    submitted_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_survey_user (user_id),
    CONSTRAINT fk_survey_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS allocations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    counsellor_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_allocation_student (student_id),
    KEY idx_allocation_counsellor (counsellor_id),
    CONSTRAINT fk_alloc_student FOREIGN KEY (student_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_alloc_counsellor FOREIGN KEY (counsellor_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
