# Data Flow Diagrams (DFD) — AI Study Notes & Quiz Generator

> **Project:** AI Study Notes & Quiz Generator
> **Path:** `C:\xampp\htdocs\karan`
> **Notation:** Yourdon / DeMarco (process circles/bubbles, rectangles for external entities, open-ended rectangles for data stores, labeled arrows for data flows)
> **Render format:** Mermaid `flowchart` (renders in GitHub, VS Code, Obsidian, Typora) + ASCII fallback below each diagram.

This document contains two diagrams:

1. **DFD Level 0** — Context diagram (the system as a single process, all external entities, net data flows).
2. **DFD Level 1** — Decomposition of the single process into the actual sub-processes present in the codebase.

It also includes a **Data Dictionary** that defines every named flow on the diagrams.

---

## 📌 Notation key

| Symbol | Meaning |
| :--- | :--- |
| Rounded rectangle / bubble `("…")` | **Process** (something that transforms data) |
| Rectangle `["…"]` | **External Entity** (a person or another system outside our control) |
| Open rectangle / cylinder `[/"…"/]` | **Data Store** (a place data is at rest — DB table, file, external sheet) |
| Arrow `-->` with a label | **Data Flow** (the name describes the data being moved) |
| `0` | The single process in a Context (Level 0) diagram |
| `1.1`, `1.2` … | Sub-processes in a Level 1 diagram |

---

## 🌐 DFD Level 0 — Context Diagram

**Purpose:** show the system as one black box, the people who use it, the other systems it talks to, and the data that crosses the boundary in either direction. Everything inside the box is "the system" — we zoom into it in Level 1.

**External entities (real, verified in code):**

- `Student / User` — anyone using the web app (registers, logs in, submits notes, studies flashcards, takes quizzes, deletes notes, sends contact messages).
- `Google Gemini AI` — the external LLM API hit from `core/api_helper.php` → `core/process_note.php`.
- `Google Apps Script / Sheets` — the Apps Script endpoint that receives the contact form from `contact.php` and appends to a Google Sheet.

**Net data flows across the system boundary:**

- **User → System:** registration data, login credentials, note (title + content), quiz answers, delete request, contact form data.
- **System → User:** session token, note list, flashcards, quiz questions, score report, error messages.
- **System → Gemini AI:** note content + generation prompt.
- **Gemini AI → System:** generated JSON (flashcards + MCQ questions).
- **System → Apps Script:** contact form (name, email, phone, message).

### Mermaid (Level 0)

```mermaid
flowchart LR
    %% External Entities
    U["Student / User"]
    G(("Google Gemini AI<br/>(External API)"))
    A(["Google Apps Script / Sheets<br/>(External Endpoint)"])

    %% The System as a single process
    S(("0<br/>AI Study Notes &<br/>Quiz Generator"))

    %% Flows in (User -> System)
    U -- "register(name, email, password)" --> S
    U -- "login(email, password)" --> S
    U -- "note(title, content)" --> S
    U -- "quiz_answers(answers[])" --> S
    U -- "delete_request(note_id)" --> S
    U -- "contact(name, email, phone, message)" --> S

    %% Flows out (System -> User)
    S -- "session_token / user_id" --> U
    S -- "note_list / note_detail" --> U
    S -- "flashcards" --> U
    S -- "quiz_questions" --> U
    S -- "score_report" --> U
    S -- "error_message" --> U

    %% Flows to/from Gemini
    S -- "prompt + note_content" --> G
    G -- "json: {flashcards[], questions[]}" --> S

    %% Flows to Apps Script
    S -- "POST contact_form" --> A
```

### ASCII fallback (Level 0)

```text
+---------------------+                       +-------------------------------------------+
|                     |  register / login /   |                                           |
|                     |  note / answers /     |             0  AI Study Notes &          |
|   Student / User    |  delete / contact     |                Quiz Generator             |
|                     | --------------------> |                                           |
|                     |                       |   (processes notes, generates flashcards  |
|                     | <-------------------  |    & quiz questions via Gemini, saves    |
|                     |  token / list /       |    attempts, manages account)             |
|                     |  flashcards /         |                                           |
|                     |  questions /          |                                           |
|                     |  score / errors       |                                           |
+---------------------+                       +----------------------+--------------------+
                                                       |                  |
                                                       | prompt + note    | POST
                                                       | content          | contact_form
                                                       v                  v
                                            +---------------------+  +-------------------------+
                                            |                     |  |                         |
                                            |   Google Gemini AI  |  |  Google Apps Script /   |
                                            |   (External API)    |  |  Sheets (External)      |
                                            |                     |  |                         |
                                            |   <----- json ----->|  |   (writes to a Google   |
                                            |  flashcards[] +     |  |    Sheet on submit)     |
                                            |  questions[]        |  |                         |
                                            +---------------------+  +-------------------------+
```

---

## 🔍 DFD Level 1 — Decomposition

**Purpose:** explode Process `0` from Level 0 into the real sub-processes implemented in `core/` and the root PHP views. Each sub-process maps to one or more files.

| Sub-process | Real source files | Reads / writes |
| :--- | :--- | :--- |
| **1.1 Manage Account** | `register.php`, `login.php`, `logout.php`, `core/auth_check.php` | R/W `D1 users` |
| **1.2 Submit Note & Generate Material** | `submit_notes.php`, `core/process_note.php`, `core/api_helper.php` | W `D2 study_notes`, W `D3 flashcards`, W `D4 quiz_questions`; calls external `Google Gemini AI` |
| **1.3 View Notes & Study Flashcards** | `dashboard.php`, `my_notes.php`, `note_detail.php`, `flashcards.php` | R `D2 study_notes`, R `D3 flashcards` |
| **1.4 Take Quiz & Save Score** | `quiz.php`, `quiz_result.php`, `core/save_score.php` | R `D2 study_notes` (ownership check), R `D4 quiz_questions`, W `D5 quiz_attempts` |
| **1.5 Manage Notes & View History** | `my_notes.php`, `score_history.php`, `core/delete_note.php` | R `D2 study_notes`, R `D5 quiz_attempts`, D `D2 study_notes` (cascade clears D3/D4/D5) |
| **1.6 Send Contact Message** | `contact.php` | Forwards form data to external `Google Apps Script / Sheets` (no local DB write) |

**Why 1.2 and 1.3 are separate (despite the shared AI call):** `process_note.php` writes all three DB stores and the API call lives inside it, so the *write path* is one process. But *viewing* the generated material is a distinct read-only flow in `note_detail.php` and `flashcards.php` — keeping them separate makes the read vs. write split explicit, which is what examiners usually want to see.

### Mermaid (Level 1)

```mermaid
flowchart TB
    %% External Entities
    U["Student / User"]
    G(("Google Gemini AI<br/>(External API)"))
    A(["Google Apps Script / Sheets<br/>(External Endpoint)"])

    %% Data Stores
    D1[/"D1: users"/]
    D2[/"D2: study_notes"/]
    D3[/"D3: flashcards"/]
    D4[/"D4: quiz_questions"/]
    D5[/"D5: quiz_attempts"/]

    %% Sub-processes
    P11(("1.1<br/>Manage Account"))
    P12(("1.2<br/>Submit Note &<br/>Generate Material"))
    P13(("1.3<br/>View Notes &<br/>Study Flashcards"))
    P14(("1.4<br/>Take Quiz &<br/>Save Score"))
    P15(("1.5<br/>Manage Notes &<br/>View History"))
    P16(("1.6<br/>Send Contact<br/>Message"))

    %% 1.1 Manage Account
    U -- "register(name,email,password)" --> P11
    U -- "login(email,password)" --> P11
    U -- "logout" --> P11
    P11 -- "session_token" --> U
    P11 -- "error_message" --> U
    P11 -- "W: new_user" --> D1
    P11 -- "R: verify_credentials" --> D1

    %% 1.2 Submit Note & Generate
    U -- "note(title, content)" --> P12
    P12 -- "note_pending" --> D2
    P12 -- "prompt + note_content" --> G
    G -- "json: flashcards[] + questions[]" --> P12
    P12 -- "W: generated_flashcards" --> D3
    P12 -- "W: generated_questions" --> D4
    P12 -- "status: done | failed" --> D2
    P12 -- "redirect: note_detail" --> U

    %% 1.3 View Notes & Study
    U -- "view_note(note_id)" --> P13
    U -- "browse_notes" --> P13
    U -- "flip_flashcard" --> P13
    P13 -- "R: notes_list" --> D2
    P13 -- "R: flashcards_by_note" --> D3
    P13 -- "rendered_page" --> U

    %% 1.4 Take Quiz & Save Score
    U -- "start_quiz(note_id)" --> P14
    U -- "quiz_answers" --> P14
    P14 -- "R: questions_for_note" --> D4
    P14 -- "R: verify_ownership" --> D2
    P14 -- "W: attempt_row" --> D5
    P14 -- "score_report" --> U

    %% 1.5 Manage Notes & History
    U -- "delete_request(note_id)" --> P15
    U -- "view_history" --> P15
    P15 -- "R: notes_list" --> D2
    P15 -- "R: attempts_list" --> D5
    P15 -- "D: note_row (cascade)" --> D2
    P15 -- "page" --> U

    %% 1.6 Contact
    U -- "contact_form" --> P16
    P16 -- "POST {name,email,phone,message}" --> A
    A -- "ack" --> P16
    P16 -- "confirmation" --> U
```

### ASCII fallback (Level 1)

```text
+---------------------+
|  Student / User     |
+----------+----------+
           |
           | register / login / logout
           v
+----------------------------------+
|  1.1  Manage Account             |
|  (register.php, login.php,       |
|   logout.php, auth_check.php)    |
+--+--------------+----------------+
   | W new_user    | R verify_credentials
   v               v
+------+    +---------------+
| D1   |    |  D1 users     |
| users|<-->+-----+---------+
+--+---+      |
   |          | session_token
   |          v
   |     (back to User)
   |
   | note(title, content)
   v
+-----------------------------------------------+
|  1.2  Submit Note & Generate Material          |
|  (submit_notes.php, process_note.php,          |
|   api_helper.php)                             |
+--+----------+-------------+---------+----------+
   | W        | prompt+note | json    | W
   v          v             v        v
+-------+  +-----------+  +-----------+ +------------------+
| D2    |  | Google    |  | returns   | | D3 flashcards    |
| study |  | Gemini AI |->| to 1.2    | | D4 quiz_questions|
| notes |  +-----------+  +-----------+ +------------------+
+---+---+
    |
    | R notes_list
    v
+----------------------------------+
|  1.3  View Notes & Study         |
|  (dashboard.php, my_notes.php,   |
|   note_detail.php, flashcards.php|
+--+-------------+-----------------+
   | R           | R flashcards_by_note
   v             v
+-------+    +---------------+
| D2    |    | D3 flashcards |
+-------+    +---------------+

(start_quiz / answers)
       v
+----------------------------------+
|  1.4  Take Quiz & Save Score     |
|  (quiz.php, quiz_result.php,     |
|   save_score.php)                |
+--+-----+-----------+-------------+
   | R   | R questions| W attempt
   v     v           v
+-------+ +-------------+ +------------------+
| D2    | | D4          | | D5 quiz_attempts |
| notes | | quiz_qs     | |                  |
+-------+ +-------------+ +------------------+

(delete_request / view_history)
       v
+----------------------------------+
|  1.5  Manage Notes & History     |
|  (my_notes.php, score_history,   |
|   delete_note.php)               |
+--+-------------+----------------+
   | R/D         | R
   v             v
+-------+    +------------------+
| D2    |    | D5 quiz_attempts |
| notes |    |                  |
+-------+    +------------------+

(contact_form)
       v
+----------------------------------+
|  1.6  Send Contact Message       |
|  (contact.php)                   |
+--------------+-------------------+
               | POST contact_form
               v
       +-------------------+
       | Google Apps Script|
       | / Sheets (Ext.)   |
       +-------------------+
```

---

## 📚 Data Dictionary

Every labeled flow on the diagrams is defined here. Flows map 1:1 with the Mermaid labels above.

### Flows between User and the System

| # | Flow name | Direction | Carries | Source / sink code |
| :--- | :--- | :--- | :--- | :--- |
| F1 | `register(name, email, password)` | User → 1.1 | New account record | `register.php` (POST) → `D1 users` |
| F2 | `login(email, password)` | User → 1.1 | Credentials to verify | `login.php` (POST) → `D1 users` |
| F3 | `logout` | User → 1.1 | Session destroy | `logout.php` |
| F4 | `session_token / user_id` | 1.1 → User | PHP `$_SESSION` cookie | `auth_check.php` |
| F5 | `error_message` | 1.1 → User | Login/registration failure | inline redirect in `login.php` / `register.php` |
| F6 | `note(title, content)` | User → 1.2 | Raw study material | `submit_notes.php` (POST) |
| F7 | `view_note(note_id)` | User → 1.3 | `GET ?id=` | `note_detail.php` |
| F8 | `browse_notes` | User → 1.3 | List of own notes | `dashboard.php`, `my_notes.php` |
| F9 | `flip_flashcard` | User → 1.3 | UI action (no DB write) | `flashcards.php` |
| F10 | `rendered_page` | 1.3 → User | HTML view | `note_detail.php` / `flashcards.php` / `dashboard.php` |
| F11 | `start_quiz(note_id)` | User → 1.4 | `GET ?id=` | `quiz.php` |
| F12 | `quiz_answers` | User → 1.4 | POST array of selected option indices | `quiz.php` (form submit) |
| F13 | `score_report` | 1.4 → User | Score/total + per-question feedback | `quiz_result.php` |
| F14 | `delete_request(note_id)` | User → 1.5 | `POST note_id` | `my_notes.php` form → `core/delete_note.php` |
| F15 | `view_history` | User → 1.5 | `GET` page load | `score_history.php` |
| F16 | `contact_form(name, email, phone, message)` | User → 1.6 | Contact payload | `contact.php` form (client-side fetch) |
| F17 | `confirmation` | 1.6 → User | "Message sent" success text | `contact.php` JS response |

### Flows to / from the Gemini AI (Process 1.2)

| # | Flow name | Direction | Carries |
| :--- | :--- | :--- | :--- |
| F18 | `prompt + note_content` | 1.2 → Gemini | JSON request body — system prompt + raw notes |
| F19 | `ai_response` | Gemini → 1.2 | JSON `{ flashcards[], questions[] }` (or fallback to mock if API key missing — see `api_helper.php`) |

### Flows to / from Google Apps Script (Process 1.6)

| # | Flow name | Direction | Carries |
| :--- | :--- | :--- | :--- |
| F20 | `POST contact_form` | 1.6 → Apps Script | JSON `{ name, email, phone number, message }` |
| F21 | `ack` | Apps Script → 1.6 | Text/empty response (Apps Script endpoint) |

### Flows to / from Data Stores

| # | Flow name | Direction | Store | Purpose |
| :--- | :--- | :--- | :--- | :--- |
| F22 | `W: new_user` | 1.1 → D1 | users | Registration insert |
| F23 | `R: verify_credentials` | 1.1 → D1 | users | Login lookup |
| F24 | `W: note_pending` | 1.2 → D2 | study_notes | Insert with `ai_status = 'pending'` |
| F25 | `W: status_update` | 1.2 → D2 | study_notes | Update `ai_status` to `done` or `failed` |
| F26 | `W: generated_flashcards` | 1.2 → D3 | flashcards | Insert one row per term/definition pair (≈ 8 per note) |
| F27 | `W: generated_questions` | 1.2 → D4 | quiz_questions | Insert 10 MCQ rows per note (4 options + correct_index) |
| F28 | `R: notes_list` | 1.3 / 1.5 → D2 | study_notes | SELECT owned by `user_id` |
| F29 | `R: verify_ownership` | 1.4 → D2 | study_notes | `WHERE note_id = ? AND user_id = ?` |
| F30 | `D: note_row (cascade)` | 1.5 → D2 | study_notes | DELETE row — FK cascade clears D3, D4, D5 |
| F31 | `R: flashcards_by_note` | 1.3 → D3 | flashcards | SELECT by `note_id` |
| F32 | `R: questions_for_note` | 1.4 → D4 | quiz_questions | SELECT by `note_id` |
| F33 | `W: attempt_row` | 1.4 → D5 | quiz_attempts | INSERT `(user_id, note_id, score, total)` |
| F34 | `R: attempts_list` | 1.5 → D5 | quiz_attempts | SELECT for `score_history.php` |

---

## ✅ How to verify the diagrams match the code

If a flow in this document ever seems wrong, open the file in the rightmost "Source / sink code" column and confirm:

- **Auth** — `register.php`, `login.php`, `core/auth_check.php` (`D1 users` is read/written).
- **Note pipeline** — `core/process_note.php` writes `study_notes` (line 25) → calls `generate_quiz_content` in `core/api_helper.php` (line 37) → inserts `flashcards` (line 53) → inserts `quiz_questions` (line 69) → updates `ai_status` to `done` (line 95).
- **Quiz save** — `core/save_score.php` (line 29) verifies the note belongs to the user, then (line 42) inserts a `quiz_attempts` row.
- **Delete** — `core/delete_note.php` (line 12) `DELETE FROM study_notes WHERE note_id = ? AND user_id = ?` — the FK constraints in `db_schema.sql` cascade to flashcards, quiz_questions, and quiz_attempts.
- **Contact** — `contact.php` (line 168) `fetch(scriptURL, …)` to a Google Apps Script endpoint. No local DB write.

---

## 📦 Splitting this file (optional)

If your project report template asks for one diagram per file, copy this document twice and keep only the relevant section in each:
- `docs/dfd-level-0.md` — keep the **Context Diagram** + the **Data Dictionary** (or just the User-related flows).
- `docs/dfd-level-1.md` — keep the **Decomposition** + the **Data Dictionary** in full.

The diagrams are deliberately self-contained, so splitting does not require editing either diagram.
