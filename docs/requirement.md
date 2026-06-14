# Requirements Document
## AI Study Notes & Quiz Generator

**Version:** 1.0  
**Date:** June 2026  
**Stack:** PHP (Plain) · MySQL · Anthropic Claude API · HTML/CSS/JS

---

## 1. Project Overview

AI Study Notes & Quiz Generator is an educational web application that allows students to paste or type raw lecture notes. The system uses an AI model (Claude API) to automatically extract key concepts and generate flashcards and multiple-choice quiz questions. Students can then take interactive quizzes and have their scores saved for review.

---

## 2. Functional Requirements

### 2.1 User Management

| ID | Requirement |
|----|-------------|
| FR-01 | A new user must be able to register with a name, email, and password. |
| FR-02 | A registered user must be able to log in using email and password. |
| FR-03 | Passwords must be stored as hashed values (using `password_hash()`). |
| FR-04 | A logged-in user must be able to log out and end their session. |
| FR-05 | Each user must only be able to see their own notes, quizzes, and scores. |

---

### 2.2 Study Notes Management

| ID | Requirement |
|----|-------------|
| FR-06 | A logged-in user must be able to submit raw study notes through a text input form. |
| FR-07 | The user must be able to give a title to each set of notes. |
| FR-08 | Submitted notes must be saved to the database and linked to the user. |
| FR-09 | The user must be able to view a list of all their previously saved notes. |
| FR-10 | The user must be able to delete a saved note (and its associated quiz). |

---

### 2.3 AI Processing (Claude API)

| ID | Requirement |
|----|-------------|
| FR-11 | When notes are submitted, the system must send the note content to the Claude API for processing. |
| FR-12 | The API must be prompted to return a structured JSON array containing at least 5 multiple-choice questions, each with 4 options and a correct answer index. |
| FR-13 | The API must also return a set of at least 5 flashcard pairs (term → definition) extracted from the notes. |
| FR-14 | The generated questions and flashcards must be saved to the database and linked to the note. |
| FR-15 | If the AI processing fails (API error or invalid JSON), the system must show an error message and not save corrupt data. |

**Expected AI Response Format (JSON):**
```json
{
  "flashcards": [
    { "term": "Photosynthesis", "definition": "Process by which plants convert sunlight into glucose." }
  ],
  "questions": [
    {
      "question": "What is the primary pigment used in photosynthesis?",
      "options": ["Melanin", "Chlorophyll", "Carotene", "Hemoglobin"],
      "correct_index": 1
    }
  ]
}
```

---

### 2.4 Quiz Interface

| ID | Requirement |
|----|-------------|
| FR-16 | The user must be able to start a quiz for any of their saved notes. |
| FR-17 | Questions must be displayed one at a time with four clickable answer options. |
| FR-18 | After selecting an answer, the system must immediately show whether it was correct or incorrect. |
| FR-19 | A progress indicator must show the user which question number they are on (e.g., "Question 3 of 10"). |
| FR-20 | At the end of the quiz, the system must display the final score (e.g., "7 / 10 correct"). |
| FR-21 | The final score must be saved to the database, linked to the user and the note. |

---

### 2.5 Flashcard Viewer

| ID | Requirement |
|----|-------------|
| FR-22 | The user must be able to view flashcards for any saved note. |
| FR-23 | Flashcards must display the term on the front and reveal the definition on click/flip. |
| FR-24 | The user must be able to navigate forward and backward through flashcards. |

---

### 2.6 Score History

| ID | Requirement |
|----|-------------|
| FR-25 | The user must be able to view a history of all quiz attempts, showing the note title, score, and date. |
| FR-26 | The most recent attempt must appear at the top of the list. |

---

## 3. Non-Functional Requirements

### 3.1 Security

| ID | Requirement |
|----|-------------|
| NFR-01 | All form inputs must be sanitised and validated before use in SQL queries (use prepared statements — no raw SQL concatenation). |
| NFR-02 | The Claude API key must be stored in a separate config file (`config.php`) and never exposed to the frontend or committed to version control. |
| NFR-03 | All pages except login and register must check for an active session and redirect unauthenticated users. |
| NFR-04 | Session IDs must be regenerated after a successful login to prevent session fixation attacks. |

---

### 3.2 Performance

| ID | Requirement |
|----|-------------|
| NFR-05 | AI generation (API call) should complete within 10 seconds under normal conditions; a loading spinner must be shown during this wait. |
| NFR-06 | Database queries for fetching notes lists and scores must execute in under 1 second. |

---

### 3.3 Usability

| ID | Requirement |
|----|-------------|
| NFR-07 | The application must be usable on both desktop and mobile browsers (responsive layout). |
| NFR-08 | Error messages must be user-friendly (no raw PHP errors shown in production). |
| NFR-09 | The quiz interface must be operable using only a mouse/tap — no keyboard shortcuts required. |

---

### 3.4 Reliability

| ID | Requirement |
|----|-------------|
| NFR-10 | If the Claude API is unavailable, the system must display a clear message and allow the user to retry without losing their submitted notes. |
| NFR-11 | The application must handle MySQL connection failures gracefully and show a maintenance message instead of a fatal error. |

---

### 3.5 Maintainability

| ID | Requirement |
|----|-------------|
| NFR-12 | PHP files must be logically separated by responsibility: `config.php`, `db.php`, `auth.php`, page files, and `api_helper.php`. |
| NFR-13 | All database interactions must go through prepared statements using MySQLi or PDO. |

---

## 4. Constraints

- Backend: PHP (plain, no framework)
- Database: MySQL
- AI Provider: Anthropic Claude API (`claude-sonnet-4-20250514`)
- Frontend: Vanilla HTML, CSS, JavaScript (no React or Vue)
- Hosting: Can run on any standard LAMP stack (Linux, Apache, MySQL, PHP)

---

*End of Requirements Document*
