Link shortener source example<br><br>
نمونه سورس کوتاه کننده لینک

Setup: import `amirbaha_urlshort_db.sql` in phpMyAdmin once for a fresh install (creates `amirbaha_urlshort_db`).
Existing installs: run `migrations/20261206_admin_complaints_password.sql` once instead.
Then open http://localhost/www/linkshorter/ in your browser (requires XAMPP Apache + MariaDB running, root/empty password).

Admin: http://localhost/www/linkshorter/admin/login.php — username `admin`, password `!p7YvPkhVkhCGgqt`. Change it after the first login (Admin > Password).
The admin panel lists, edits and deletes links and manages per-link passwords; visitors never see a list of links.

Link passwords: optionally set a password (6-72 characters) when creating a link, or later from the admin panel. A protected short link asks for the password first; a click is only counted after the correct password.
Short links have the form `http://localhost/www/linkshorter/<url_id>` (no query string). This needs Apache `mod_rewrite` and `AllowOverride All` for the folder; the rules live in `.htaccess`. The old `?url_id=` form still works.
Complaints: open "Report a link" from the home page to report a link. Each complaint gets a 10-character tracking code; status can be checked at `/track.php` with the code plus the same email.

Warning: this is a local-only example — plain HTTP, `root` with an empty MySQL password, and a default admin password committed in the repo. Do not deploy it to the internet as-is.
