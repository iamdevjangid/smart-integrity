-- Smart-Integrity Database Schema (MySQL 8.0+)
-- Database: academic_integrity_db
-- City Pride College, Department of Computer Application (RTMNU, Nagpur)

CREATE DATABASE IF NOT EXISTS academic_integrity_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE academic_integrity_db;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'faculty') NOT NULL DEFAULT 'student',
    roll_or_emp_id VARCHAR(50) NULL,
    department VARCHAR(120) DEFAULT 'Department of Computer Application',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assignments (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    subject_code VARCHAR(30) NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    due_date DATETIME NOT NULL,
    max_marks INT NOT NULL DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assignments_faculty FOREIGN KEY (faculty_id)
        REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS submissions (
    submission_id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(20) NOT NULL,
    extracted_text LONGTEXT NOT NULL,
    word_count INT NOT NULL DEFAULT 0,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    marks_awarded DECIMAL(5,2) NULL,
    faculty_remarks TEXT NULL,
    evaluated_at TIMESTAMP NULL,
    CONSTRAINT fk_submissions_assignment FOREIGN KEY (assignment_id)
        REFERENCES assignments(assignment_id) ON DELETE CASCADE,
    CONSTRAINT fk_submissions_student FOREIGN KEY (student_id)
        REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analysis_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT NOT NULL UNIQUE,
    plagiarism_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    ai_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    perplexity_value DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    burstiness_variance DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    risk_level ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'low',
    matched_sources_json LONGTEXT NULL,
    flagged_sentences_json LONGTEXT NOT NULL,
    metrics_json LONGTEXT NULL,
    analyzed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_submission FOREIGN KEY (submission_id)
        REFERENCES submissions(submission_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
