-- Database Schema for AI Study Notes & Quiz Generator
-- Database Name: study_quiz_db

CREATE DATABASE IF NOT EXISTS study_quiz_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE study_quiz_db;

-- Table 1: Users
CREATE TABLE IF NOT EXISTS users (
    user_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    role       ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 2: Study Notes
CREATE TABLE IF NOT EXISTS study_notes (
    note_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED  NOT NULL,
    title      VARCHAR(200)  NOT NULL,
    content    LONGTEXT      NOT NULL,
    ai_status  ENUM('pending','done','failed') NOT NULL DEFAULT 'pending',
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notes_user
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 3: Flashcards
CREATE TABLE IF NOT EXISTS flashcards (
    flashcard_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    note_id      INT UNSIGNED  NOT NULL,
    term         VARCHAR(300)  NOT NULL,
    definition   TEXT          NOT NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_flashcards_note
        FOREIGN KEY (note_id) REFERENCES study_notes(note_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 4: Quiz Questions
CREATE TABLE IF NOT EXISTS quiz_questions (
    question_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    note_id       INT UNSIGNED  NOT NULL,
    question_text TEXT          NOT NULL,
    option_a      VARCHAR(500)  NOT NULL,
    option_b      VARCHAR(500)  NOT NULL,
    option_c      VARCHAR(500)  NOT NULL,
    option_d      VARCHAR(500)  NOT NULL,
    correct_index TINYINT(1)    NOT NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_questions_note
        FOREIGN KEY (note_id) REFERENCES study_notes(note_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 5: Quiz Attempts
CREATE TABLE IF NOT EXISTS quiz_attempts (
    attempt_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED    NOT NULL,
    note_id      INT UNSIGNED    NOT NULL,
    score        TINYINT UNSIGNED NOT NULL,
    total        TINYINT UNSIGNED NOT NULL,
    attempted_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attempts_user
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_attempts_note
        FOREIGN KEY (note_id) REFERENCES study_notes(note_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 6: Feedbacks
CREATE TABLE IF NOT EXISTS feedbacks (
    feedback_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED DEFAULT NULL,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    phone       VARCHAR(20) NOT NULL,
    message     TEXT NOT NULL,
    status      ENUM('Pending', 'Reviewed') NOT NULL DEFAULT 'Pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_feedbacks_user
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

