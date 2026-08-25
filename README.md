# AI Study Notes & Quiz Generator

Plain-PHP study platform that turns lecture notes into **AI-generated flashcards and multiple-choice quizzes** via the Google Gemini API. Ships with a full admin panel, role-based auth, and a zero-dependency local mock fallback so the app stays usable even without an API key.

---

## Features

### User side
- Submit lecture notes (free-text) → AI generates **8 flashcards** + **10 MCQs**.
- 3D-flip flashcard viewer with shuffle and progress tracking.
- Timed quiz runner with live feedback, score animation (SVG ring), and per-attempt history.
- Score history with filters and best/average stats.
- Contact form (feeds the admin feedback queue).

### Admin side (`/admin/`)
- Warm-coffee dark theme, sidebar layout, CSRF-protected mutations.
- Manage users (promote/demote, delete), notes, quizzes, attempts, flashcards.
- Review contact-form feedback (Pending → Reviewed).
- AI logs and settings pages.

---

## Tech stack

- **Backend:** PHP 8 + MySQL/MariaDB (mysqli, raw queries via safe helpers in `core/db_helpers.php`).
- **Auth:** PHP sessions, bcrypt-hashed passwords, role column on `users`.
- **AI:** Google Gemini (`gemini-flash-latest`) via cURL in `core/api_helper.php`.
- **Frontend:** hand-rolled PHP templates + plain CSS (`assets/css/style.css`, `admin/assets/admin.css`). No frameworks, no build step, no Composer, no npm.
- **DB schema:** auto-bootstrapped from `db_schema.sql` on first request by `config/db.php`.

---

## Quick start (XAMPP / Windows)

1. Drop the project into `C:\xampp\htdocs\karan` (or any folder under `htdocs`).
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Open `http://localhost/karan/` — the database, tables, and default admin user are created automatically on first load.
4. Sign up as a regular user, or log in with the seeded admin (see below).

### Default admin (auto-seeded on every request by `config/db.php`)

- Email: `viraj@gmail.com`
- Password: `admin123`
- Admin panel: <http://localhost/karan/admin/>

> Change the password after first login. The seeding block is at the bottom of `config/db.php` — edit the `$default_admin_*` constants to change the seeded credentials.

### Gemini API key (optional)

Without a key the app still works — flashcards and quizzes fall back to a local mock generator. To enable real AI generation:

1. Get a free key at <https://aistudio.google.com/app/apikey>.
2. Create `config/config.local.php` (this file is gitignored):
   ```php
   <?php
   define('GEMINI_API_KEY', 'AIzaSyB...your-key-here');
   ```
3. Reload any page — `core/api_helper.php` picks up the key automatically.

A committed template lives at `config/config.local.example.php`.

---

## Project layout & folder structure

```
study-mate/
├── admin/                      # Admin Dashboard & Panels
│   ├── assets/                 # Admin Panel Assets
│   │   ├── img/                # UI Screenshots & Assets (1.png - 12.png)
│   │   └── admin.css           # Dark-theme Stylesheet for Admin Interface
│   ├── components/             # Admin Panel Subcomponents
│   │   ├── folder_view.php     # Shared folder/tree structures viewer
│   │   └── sidebar.php         # Dark-theme Admin Sidebar Navigation
│   ├── ai_logs.php             # Monitor AI API Generation Logs
│   ├── feedback.php            # View and Action Contact Form Feedback
│   ├── flashcards.php          # Manage AI-generated Flashcards
│   ├── index.php               # Admin Dashboard (Overview & Quick Stats)
│   ├── login.php               # Secure Admin Panel Login
│   ├── notes.php               # Manage User-submitted Notes & Core Content
│   ├── quiz_attempts.php       # Monitor Quiz Attempts & User Scores
│   ├── quizzes.php             # View & Edit Generated Quizzes
│   ├── settings.php            # Manage Platform & Prompt Settings
│   └── users.php               # User Management (Promote, Demote, Delete)
├── assets/                     # User-facing Frontend Assets
│   ├── css/
│   │   └── style.css           # Main stylesheet for the client-facing application
│   ├── img/
│   │   └── logo.png            # Platform Logo
│   └── js/
│       └── theme.js            # Theme switcher and active nav styling logic
├── components/                 # Shared User Interface Components
│   ├── admin_navbar.php        # Admin Header Navigation Bar
│   ├── background.php          # Animated background design container
│   └── navbar.php              # Main Header Navigation Bar
├── config/                     # Configuration Files
│   ├── config.local.example.php  # Example template for local environment config
│   ├── config.local.php        # Gitignored local configuration (stores Gemini API Key)
│   ├── config.php              # General app constants & database credentials
│   └── db.php                  # Safe database connection & auto-migration bootstrapper
├── core/                       # Core Backend Services & Operations
│   ├── admin_actions.php       # CSRF-protected admin action handler (CRUD operations)
│   ├── admin_auth.php          # Middleware to verify admin login status
│   ├── admin_check.php         # Short utility to enforce admin privileges
│   ├── api_helper.php          # Gemini API Integrator (with smart local Mock generator fallback)
│   ├── auth_check.php          # Basic user authentication checker
│   ├── db_helpers.php          # Safe mysqli query/mutation wrapper helpers
│   ├── delete_note.php         # Controller to handle deletion of a study note
│   ├── process_note.php        # Handles user text submit and triggers Gemini/Mock generator
│   ├── save_feedback.php       # Stores contact form submissions safely in db
│   ├── save_score.php          # Records quiz attempts and updates performance
│   └── update_nav.php          # Custom theme configuration saving helper
├── docs/                       # Technical Documentation & Diagrams
│   ├── CONTEXT.md              # Handover context & background
│   ├── database.md             # Database schema details & tables reference
│   ├── dfd.md                  # Data Flow Diagrams (Level 0 and 1 via Mermaid)
│   └── requirement.md          # Original feature list and requirements
├── CLAUDE.md                   # Claude developer command cheat sheet
├── GEMINI.md                   # Gemini developer rules (graphify rules)
├── db_schema.sql               # Clean MariaDB/MySQL database schema template
├── contact.php                 # Client-side feedback form
├── dashboard.php               # Client landing dashboard showing overall progress
├── flashcards.php              # Interactive card flip study panel
├── index.php                   # Application entrypoint (redirects to login/dashboard)
├── login.php                   # User login interface
├── logout.php                  # Destroys session and logs user out
├── my_notes.php                # Overview of user's notes, flashcard counts, and quiz links
├── note_detail.php             # Detail view for study notes (flashcards & quiz options)
├── quiz.php                    # Interactive timed quiz runner interface
├── quiz_result.php             # Visual quiz statistics & correction screen
├── register.php                # User registration interface
├── score_history.php           # Personal performance history list
└── submit_notes.php            # Upload / paste freeform notes to generate materials
```

### Important Files Description

* **`config/db.php`**: The entrypoint connection manager. It auto-detects if the database or required tables are missing and runs the schema definitions in `db_schema.sql` automatically, making local XAMPP setup completely zero-config. It also seeds a default administrator on startup.
* **`config/config.php` & `config/config.local.php`**: Configuration parameters. The main configuration defines standard DB settings, while API keys or secret overrides are read from `config.local.php` (which is kept out of source control for security).
* **`core/db_helpers.php`**: Security layer. It wraps all raw `mysqli` interactions into safe prepared statement wrappers (`db_execute`, `db_fetch_all`, etc.), ensuring SQL injection vulnerability protection across the entire site.
* **`core/api_helper.php`**: The AI core. Sends structured prompts to the Google Gemini API to return clean JSON formats for quizzes and flashcards. If `GEMINI_API_KEY` is not defined or is empty, it dynamically falls back to an offline mock generator that extracts keywords and constructs readable content so the site remains fully testable offline.
* **`core/admin_actions.php`**: Security handler for administrators. It processes all administrative additions, updates, promotions, and deletions using a state-management routing controller protected by CSRF tokens.
* **`db_schema.sql`**: The blueprint file defining tables for `users`, `study_notes`, `flashcards`, `quizzes`, `quiz_questions`, `quiz_attempts`, `quiz_answers`, and `feedbacks`.


---

## Documentation

- [`docs/database.md`](docs/database.md) — full schema reference, ER diagram, table counts.
- [`docs/requirement.md`](docs/requirement.md) — original feature requirements.
- [`docs/dfd.md`](docs/dfd.md) — Data Flow Diagrams (Level 0 / Level 1, Mermaid).
- [`docs/CONTEXT.md`](docs/CONTEXT.md) — handover notes from initial build.
- [`CLAUDE.md`](CLAUDE.md) — project instructions for AI coding sessions.

---

## Conventions

- No frameworks. Plain PHP. Keep it that way.
- No raw `prepare()` / `query()` outside `core/db_helpers.php` — use `db_prepare`, `db_fetch_all`, `db_fetch_one`, `db_fetch_scalar`, `db_execute`, `db_execute_insert`.
- All output is escaped with `htmlspecialchars()`. No exceptions for user-supplied strings.
- POST → redirect (PRG pattern).
- Admin mutations go through `core/admin_actions.php` and require `$_SESSION['csrf']`.
- DB errors intentionally suppressed via `mysqli_report(MYSQLI_REPORT_OFF)` — the helpers handle the failure paths.

---

## License

Personal project. All rights reserved by the author.
