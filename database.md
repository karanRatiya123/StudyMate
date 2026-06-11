# Database Design Document
## AI Study Notes & Quiz Generator

**Version:** 1.0  
**Date:** June 2026  
**DBMS:** MySQL 8.x  
**Character Set:** utf8mb4 (supports all Unicode + emoji)

---

## 1. Overview

The database is named `study_quiz_db` and contains **5 tables**. The design follows a normalised relational structure where every piece of data is stored once and linked through foreign keys.

```
users
  └── study_notes          (one user → many notes)
        ├── flashcards      (one note → many flashcards)
        ├── quiz_questions  (one note → many questions)
        └── quiz_attempts   (one note + one user → many attempts)
```

---

## 2. Entity Relationship Diagram (Text)

```
┌──────────────┐        ┌────────────────────┐
│    users     │        │    study_notes     │
│──────────────│        │────────────────────│
│ PK user_id   │──────< │ PK note_id         │
│    name      │  1:N   │ FK user_id         │
│    email     │        │    title           │
│    password  │        │    content         │
│    created_at│        │    ai_status       │
└──────────────┘        │    created_at      │
                        └────────────────────┘
                               │
              ┌────────────────┼───────────────┐
              │                │               │
              ▼                ▼               ▼
   ┌──────────────────┐  ┌──────────────────┐  ┌──────────────────┐
   │   flashcards     │  │  quiz_questions  │  │  quiz_attempts   │
   │──────────────────│  │──────────────────│  │──────────────────│
   │ PK flashcard_id  │  │ PK question_id   │  │ PK attempt_id    │
   │ FK note_id       │  │ FK note_id       │  │ FK note_id       │
   │    term          │  │    question_text │  │ FK user_id       │
   │    definition    │  │    option_a      │  │    score         │
   │    created_at    │  │    option_b      │  │    total         │
   └──────────────────┘  │    option_c      │  │    attempted_at  │
                         │    option_d      │  └──────────────────┘
                         │    correct_index │
                         │    created_at   │
                         └──────────────────┘
```

---

## 3. Table Definitions

### 3.1 `users`

Stores registered user accounts.

```sql
CREATE TABLE users (
    user_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)        NOT NULL,
    email      VARCHAR(150)        NOT NULL UNIQUE,
    password   VARCHAR(255)        NOT NULL,          -- bcrypt hash
    created_at DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

| Column | Type | Description |
|--------|------|-------------|
| `user_id` | INT UNSIGNED, PK | Auto-incremented unique ID |
| `name` | VARCHAR(100) | Display name of the student |
| `email` | VARCHAR(150), UNIQUE | Login email — must be unique |
| `password` | VARCHAR(255) | Hashed with PHP `password_hash()` |
| `created_at` | DATETIME | Account registration timestamp |

---

### 3.2 `study_notes`

Stores raw lecture notes submitted by the user.

```sql
CREATE TABLE study_notes (
    note_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED        NOT NULL,
    title      VARCHAR(200)        NOT NULL,
    content    LONGTEXT            NOT NULL,           -- raw note text
    ai_status  ENUM('pending','done','failed')
               NOT NULL DEFAULT 'pending',
    created_at DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notes_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

| Column | Type | Description |
|--------|------|-------------|
| `note_id` | INT UNSIGNED, PK | Unique note ID |
| `user_id` | INT UNSIGNED, FK | Owner of this note |
| `title` | VARCHAR(200) | Student-given title |
| `content` | LONGTEXT | Full raw note text (supports large inputs) |
| `ai_status` | ENUM | Tracks whether AI generation succeeded: `pending` → `done` / `failed` |
| `created_at` | DATETIME | Submission timestamp |

---

### 3.3 `flashcards`

Stores AI-generated term–definition pairs, linked to a note.

```sql
CREATE TABLE flashcards (
    flashcard_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    note_id      INT UNSIGNED   NOT NULL,
    term         VARCHAR(300)   NOT NULL,
    definition   TEXT           NOT NULL,
    created_at   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_flashcards_note
        FOREIGN KEY (note_id) REFERENCES study_notes(note_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

| Column | Type | Description |
|--------|------|-------------|
| `flashcard_id` | INT UNSIGNED, PK | Unique flashcard ID |
| `note_id` | INT UNSIGNED, FK | The note this card was generated from |
| `term` | VARCHAR(300) | Key concept / vocabulary word |
| `definition` | TEXT | Explanation of the term |
| `created_at` | DATETIME | When the card was generated |

---

### 3.4 `quiz_questions`

Stores AI-generated multiple-choice questions for each note.

```sql
CREATE TABLE quiz_questions (
    question_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    note_id        INT UNSIGNED   NOT NULL,
    question_text  TEXT           NOT NULL,
    option_a       VARCHAR(500)   NOT NULL,
    option_b       VARCHAR(500)   NOT NULL,
    option_c       VARCHAR(500)   NOT NULL,
    option_d       VARCHAR(500)   NOT NULL,
    correct_index  TINYINT(1)     NOT NULL,   -- 0=A, 1=B, 2=C, 3=D
    created_at     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_questions_note
        FOREIGN KEY (note_id) REFERENCES study_notes(note_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

| Column | Type | Description |
|--------|------|-------------|
| `question_id` | INT UNSIGNED, PK | Unique question ID |
| `note_id` | INT UNSIGNED, FK | The note this question belongs to |
| `question_text` | TEXT | The question string |
| `option_a` – `option_d` | VARCHAR(500) | Four answer choices |
| `correct_index` | TINYINT | `0` = A, `1` = B, `2` = C, `3` = D |
| `created_at` | DATETIME | When the question was generated |

---

### 3.5 `quiz_attempts`

Records every quiz attempt with the score earned.

```sql
CREATE TABLE quiz_attempts (
    attempt_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED   NOT NULL,
    note_id      INT UNSIGNED   NOT NULL,
    score        TINYINT UNSIGNED NOT NULL,   -- correct answers
    total        TINYINT UNSIGNED NOT NULL,   -- total questions attempted
    attempted_at DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_attempts_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_attempts_note
        FOREIGN KEY (note_id) REFERENCES study_notes(note_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

| Column | Type | Description |
|--------|------|-------------|
| `attempt_id` | INT UNSIGNED, PK | Unique attempt ID |
| `user_id` | INT UNSIGNED, FK | The student who took the quiz |
| `note_id` | INT UNSIGNED, FK | The note the quiz was based on |
| `score` | TINYINT UNSIGNED | Number of correct answers |
| `total` | TINYINT UNSIGNED | Total number of questions in this attempt |
| `attempted_at` | DATETIME | When the quiz was completed |

---

## 4. Full Schema Script

Run this to create the entire database from scratch:

```sql
-- Create and select database
CREATE DATABASE IF NOT EXISTS study_quiz_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE study_quiz_db;

-- Table 1: Users
CREATE TABLE users (
    user_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 2: Study Notes
CREATE TABLE study_notes (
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
CREATE TABLE flashcards (
    flashcard_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    note_id      INT UNSIGNED  NOT NULL,
    term         VARCHAR(300)  NOT NULL,
    definition   TEXT          NOT NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_flashcards_note
        FOREIGN KEY (note_id) REFERENCES study_notes(note_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table 4: Quiz Questions
CREATE TABLE quiz_questions (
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
CREATE TABLE quiz_attempts (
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
```

---

## 5. Key Design Decisions

| Decision | Reason |
|----------|--------|
| `ON DELETE CASCADE` on all foreign keys | Deleting a user removes all their notes, questions, flashcards, and scores automatically — no orphan data |
| `LONGTEXT` for note content | Students may paste entire chapters; VARCHAR(65535) would overflow |
| `correct_index TINYINT` (0–3) | Maps directly to the JS options array — no string matching needed |
| `ai_status ENUM` on notes | Lets the app distinguish "waiting for AI", "AI done", and "AI failed" states cleanly |
| Separate `flashcards` and `quiz_questions` tables | Different structures; joining them into one table would mean many NULL columns |
| `utf8mb4` charset | Supports all languages + emoji in student notes |

---

*End of Database Design Document*
