# Link Shorter Fix — Design

**Intent:** The app currently fatals on XAMPP (`Unknown database 'amirbaha_linkshorter_db'`). Make it work locally, safely, with the smallest in-place change.

**Goals:** DB name consistent code↔dump; no SQL injection; server-side 302 redirect before any output; 404 for unknown ids; only http/https URLs stored; short-link base derived from the actual request path; working click counter.

**Non-goals:** Public deployment hardening (real credentials, HTTPS), clean URLs, ads (`show_ads` stays unused), aliases/expiry/auth/admin, PDO/framework migration.

**Approaches considered:** (A) Harden in place — picked: smallest diff closing every known hole. (B) PDO + repository + config — rejected: new abstraction for 3 queries. (C) A + `.htaccess` clean URLs — deferred: orthogonal, adds Apache config risk.

**Decisions (builder's calls, approved by user):**
- Canonical DB `amirbaha_urlshort_db` (dump's name; one line changes in `SQLHelper.php:11`).
- `SQLHelper` keeps its shape; raw `sendQuery()` deleted, one prepared method added.
- `index.php`: lookup before output, `header('Location:',302)`, click increment via prepared UPDATE, 404 otherwise.
- `api.php`: scheme allowlist http/https, insert-retry on duplicate PK (no pre-SELECT race), result page with clickable link built from `$_SERVER`, no `alert()`.
- IDs via `random_int()` (same alphabet/length as before, same function signature).
- Local-only assumption: `root`/empty password stays; not for public hosting.

**Risks:** Renaming DB orphans any other live DB of the old name (none exists locally — verified). Importing dump twice hits duplicate-PK (import once).
