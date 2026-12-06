# Link Shorter Fix Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the URL shortener work and be safe on local XAMPP: consistent DB, prepared statements, server-side 302 redirect, valid short links.

**Architecture:** Keep the flat 3-file PHP structure and `SQLHelper` shape; replace raw queries with one prepared method; move redirect logic above all output; validate at the POST/GET boundaries.

**Tech Stack:** PHP 8.x + mysqli (prepared statements), MariaDB (XAMPP), Bootstrap 5.3.5 CSS only.

**Spec:** `docs/superpowers/specs/2026-12-06-linkshorter-fix-design.md`

## Global Constraints

- Local XAMPP only: hardcoded `root` / empty password stays; never deploy publicly as-is.
- No new files/folders in app code, no PDO, no `.htaccess`, no framework.
- Canonical DB name is exactly `amirbaha_urlshort_db`; table `amirbaha_urlshort_tb`.
- Redirect must be `302` (not 301) so browsers don't cache past the click counter.
- Only `http`/`https` target URLs may be stored.

## Review Focus

- `?url_id=' OR '1'='1` — expect 404, no redirect to a seed row, table intact.
- POST `javascript:alert(1)` — expect rejection, no row inserted.
- POST URL containing `'` (e.g. `https://example.com/a'b`) — expect stored literally, table intact.
- Unknown id `zzzzzzzz` — expect 404, no fatal, no blank page.
- Generated short link under subdir `/www/linkshorter/` — expect `http://localhost/www/linkshorter/?url_id=XXXXXXXX`, not the old `web/link_shorter` path.

---

### Task 1: DB name + self-contained dump + import

**Files:**
- Modify: `tools/SQLHelper.php:11` — `amirbaha_linkshorter_db` → `amirbaha_urlshort_db`
- Modify: `amirbaha_urlshort_db.sql` — add `CREATE DATABASE IF NOT EXISTS amirbaha_urlshort_db;` + `USE amirbaha_urlshort_db;` before `CREATE TABLE`; `CREATE TABLE IF NOT EXISTS`; delete junk row `('', '', 0, 0)`

**Interfaces:**
- Produces: DB `amirbaha_urlshort_db`, table `amirbaha_urlshort_tb` with the 4 seed rows (`amirbaha`, `newbaby2`, `qq123412`, `qq123413`).

- [ ] **Step 1: Run the failing check**
  `curl.exe -s -i "http://localhost/www/linkshorter/?url_id=amirbaha"` → currently Fatal `Unknown database`.
- [ ] **Step 2: Apply the two edits above**
- [ ] **Step 3: Import once**
  Run: `cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root < amirbaha_urlshort_db.sql'`
  Then verify: `mysql -u root -e "SELECT url_id FROM amirbaha_urlshort_db.amirbaha_urlshort_tb;"` lists 4 rows.
- [ ] **Step 4: Re-run Step 1** → no longer `Unknown database`.

### Task 2: `SQLHelper` prepared method (replaces raw queries)

**Files:**
- Modify: `tools/SQLHelper.php`

**Interfaces:**
- Produces: `public function queryPrepared(string $sql, string $types, array $params)` — executes a prepared statement, returns `mysqli_result` for SELECT, `true` for successful writes, `false` on failure. `sendQuery()` is deleted (its only callers are rewritten in Tasks 3–4). Constructor, getters unchanged.

- [ ] **Step 1: Implement** — `prepare()` → `bind_param($types, ...$params)` → `execute()` → return `get_result()` if not `false`, else `true`; `false` if prepare/execute fails.
- [ ] **Step 2:** `php -l tools/SQLHelper.php` → no syntax errors.

### Task 3: `index.php` server-side redirect

**Files:**
- Modify: `index.php` (whole file restructure)

**Interfaces:**
- Consumes: `SQLHelper::queryPrepared()` (Task 2).
- Produces: form page when no `url_id`; `302 Location: <url_text>` + click increment when found; `404` plain message when id fails `/^[A-Za-z0-9]{1,8}$/` or is not found.

- [ ] **Step 1: Restructure** — PHP lookup block at the very top (before any HTML, add `<!DOCTYPE html>`), prepared SELECT, prepared `UPDATE ... SET click_number = click_number + 1`, `header('Location: ' . $url_text, true, 302); exit;`. Delete the old bottom JS block. Form HTML otherwise unchanged.
- [ ] **Step 2: Verify**
  `curl.exe -s -i "http://localhost/www/linkshorter/?url_id=amirbaha"` → `302`, `Location: https://google.com`, no HTML body; `SELECT click_number` incremented by 1.
  `curl.exe -s -i "http://localhost/www/linkshorter/?url_id=zzzzzzzz"` → `404`.
  `curl.exe -s -i "http://localhost/www/linkshorter/?url_id=' OR '1'='1"` → `404`, no `Location`.

### Task 4: `api.php` validation + correct short link

**Files:**
- Modify: `api.php` (whole file)

**Interfaces:**
- Consumes: `SQLHelper::queryPrepared()` (Task 2).
- Produces: on valid POST, an HTML page containing a clickable short link `scheme://HTTP_HOST + dirname(SCRIPT_NAME) + /?url_id=<id>`; on invalid POST, an error page and NO insert. `random_strings(8)` keeps its signature; body uses `random_int()` over `0-9A-Za-z`.

- [ ] **Step 1: Rewrite** — trim input; if no scheme, prepend `https://`; require `parse_url` scheme in {`http`,`https`} + non-empty host + length ≤ 2048, else error page. Insert with retry (up to 5, catch duplicate-PK `mysqli_sql_exception`, regenerate id; no pre-SELECT). Build base from `$_SERVER['HTTP_HOST']` + trimmed `dirname($_SERVER['SCRIPT_NAME'])`; escape output with `htmlspecialchars`. No `alert()`.
- [ ] **Step 2: Verify**
  `curl.exe -s -X POST -d "url_text=https://example.com" http://localhost/www/linkshorter/api.php` → page contains `http://localhost/www/linkshorter/?url_id=` + 8 chars; GET that URL → `302 Location: https://example.com`.
  `curl.exe -s -X POST -d "url_text=javascript:alert(1)" .../api.php` → error, row count unchanged.

### Task 5: README setup lines

**Files:**
- Modify: `README.md` — append 2–3 lines: import `amirbaha_urlshort_db.sql` in phpMyAdmin once, open `http://localhost/www/linkshorter/`.

- [ ] **Step 1:** Append lines. Done.

### Task 6: Full live verification (manual, no framework)

- [ ] Home page 200 with form; round trip create→302 (Task 4); seed redirect + click (Task 3); unknown 404; injection probes (Review Focus) leave table intact: `SELECT COUNT(*)` still ≥ 4 afterwards.
