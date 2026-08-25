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

## Project layout

```
/                       Public pages (dashboard, my_notes, quiz, …)
/admin/                 Admin panel (index, users, notes, quiz_attempts, feedback, ai_logs, settings)
/core/                  Backend logic + auth + AI + admin actions + db helpers
/config/                db.php (creates DB if missing), config.php (DB creds + Gemini config)
/components/            Shared navbar, admin navbar, background
/assets/                css/js/img for the user-facing app
/admin/assets/          Dark-theme admin CSS + img
/docs/                  Markdown docs (database.md, requirement.md, dfd.md, CONTEXT.md)
db_schema.sql           Schema bootstrapper (auto-run by config/db.php on missing tables)
```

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
