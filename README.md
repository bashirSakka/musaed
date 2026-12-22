# مساعد (Musaed)

A bilingual (Arabic/English) admin dashboard for tracking charitable aid — managing beneficiaries, the support given to them, and the reasons behind that support.

## Overview

Musaed (مساعد, Arabic for "helper"; formerly Furqan) is a lightweight, framework-free PHP MVC application backed by MySQL. It lets an administrator:

- Add, view, and manage **beneficiaries** (name, phone, notes, whether the beneficiary is a child enrolled in a *kottab*/Quran school, etc.)
- Record **support** given to beneficiaries (type, amount, date, and the source it came from)
- Maintain a list of **support reasons**
- Filter and search beneficiaries by reason, support type, source, or a date range (a month, a year, or any two dates)
- Download the reports and donations lists as CSV, Excel, or a printable page saved as PDF
- Download a backup of the whole database and restore one (Settings > Backups, Super admins only)
- Correct or delete support records, archive beneficiaries, and restore either one
- Link parents and children, see totals per support type, and see who changed what
- Switch the UI language between Arabic (default, RTL) and English (LTR)

## Tech Stack

- **Backend:** Plain PHP (no framework) with a hand-rolled front-controller router and a Controller/Model/Views structure
- **Database:** MySQL, accessed via PDO (default database name: `furqan`)
- **Frontend:** Bootstrap 5, Bootstrap Icons, Popper.js (vendored under `node_modules/`, no build step — loaded directly via relative paths)
- **i18n:** Custom `__()` translator with `Lang/en.php` and `Lang/ar.php` dictionaries

## Project Structure

```
Furqan1/
├── index.php              # Front controller / router
├── .htaccess               # Rewrite rules (routes non-file requests to index.php)
├── LOGO.jpg                 # Old Furqan logo, no longer used
├── Controller/
│   ├── BeneficiaryController.php   # CRUD for beneficiaries, pagination, name-dup check
│   ├── SupportController.php       # Add/list support given to beneficiaries
│   ├── ReasonController.php        # CRUD for support reasons
│   ├── SourceController.php        # Sources: who the support came from
│   ├── DeleteController.php        # Archive/delete and restore
│   ├── ChildController.php         # Parent/child links
│   ├── ActivityController.php      # History of changes
│   ├── FilteringController.php     # Filter beneficiaries by reason/support/date
│   ├── MessageController.php       # People picked on the reports page for a WhatsApp message
│   ├── AdminController.php         # Admins and roles (Settings, Super admins only)
│   ├── DonationController.php      # Donations, donors and the balance left
│   ├── ExportController.php        # CSV, Excel and printable downloads of reports and donations
│   ├── BackupController.php        # Database backup and restore (Settings, Super admins only)
│   └── SearchController.php        # AJAX-style beneficiary name search
├── Model/
│   ├── Beneficiary.php
│   ├── Reason.php
│   ├── Source.php
│   ├── Support.php
│   └── SupportRecord.php           # Plain PDO fetch-class models
├── Views/
│   ├── index.php            # Admin dashboard / stats
│   ├── settings.php
│   ├── settings_admins.php  # Admins and Roles tabs of Settings
│   ├── add_beneficiary.php
│   ├── view_beneficiary.php
│   ├── archive.php
│   ├── filtering.php
│   ├── message.php          # One WhatsApp message (sent through wa.me) to the people ticked on the reports page
│   ├── donations.php
│   ├── export.php           # Downloads; format=print is the page saved as PDF
│   └── settings_backups.php # Backups tab of Settings
├── Components/
│   ├── navbar.php           # Main menu, language switch, log out
│   ├── page_head.php        # Shared <head>, stylesheets (right-to-left for Arabic) and scripts
│   ├── person_list.php      # List of people on the dashboard and in search results
│   └── form_parts.php       # Form fields shared by several pages
├── Config/
│   ├── db.php                # PDO MySQL connection
│   ├── permissions.php        # Permissions, what each needs, and the access checks
│   ├── phone.php              # Country codes for the phone field and WhatsApp links
│   ├── lang.php               # Language selection / __() translator
│   ├── date_range.php         # From/to date filters shared by reports, donations and downloads
│   └── global_path.php        # BASE_URL / BASE_PATH constants
├── Lang/
│   ├── en.php                 # English translation strings
│   └── ar.php                  # Arabic translation strings
├── tests/                     # Automated tests: php tests/run.php
└── Assets/                    # css/app.css (shared styles) and js/index.js
```

## Routing

`index.php` is a simple front controller. It maps known URI paths to view files:

| Route | View |
|---|---|
| `/` | `Views/index.php` |
| `/settings` | `Views/settings.php` |
| `/add_beneficiary` | `Views/add_beneficiary.php` |
| `/view_beneficiary` | `Views/view_beneficiary.php` |
| `/filtering` | `Views/filtering.php` |
| `/message` | `Views/message.php` (reached from the reports page with `?ids[]=…`) |
| `/archive` | `Views/archive.php` (archived people, with restore) |
| `/donations` | `Views/donations.php` |
| `/export` | `Views/export.php` (`?report=beneficiaries\|donations&format=csv\|xlsx\|print` plus the page's filters) |
| `/login` | `Views/login.php` (the only page open without signing in) |
| `/logout` | POST only; signs out |

Every route except `/login` requires a signed-in user (see `Config/auth.php`). `.htaccess` also blocks direct requests to internal folders (`Config/`, `Views/`, `Model/`, `.git/`, `database/`, `bin/` ...).

`.htaccess` rewrites non-existent files/directories to `index.php` (no `RewriteBase`, so the app works in any subfolder or at the root of a domain).

## Database

The app connects to a MySQL database via PDO, named `furqan` unless configured otherwise (see `Config/settings.php`). The full schema (keys, foreign keys) is in `database/schema.sql`. Tables:

- `beneficiaries` — full name (may repeat), phone, notes, reason reference, `deleted_at` when archived
- `beneficiary_children` — parent/child links by id, or just the child's name when they have no record
- `support_reason` — reasons support is given
- `supports` — types of support and the unit their amounts are counted in (set it in Settings)
- `support_sources` — who support came from, such as a donor or organization (managed in Settings)
- `beneficiary_supports` — links a beneficiary + support + reason + source (optional) + amount + date given, `deleted_at` when deleted
- `activity_log` — who added, changed, archived or restored what, and when
- `users` — admin accounts (hashed passwords, failed-login lockout), each with one role
- `roles`, `role_permissions` — what each role may do (see [Config/permissions.php](Config/permissions.php))

## Setup (XAMPP)

1. Place the project in `htdocs` (already at `c:\xampp\htdocs\Furqan1`).
2. Create an empty database: `mysql -u root -p -e "CREATE DATABASE furqan CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"`. Load the tables: `mysql -u root -p furqan < database/schema.sql`, then optionally `mysql -u root -p furqan < database/seed.sql` for the default reasons and support types.
   - Already have a `furqan` database? Run `mysql -u root -p furqan < database/migrations/001_add_users.sql` instead to add the `users` table.
   - Updating from a version that had `child_in_kottab`? Back up first (`mysqldump -u root -p furqan > backup.sql`), then run `mysql -u root -p furqan < database/migrations/002_data_flow.sql` once.
   - Updating from a version without support sources? Back up the same way, then run `mysql -u root -p furqan < database/migrations/003_support_sources.sql` once.
   - Updating from a version without roles? Back up the same way, then run `mysql -u root -p furqan < database/migrations/004_roles.sql` once. Every existing admin becomes a Super admin; lower their roles in Settings > Admins afterwards.
   - Updating from a version without donations? Back up the same way, then run `mysql -u root -p furqan < database/migrations/005_donations.sql` once, after `004_roles.sql`. It adds the `donations` table and a phone and notes for each donor (source), and gives Managers the donation permissions and Viewers the right to see donations.
3. Create the first admin account: `php bin/create_user.php admin` (asks for a password, at least 10 characters). It is a Super admin. Run it again with the same username to reset a password, for example if every Super admin is locked out.
   Add the other admins in **Settings > Admins** and give each the role with the least access their work needs.
4. Database credentials default to `root` with no password on `localhost`; override them with the `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` environment variables, or with `Config/config.local.php` (see below).
5. Ensure `.htaccess`/mod_rewrite is enabled in Apache (`AllowOverride All`).
6. Visit `http://localhost/Furqan1/` and sign in.

### Adding a country code to old phone numbers

WhatsApp links only work for numbers with a country code. For numbers saved without one, run this once, with your own code instead of `961`:

1. Preview the changes; nothing is saved: `php bin/add_country_code.php 961`
2. Back up: `mysqldump -u root -p --result-file=../furqan-backup.sql furqan` (this saves it outside the project folder, because it holds personal data)
3. Save: `php bin/add_country_code.php 961 --apply`

Numbers that already have a code are left alone. Unclear ones, such as two numbers in one field, are listed so you can fix them in the app. The old number stays in each person's history.

## Deployment

Needs PHP 8.1+ with `pdo_mysql`, MySQL 8+ or MariaDB 10.4+, and Apache with `.htaccess` and mod_rewrite enabled. `.htaccess` is what keeps `Config/`, `database/` and `.git/` private, so don't use a server that ignores it.

1. Create an empty database in the hosting panel, with any name, and import `database/schema.sql`, then optionally `database/seed.sql`.
2. Upload the project, including `node_modules/`.
3. Copy `Config/config.local.example.php` to `Config/config.local.php` and fill in the database details. Git ignores this file.
4. Choose the mode:
   - **Public demo:** keep `DEMO_MODE` as `true` and import `database/seed.sql`, then `database/demo.sql`.
   - **Real data:** set `DEMO_MODE` to `false` and do not import `database/demo.sql`, because its password is public. Create the admin with `php bin/create_user.php <username>`. If the host has no command line, run that on your own computer and copy the new row of the `users` table to the host with phpMyAdmin.
5. Turn on HTTPS and the redirect to it in the hosting panel, and schedule database backups.
6. As a Super admin, download a backup from **Settings > Backups** regularly and keep it off the server. Restoring one replaces all the data; the app first saves the data as it was in `backups/` (blocked from the web by `.htaccess`). The largest backup you can restore is the host's upload limit (`upload_max_filesize` and `post_max_size`).

## Look and feel

Colours, corners and shadows are design tokens at the top of `Assets/css/app.css`; change them there, not in the pages. They are handed to Bootstrap, so its buttons, links, fields and tabs follow them.

- **Orange** is the brand and means an action or the current page. Text and buttons use `--app-orange-700`, which passes WCAG AA on white; the lighter `--app-orange-500` is only for icons and decoration.
- **Green and red** stay Bootstrap's, for success and danger. **Tags** stay neutral so orange keeps standing out.
- Pieces for new screens: `.icon-tile` (an icon on a soft square, also `-yellow`, `-green`, `-violet`), `.steps` (a numbered list with orange circles), `.section-soft` (a soft orange band) and `.text-accent` (one word of a heading in orange).

## Tests

```
php tests/run.php
```

Runs without any libraries. Tests that need a database use their own, `musaed_test`, which they empty and refill on each run; set `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USER` and `TEST_DB_PASS` if the defaults (`localhost`, `3306`, `root`, no password) don't fit. Without a reachable database those tests are skipped; add `--require-db` to fail instead. Add a word to run only the tests whose name contains it, such as `php tests/run.php backup`.

## Admins and roles

Each admin has one role, and a role is a list of permissions. Only a **Super admin** can add admins, reset their passwords and change roles, so no one can give themselves more access. New roles start with nothing ticked.

| Role | See people | Add and edit people | Record support | Archive people | See reports | Send WhatsApp messages | Manage lists |
|---|---|---|---|---|---|---|---|
| Super admin | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ (and admins and roles) |
| Manager | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Data entry | ✓ | ✓ | ✓ | | | | |
| Messenger | ✓ | | | | ✓ | ✓ | |
| Viewer | ✓ | | | | ✓ | | |

The default roles other than Super admin can be changed or deleted in **Settings > Roles**. Access is checked again on every request, so a change applies at once, and a reset password signs that admin out.

WhatsApp messages are sent only through wa.me links: the app opens WhatsApp with the text filled in, and the admin presses send. Nothing is sent from the server.

Downloads need the permission of the page they come from: See reports for the reports, See donations for donations. Backups need a Super admin, because a backup holds every admin's password hash.

## Notes

- No `composer.json` or root `package.json` — dependencies (Bootstrap, Bootstrap Icons, Popper.js) are vendored directly under `node_modules/` and referenced via relative paths, not managed via npm.
- Default language is Arabic (RTL); switchable to English via the navbar.
