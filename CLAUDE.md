# CLAUDE.md — AI Study Notes & Quiz Generator

> Reference file for Claude Code / Claude CLI sessions working on this project.
> Read this first. Skim, don't reload on every message.

## Stack
- **Backend:** PHP 8 + MySQL (mysqli). Runs on **XAMPP** (Apache, `C:\xampp\htdocs\karan`).
- **DB layer:** raw mysqli via helpers in `core/db_helpers.php` (`db_prepare`, `db_fetch_all`, `db_fetch_one`, `db_fetch_scalar`, `db_execute`, `db_execute_insert`). Always use these — never `$conn->prepare(...)` directly.
- **Auth:** sessions (`core/auth_check.php` for users, `core/admin_auth.php` for admins). Role is `user` or `admin` (column `users.role`).
- **AI:** Google Gemini via `core/api_helper.php`.
- **Frontend:** plain PHP templates + `assets/css/style.css`. Admin uses its own dark theme at `admin/assets/admin.css`.

## Project layout
```
/                       Public pages (dashboard, my_notes, quiz, …)
/admin/                 Admin panel (index, users, notes, quiz_attempts)
/core/                  Backend logic + auth + AI + admin actions
/config/                db.php (creates DB if missing), config.php (creds)
/components/            Shared navbar, background
/assets/                css/js/img for the user-facing app
/docs/                  Markdown docs (database.md, requirement.md, dfd.md)
db_schema.sql           Schema bootstrapper (auto-run by config/db.php on missing tables)
```

## Default admin login
- Email: **viraj@gmail.com**
- Password: **admin123**
- Set automatically on every request by `config/db.php` (upserts the row + password + role).

## Conventions
- **No frameworks.** Plain PHP. No Composer deps. Keep it that way.
- **No raw `prepare()` / `query()` outside `db_helpers.php`** — use `db_*` helpers.
- **All output uses `htmlspecialchars()`.** No exceptions for user-supplied strings.
- **Redirect after POST.** Standard PRG pattern.
- **CSRF:** admin actions go through `core/admin_actions.php` and require `$_SESSION['csrf']`. Token is minted on first admin page load.

## Theme — Admin
Warm Coffee palette in `admin/assets/admin.css`:
- Background `#1A1614`, cards `#241F1C`, elevated `#2E2824`
- Primary `#C45C3E` (vintage rosewood / terracotta), hover `#A84A2F`
- Secondary `#DDD5CD`, accent `#EACEAA` (champagne)
- Text primary `#F5F0E8`, secondary `#A89F94`
- Borders `#3A322C`, success `#677D6A`, danger `#C41E1E`, warning `#D39858`

## Database tables
`users`, `study_notes`, `flashcards`, `quiz_questions`, `quiz_attempts`. See `db_schema.sql` and `docs/database.md`.

## Common tasks
| Want to… | Edit |
|---|---|
| Change admin email/password | `config/db.php` (the `$default_admin_*` block) |
| Add a new admin page | `admin/*.php` + link in `admin/components/sidebar.php` |
| Add a new admin mutation | Add a `case` in `core/admin_actions.php` |
| Change theme colors | `admin/assets/admin.css` `:root` block |
| Tweak user navbar | `components/navbar.php` |

## Things to avoid
- Don't add Composer / npm / build steps. Project is pure PHP/CSS/JS.
- Don't bypass `db_*` helpers — they handle the "Call to … on bool" crash class.
- Don't use Tailwind / Bootstrap. CSS is hand-rolled with CSS variables.
- Don't disable `mysqli_report(MYSQLI_REPORT_OFF)` — it's there on purpose.
