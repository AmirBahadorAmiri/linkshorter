# Admin, Link Passwords, Complaints — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:subagent-driven-development or superpowers:executing-plans.

**Goal:** DB-backed admin panel, optional per-link password gate, complaint form with tracking.

**Architecture:** Flat file-per-route PHP; one `tools/bootstrap.php` for session/CSRF/escaping/validation helpers; `tools/auth.php` for the admin guard and login; shared `tools/complaint_form.php`; `admin/` folder for protected pages; Fluent 2 tokens reused.

**Spec:** `docs/superpowers/specs/2026-12-06-admin-auth-complaints-design.md`

## Constraints
- Local XAMPP only; prepared statements; password_hash/verify; escaped output.
- No public link list; only admin sees it.
- CSRF on every POST except `api.php` create and public lookups.
- Click counter increments only on the successful redirect.

## Tasks
1. **Schema/migration** — applied: `amirbaha_admin_tb`, `amirbaha_complaint_tb`, `password_hash` on links; dump made re-runnable. ✔
2. **tools/bootstrap.php** — session_boot, h, CSRF, flash, random_strings/random_code, normalize_http_url, is_valid_url_id, short_link_url.
3. **tools/auth.php** — admin_logged_in, require_admin, attempt_admin_login (generic errors + 5/15min lockout + dummy-hash timing), admin_logout.
4. **tools/complaint_form.php** — one form markup used by home and error re-render.
5. **tools/layout.php + fluent.css** — `render_page(...,$pageClass)`, `render_admin_page()` with nav/logout, table/badge/nav/textarea/select/wide additions.
6. **index.php** — optional password field; gate redirect to `unlock.php`; complaint section; admin link.
7. **api.php** — optional `link_password` (6–72), shared URL validation.
8. **unlock.php** — password form, session throttle 5/15min, regenerate id, store unlock as sha256 of hash.
9. **complain.php / track.php** — validation, 10-char code retry, status via code+email, `Referrer-Policy: no-referrer`.
10. **admin/** — login, logout, list/delete, edit URL + password, complaints + status, own password change.
11. **README** — setup, admin credentials + change note, local-only warning.
12. **Verification** — live curl matrix (auth, CSRF, gate, clicks, edit/delete, complaints, XSS), cleanup of test rows.

## Acceptance
- Non-admin cannot list links or complaints; no session → login page only.
- Gate: no target/hash in HTML; wrong password no click; correct → 302 + click.
- Admin CRUD works; CSRF-less POST → 400.
- Tracking requires matching code+email; deleted link shows "(link deleted)".
- XSS payloads escaped in all views.
