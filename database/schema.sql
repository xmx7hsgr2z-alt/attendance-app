CREATE DATABASE IF NOT EXISTS attendance_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE attendance_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS face_verification_attempts;
DROP TABLE IF EXISTS face_samples;
DROP TABLE IF EXISTS face_liveness_sessions;
DROP TABLE IF EXISTS attendance_records;
DROP TABLE IF EXISTS attendance_sessions;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'teacher',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE students (
    id INT NOT NULL AUTO_INCREMENT,
    student_code VARCHAR(30) NOT NULL,
    face_user_id VARCHAR(128) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) DEFAULT NULL,
    department VARCHAR(120) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    face_status ENUM('not_started', 'in_progress', 'ready', 'failed') NOT NULL DEFAULT 'not_started',
    face_samples_count INT NOT NULL DEFAULT 0,
    face_last_error VARCHAR(255) DEFAULT NULL,
    face_last_enrolled_at DATETIME DEFAULT NULL,
    face_last_verified_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_students_student_code (student_code),
    UNIQUE KEY uniq_students_face_user_id (face_user_id),
    KEY idx_students_department (department),
    KEY idx_students_face_status (face_status),
    KEY idx_students_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_sessions (
    id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    session_code CHAR(6) NOT NULL,
    attendance_date DATE NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    status ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    created_by INT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_attendance_sessions_code (session_code),
    KEY idx_attendance_sessions_date (attendance_date),
    KEY idx_attendance_sessions_status (status),
    CONSTRAINT fk_attendance_sessions_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance_records (
    id INT NOT NULL AUTO_INCREMENT,
    session_id INT NOT NULL,
    student_id INT NOT NULL,
    marked_via ENUM('face', 'manual') NOT NULL DEFAULT 'face',
    note VARCHAR(255) DEFAULT NULL,
    marked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_attendance_records_session_student (session_id, student_id),
    KEY idx_attendance_records_marked_at (marked_at),
    CONSTRAINT fk_attendance_records_session
        FOREIGN KEY (session_id) REFERENCES attendance_sessions (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_attendance_records_student
        FOREIGN KEY (student_id) REFERENCES students (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE face_liveness_sessions (
    id INT NOT NULL AUTO_INCREMENT,
    session_uuid VARCHAR(128) NOT NULL,
    student_id INT NOT NULL,
    attendance_session_id INT DEFAULT NULL,
    purpose ENUM('enrollment', 'attendance') NOT NULL,
    initiated_by_role ENUM('teacher', 'student') NOT NULL,
    initiated_by_identifier VARCHAR(100) NOT NULL,
    status ENUM('created', 'completed', 'failed', 'expired') NOT NULL DEFAULT 'created',
    liveness_confidence DECIMAL(5,2) DEFAULT NULL,
    challenge_type VARCHAR(64) DEFAULT NULL,
    error_message VARCHAR(255) DEFAULT NULL,
    reference_image_path VARCHAR(255) DEFAULT NULL,
    reference_image_sha1 CHAR(40) DEFAULT NULL,
    raw_result_json LONGTEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_face_liveness_sessions_uuid (session_uuid),
    KEY idx_face_liveness_sessions_student (student_id),
    KEY idx_face_liveness_sessions_purpose (purpose),
    KEY idx_face_liveness_sessions_status (status),
    CONSTRAINT fk_face_liveness_sessions_student
        FOREIGN KEY (student_id) REFERENCES students (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_face_liveness_sessions_attendance_session
        FOREIGN KEY (attendance_session_id) REFERENCES attendance_sessions (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE face_samples (
    id INT NOT NULL AUTO_INCREMENT,
    student_id INT NOT NULL,
    liveness_session_id INT NOT NULL,
    sample_uuid VARCHAR(128) NOT NULL,
    descriptor_hash CHAR(40) NOT NULL,
    capture_source VARCHAR(64) NOT NULL,
    descriptor_json LONGTEXT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    quality_score DECIMAL(5,2) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_face_samples_sample_uuid (sample_uuid),
    KEY idx_face_samples_descriptor_hash (descriptor_hash),
    KEY idx_face_samples_student (student_id),
    CONSTRAINT fk_face_samples_student
        FOREIGN KEY (student_id) REFERENCES students (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_face_samples_liveness_session
        FOREIGN KEY (liveness_session_id) REFERENCES face_liveness_sessions (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE face_verification_attempts (
    id INT NOT NULL AUTO_INCREMENT,
    student_id INT NOT NULL,
    attendance_session_id INT DEFAULT NULL,
    liveness_session_id INT NOT NULL,
    expected_user_id VARCHAR(128) NOT NULL,
    matched_user_id VARCHAR(128) DEFAULT NULL,
    match_similarity DECIMAL(5,2) DEFAULT NULL,
    liveness_confidence DECIMAL(5,2) DEFAULT NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    failure_reason VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_face_verification_attempts_student (student_id),
    KEY idx_face_verification_attempts_session (attendance_session_id),
    KEY idx_face_verification_attempts_success (success),
    CONSTRAINT fk_face_verification_attempts_student
        FOREIGN KEY (student_id) REFERENCES students (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_face_verification_attempts_attendance_session
        FOREIGN KEY (attendance_session_id) REFERENCES attendance_sessions (id)
        ON DELETE SET NULL,
    CONSTRAINT fk_face_verification_attempts_liveness_session
        FOREIGN KEY (liveness_session_id) REFERENCES face_liveness_sessions (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, password_hash, role)
VALUES (
    'admin',
    '$2y$10$nAO4Z2U40QrVKAh8On8YXuWXZw2SiZ64WSEJigcerkpW4I8b93AzW',
    'teacher'
);
