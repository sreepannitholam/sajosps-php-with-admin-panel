# SAJOSPS – PHP / MySQL edition

A PHP 7.4+ (PDO + MySQL/MariaDB) rebuild of the static **South Asian Journal of Socio-Political Studies** website (`sajospsglobal`), with a database-driven public site and a secure admin panel for managing journal issues.

> ⚠️ **Security notice – read before deploying.** While converting the old site, several malicious files were found in the original `sajosps/` folder (web shells, an obfuscated backdoor, SEO-spam scripts and spam redirect pages, plus a malicious `.htaccess` rewrite rule). None of them were copied into this app. See [Security clean-up](#security-clean-up-for-the-old-site) below; the live server should be treated as compromised.

---

## 1. Requirements

* PHP **7.4 or newer** (tested on 7.4.29; 8.x compatible) with `pdo_mysql`, `mbstring`, `fileinfo`
* MySQL 5.7+ or MariaDB 10.3+ (tested on MariaDB 10.4)
* Apache with `mod_rewrite` (XAMPP has it enabled). Optional: `mod_headers`, `mod_expires`, `mod_deflate`

## 2. Folder structure

```
sajosps_php/
├── index.php                 Public front controller (routing, old *.html redirects)
├── .htaccess                 Clean URLs + hardening
├── admin/                    Admin panel (login, dashboard, journals, articles, submissions, account)
├── includes/                 Shared code – NOT web-accessible
│   ├── bootstrap.php           session, security headers, error handling
│   ├── config.php              settings (override in config.local.php / env vars)
│   ├── db.php                  PDO connection + helpers (prepared statements only)
│   ├── auth.php                session login, throttling, guards
│   ├── csrf.php                CSRF tokens
│   ├── header.php / footer.php public layout partials
│   ├── admin_header.php / admin_footer.php
│   ├── journals.php            journal/article queries (public = published only)
│   ├── upload.php              safe PDF / image uploads
│   └── submissions.php         public form helpers
├── pages/                    Public page templates – NOT web-accessible
├── assets/                   css, js, Font Awesome (from the original site)
├── media/                    images/ and issues/ copied from the original site (covers, PDFs)
├── uploads/                  files uploaded in the admin (script execution disabled)
└── database/
    ├── schema.sql              tables
    ├── seed.sql                22 issues + 452 articles parsed from the old HTML, default admin
    └── tools/build_seed.php    regenerates seed.sql from the old HTML (CLI only)
```

## 3. Local setup (XAMPP)

1. Make sure the folder is at `C:\xampp\htdocs\sajosps\sajosps_php` (or copy it anywhere under `htdocs`).
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Create the database and import the SQL files – either in **phpMyAdmin** (`http://localhost/phpmyadmin` → *New* → name `sajosps`, collation `utf8mb4_unicode_ci` → *Import* `database/schema.sql`, then `database/seed.sql`) or from a terminal:

   ```bash
   C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE sajosps CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   C:\xampp\mysql\bin\mysql -u root sajosps < database/schema.sql
   C:\xampp\mysql\bin\mysql -u root --default-character-set=utf8mb4 sajosps < database/seed.sql
   ```

   > `schema.sql` **drops and recreates** the tables. `seed.sql` is meant for a fresh database – do not re-import it on a live site.

4. Database credentials default to XAMPP's (`root`, empty password, database `sajosps`). To change them, create `includes/config.local.php`:

   ```php
   <?php
   return [
       'db' => ['host' => 'localhost', 'name' => 'sajosps', 'user' => 'sajosps_user', 'pass' => 'a-strong-password'],
       // 'base_path'   => '/sajosps_php',  // only if auto-detection fails
       // 'pretty_urls' => false,           // if mod_rewrite is unavailable
   ];
   ```

   Environment variables also work: `SAJOSPS_DB_HOST`, `SAJOSPS_DB_PORT`, `SAJOSPS_DB_NAME`, `SAJOSPS_DB_USER`, `SAJOSPS_DB_PASS`, `SAJOSPS_BASE_PATH`, `SAJOSPS_PRETTY_URLS`, `SAJOSPS_DEBUG=1`.

5. Open **http://localhost/sajosps/sajosps_php/** for the site and **http://localhost/sajosps/sajosps_php/admin/** for the admin panel.

*Quick alternative without Apache:* `php -S localhost:8000 index.php` from inside `sajosps_php/` (the front controller also acts as the dev-server router).

## 4. Default admin login – change it immediately

| Username | Password        |
|----------|-----------------|
| `admin`  | `ChangeMe@2026` |

The account is flagged `must_change_password`, so the first login goes straight to **My account** and nothing else in the admin works until a new password (≥ 10 characters, letters + numbers) is set. Update the placeholder email `admin@sajospsglobal.local` there too.

To generate a seed with a different initial password: `php database/tools/build_seed.php .. "YourInitialPassword"`.

## 5. URLs and Apache rewrite rules

| New URL | Old static page |
|---|---|
| `/` | `index.html` |
| `/current` (latest published issue) | `current.html` |
| `/issues` (archive – search, year, period filters, pagination) | `issues.html` |
| `/issues/jan-2026`, `/issues/dec-2025`, … | `jan-2026.html`, `dec-2025.html`, … |
| `/about`, `/about-editor`, `/editorial-board`, `/editorial-advisory-board`, `/study-sajosps` | `about.html`, `about-editor.html`, `editorial-board.html`, `editorial-adv--board.html`, `study-sajosps.html` |
| `/book-review`, `/order-form`, `/subscription-rates`, `/contact` | `bookreview.html`, `orderform.html`, `rate.html`, `contact.html` |

Every old `*.html` address (including broken ones like `june-2017.html`) answers with a **301 redirect** to its new URL, so existing links and search-engine results keep working.

The root `.htaccess`:

```apache
RewriteEngine On
# RewriteBase /sajosps_php/                     # uncomment if clean URLs 404 in a sub-folder
RewriteRule ^(includes|pages|database)(/|$) - [F,L]   # internal folders are forbidden
RewriteRule (^|/)\.(?!well-known/) - [F,L]            # dot-files are forbidden
RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]                                   # real files/folders served as-is
RewriteRule ^ index.php [L,QSA]                       # everything else → front controller
```

It also denies `*.sql, *.md, *.log, *.bak, *.zip …`, and `uploads/.htaccess` disables PHP/CGI execution and only serves `jpg/png/webp/pdf`. If your host does not allow `.htaccess` overrides, copy these rules into the vhost (`AllowOverride All` is needed for XAMPP's default config). Without `mod_rewrite`, set `'pretty_urls' => false` and URLs become `index.php?r=issues/jan-2026`.

To move the site to the domain root in production, upload the **contents** of `sajosps_php/` to `public_html/` (base path is auto-detected) and uncomment the HTTPS redirect in `.htaccess`.

## 6. Admin panel

* **Dashboard** – totals (journals, published, unpublished/draft, articles, new submissions) and a journals table (cover, title, issue period, volume/no., publication date, status badge, PDF/link, actions) with search, status/period/year filters and pagination.
* **Add / Edit journal** – period + year (issue period label such as “Jan - June 2026” and URL code `jan-2026` are generated), volume, number, date, summary, status, cover image upload with preview, PDF upload or external link. Validation messages per field; duplicates (same code or period) are rejected.
* **Publish / Unpublish** – one click from the table. Unpublished issues return 404 on the public site and are hidden from menus, archive and search.
* **Delete** – confirmation modal; the server also refuses deletion unless the modal was confirmed. Deleting removes the issue's articles and its uploaded files (files under `media/` from the old site are never deleted).
* **Articles** – per-issue table of contents (title, authors, abstract, pages, order).
* **Submissions** – contact messages, online order requests and newsletter sign-ups from the public site; mark new/read/archived, reply, delete.
* **My account** – change email/password. **Logout** button in the top bar (POST + CSRF).

## 7. Security measures

* PDO with real prepared statements everywhere; all output escaped with `htmlspecialchars`.
* Passwords stored with `password_hash()` (bcrypt), automatic rehash, forced change of the default password.
* Session cookie `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, strict mode, ID regenerated on login, 30-minute idle timeout.
* CSRF token on every form (admin and public); logout and all state changes are POST-only.
* Login throttling: 5 failures per 15 minutes per IP/username.
* Uploads: type detected from file contents (finfo), images verified, PDFs checked for `%PDF-`, size limits, random file names, no script execution in `uploads/`.
* Security headers: Content-Security-Policy (no inline scripts), X-Frame-Options, nosniff, Referrer-Policy, HSTS on HTTPS.
* Public forms: honeypot field and per-session rate limit.
* Errors are logged, never shown to visitors (set `SAJOSPS_DEBUG=1` locally to see them).

## 8. Security clean-up for the old site

These files in the original `sajosps/` folder are **malicious** and were deliberately not migrated. Delete them from the server, then change all hosting/FTP/cPanel/database passwords and check other sites on the same account:

| File | What it is |
|---|---|
| `js/unzip.php` | Web shell (“unzip file by ahwak2000”) with file upload / server info |
| `css/module-settings.php` | Obfuscated (XOR-encoded) PHP backdoor |
| `css/1borifs.php`, `css/2onlroai.php` | SEO-spam scrapers (Google Images by `?jser=` keyword) |
| `css/p_Phacelia_demicaponier.html`, `css/W_invalidcy_Melicent.html`, `css/Y_stower_entangle.html`, `calendar/nonreigning_needily.html` | “ok file uploaded” pages redirecting visitors to spam/dating sites |
| `.htaccess` (old) | Rewrites everything to a non-existent `index.php` and contains a spam rule (`…--g([0-9]+)-(monogynist)…`) |
| `js/ini_mod_x.php`, `issues/ini_mod_x.php`, `css/test.txt`, `css/dgsge.zip`, `default.php(.bak)`, `.ftpquota` | Empty markers / upload test files / leftovers – remove |

Also review `sajosps.zip` (76 MB) in the web root – it is publicly downloadable and may be a backup containing the same malware.

## 9. Regenerating the seed from the old HTML

```bash
php database/tools/build_seed.php            # reads ../*.html, writes database/seed.sql
php database/tools/build_seed.php /path/to/old/site "InitialAdminPassword"
```

The script prints a summary and a list of items that need manual review.
