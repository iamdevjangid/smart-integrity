-- Smart-Integrity Database Schema (SQLite Compatible Mirror)
-- Mirrors academic_integrity_db for zero-config local execution

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    user_id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'student' CHECK (role IN ('student', 'faculty')),
    roll_or_emp_id TEXT NULL,
    department TEXT DEFAULT 'Department of Computer Application',
    created_at TEXT DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS assignments (
    assignment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    faculty_id INTEGER NOT NULL,
    subject_code TEXT NOT NULL,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    due_date TEXT NOT NULL,
    max_marks INTEGER NOT NULL DEFAULT 100,
    created_at TEXT DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (faculty_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS submissions (
    submission_id INTEGER PRIMARY KEY AUTOINCREMENT,
    assignment_id INTEGER NOT NULL,
    student_id INTEGER NOT NULL,
    original_filename TEXT NOT NULL,
    file_path TEXT NOT NULL,
    file_type TEXT NOT NULL,
    extracted_text TEXT NOT NULL,
    word_count INTEGER NOT NULL DEFAULT 0,
    submitted_at TEXT DEFAULT (datetime('now', 'localtime')),
    marks_awarded REAL NULL,
    faculty_remarks TEXT NULL,
    evaluated_at TEXT NULL,
    FOREIGN KEY (assignment_id) REFERENCES assignments(assignment_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS analysis_reports (
    report_id INTEGER PRIMARY KEY AUTOINCREMENT,
    submission_id INTEGER NOT NULL UNIQUE,
    plagiarism_score REAL NOT NULL DEFAULT 0.00,
    ai_score REAL NOT NULL DEFAULT 0.00,
    perplexity_value REAL NOT NULL DEFAULT 0.00,
    burstiness_variance REAL NOT NULL DEFAULT 0.00,
    risk_level TEXT NOT NULL DEFAULT 'low' CHECK (risk_level IN ('low', 'medium', 'high')),
    matched_sources_json TEXT NULL,
    flagged_sentences_json TEXT NOT NULL,
    metrics_json TEXT NULL,
    analyzed_at TEXT DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (submission_id) REFERENCES submissions(submission_id) ON DELETE CASCADE
);
