# Admin, Link Passwords, and Complaints — Design

**Intent:** Give the URL shortener a single DB-backed admin (login, list/edit/delete links, change link passwords), an optional per-link password gate for visitors, and a public complaint form with tracking. Normal visitors never see the links list.

**Goals:**
- One `admin` account in MariaDB, session login, lockout on repeated failures.
- Admin panel: list all links, edit target URL, delete, set/change/remove a link password, change own password.
- Optional password on link creation; opening a protected link shows a password form first.
- Admin-only access to link lists; individual short links stay publicly openable (password-gated when set).
- Complaint form (phone, email, short link, message) + tracking code lookup; admin sees and updates status.

**Non-goals (YAGNI):** visitor accounts/registration, public or per-user link lists, notifications/email sending, attachments, pagination (cap 200 rows), captcha, multi-admin/RBAC, framework/Composer, RTL/Persian UI (English LTR stays), per-link unlock expiry, audit log.

**Constraints:** local XAMPP only; `root`/empty password stays (documented); PHP 8.5 + MariaDB 10.4; prepared statements everywhere; `password_hash`/`password_verify`; PHP sessions; flat file-per-route style; Fluent 2 UI.

**Approaches considered:** (A) Session auth + one admin row + anonymous creators with optional link password — picked, matches the request exactly. (B) Real accounts with "my links" dashboard — contradicts "users must not see lists". (C) Admin hardcoded in a config file — user asked for DB tables and password management.

**Decisions:**
- **Schema:** `password_hash varchar(255) NULL` added to `amirbaha_urlshort_tb`; `amirbaha_admin_tb` (username unique, password_hash, failed_attempts, locked_until); `amirbaha_complaint_tb` (tracking_code unique, url_id nullable, phone, email, body, status enum new/reviewing/resolved/rejected, timestamps) utf8mb4. No FK on url_id so complaint history survives deletion. Dump stays idempotent (`ADD COLUMN IF NOT EXISTS`, `INSERT IGNORE` seeds).
- **Admin credential:** seeded `admin` with a random 16-char password generated at build time; bcrypt hash committed in the dump; plaintext documented in README and told once in chat. Admin can change it via `admin/password.php`.
- **Structure:** `tools/bootstrap.php` (session boot, CSRF, `h()`, random ids/codes, URL + id validation, flash), `tools/auth.php` (guard, login attempt, logout), `tools/complaint_form.php` (shared form markup), `unlock.php`, `complain.php`, `track.php`, `admin/{login,logout,index,link_edit,complaints,password}.php`; edits to `index.php`, `api.php`, `tools/layout.php`, `tools/fluent.css`, `amirbaha_urlshort_db.sql`, `README.md`.
- **Gate flow:** `index.php?url_id=X` → public link: 302 + click increment; protected: redirect to `unlock.php?url_id=X`; `unlock.php` POST verifies, sets `$_SESSION['unlocked'][$id]`, 302 back; click increments only on the final 302. Unknown/invalid id → same 404.
- **Tracking lookup:** tracking code **plus** matching email (privacy: complaint contains phone/email/body; a leaked code alone is not enough).
- **Security:** CSRF token on every POST except the unauthenticated create endpoint; `session_regenerate_id(true)` on login/unlock; generic login errors + DB lockout (5 fails → 15 min); link-password throttle in session (5 / 15 min); all output escaped; delete/edit only via POST + confirm; `Referrer-Policy: no-referrer` on track; `X-Frame-Options: DENY` on admin.
- **PRG** for all mutations (login, unlock, complaint, delete, edit, status, password change); `api.php` keeps its existing direct success render.

**Risks:** seeded admin password is in the repo until changed (banner prompts change); link-password throttling is session-scoped and bypassable; sessions are shared across `localhost`; timestamps are server-local.
