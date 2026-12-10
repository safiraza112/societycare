# SocietyCare — Smart Complaint & Issue Tracking System

SocietyCare is a Laravel MVC web app for housing societies. Residents report maintenance issues, the society office assigns them to maintenance staff, and everyone follows progress through one tracking ID per complaint (`SC-2026-000001`).

The interface is available in **English**, **اردو (Urdu)**, **پنجابی (Punjabi, Shahmukhi)** and **سنڌي (Sindhi)**. Urdu, Punjabi and Sindhi switch the whole layout to right-to-left automatically.

---

## Contents

1. [Features](#features)
2. [Tech stack](#tech-stack)
3. [Requirements](#requirements)
4. [Installation (local, MySQL)](#installation-local-mysql)
5. [Email setup (Mailtrap / SMTP)](#email-setup-mailtrap--smtp)
6. [Default admin account](#default-admin-account)
7. [First steps after installing](#first-steps-after-installing)
8. [Running the tests](#running-the-tests)
9. [Architecture & folder map](#architecture--folder-map)
10. [Duplicate complaint policy](#duplicate-complaint-policy)
11. [Localization](#localization)
12. [Packaging the project as a ZIP](#packaging-the-project-as-a-zip)
13. [4-Member Team GitHub Workflow Guide](#4-member-team-github-workflow-guide)
14. [Troubleshooting](#troubleshooting)

---

## Features

**Public site**
- Landing page with a hero tracker, the 3-step workflow, live counters, complaint categories and the society notice board.
- Public `/track` page. It shows the status, a progress bar, the assigned technician and the remarks history. Resident personal details are never shown.
- Login, resident registration (block and house/flat number), forgot and reset password, and custom 403/404/419/500/503 pages.

**Residents**
- **Account approval:** new accounts start as `is_approved = false`. Residents can sign in and read notices, but can only submit complaints after the office approves them.
- **Dashboard:** counts, recent complaints, a "waiting for your feedback" panel and the latest notices.
- **Submitting a complaint:**
  - Choose a category, priority, location and house number, and attach up to N photos (configurable).
  - Photos are stored in `storage/app/public/complaints`.
  - A live duplicate check runs while the resident picks a category.
- **Editing:** a complaint can be edited or deleted only while it is **Pending**.
- **Complaint details:**
  - Progress stepper, full status timeline and a discussion thread.
  - After a complaint is resolved: a 1–5 star rating with feedback (which closes it), or a **reopen** with a reason.

**Maintenance staff**
- **Dashboard:** assigned / in-progress / resolved this month, average rating, and the work queue sorted by priority.
- **Task page:** move a task from Assigned to In Progress to Resolved. Remarks and completion photos are required when resolving or closing. One option applies the change to all linked repeat reports.

**Admin (society office)**
- **Analytics dashboard:** all charts are built with Chart.js from live `GROUP BY` queries.
  - Category and status breakdown, block-wise hotspots, duplicate frequency, a 6-month submitted vs resolved trend, and staff metrics.
  - KPI tiles: open, unassigned, urgent, average resolution time, average rating, repeat reports and pending approvals.
- **Complaint management:**
  - Filters: tracking ID / text, status, category, block, priority, duplicate vs original, date range.
  - Actions: assign or reassign (optionally cascading to linked reports), change status with remarks, link or unlink duplicates, soft-delete.
- **Users & approvals:** approve or reject residents, create staff and admin accounts, activate or deactivate users, and grant or revoke the per-user "can submit repeat reports" permission.
- **Configuration screens:**
  - CRUD for categories (with icon, default priority, SLA hours) and for blocks and common-area locations.
  - Notice board CRUD with pinning, levels, scheduling and expiry.
- **System settings:** society profile, tracking prefix, upload limits, duplicate policy and match scope, registration on/off, default language, and email on/off.

**Platform**
- Sequential, race-safe tracking IDs per year. A row lock is taken, the column has a unique index, and inserts are retried on collision. Complaints are soft-deleted, so an ID is never reused.
- In-app (database) notifications are rendered in the *reader's* language, and email notifications are sent through Mailables over SMTP.
- Role-based access control: Resident, Maintenance Staff, Admin. Deactivated users are signed out on their next request.

## Tech stack

| Layer | Choice |
|---|---|
| Backend | Laravel 13, PHP 8.3+, Eloquent, DB transactions |
| Auth | Laravel Breeze (Blade, session), role middleware + `ComplaintPolicy` |
| Database | MySQL 8 / MariaDB 10.6+ (tests can also run on in-memory SQLite) |
| Frontend | Blade, Bootstrap 5.3 (LTR + RTL builds), Bootstrap Icons, vanilla JS |
| Charts | Chart.js 4 |
| Fonts | Plus Jakarta Sans, Inter, Noto Nastaliq Urdu, Noto Naskh Arabic |
| Mail | Laravel Mailables over SMTP (Mailtrap for development) |
| Tests | PHPUnit feature tests |

Bootstrap, Bootstrap Icons, Chart.js and the Google Fonts load from public CDNs, and the app's own CSS and JS are plain files in `public/assets`. You don't need Node or `npm run build`.

## Requirements

- PHP **8.3+** with the extensions `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` (or `imagick`), `intl`, `bcmath`, `xml`, `curl`, `zip`
- Composer 2
- MySQL 8.0+ or MariaDB 10.6+
- A browser with internet access (for the CDN assets)

## Installation (local, MySQL)

### 1. Get the code

Clone the repository, or unzip `societycare.zip`, then open a terminal in the folder:

```bash
cd societycare
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Create the database

Log in to MySQL as root (`mysql -u root -p`) and run:

```sql
CREATE DATABASE societycare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'societycare'@'localhost' IDENTIFIED BY 'secret';
GRANT ALL PRIVILEGES ON societycare.* TO 'societycare'@'localhost';
FLUSH PRIVILEGES;
```

> `utf8mb4` is required. Urdu, Punjabi and Sindhi text is stored in the database.

### 4. Configure the environment

```bash
cp .env.example .env
```

```bash
php artisan key:generate
```

Edit `.env`:

```dotenv
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=societycare
DB_USERNAME=societycare
DB_PASSWORD=secret

# Optional: change the seeded super-admin before running the seeder
ADMIN_NAME="Society Secretary"
ADMIN_EMAIL=admin@societycare.test
ADMIN_PASSWORD=ChangeMe@123
```

### 5. Create the tables and essential data

```bash
php artisan migrate --seed
```

This runs every migration and **only** the `EssentialSetupSeeder`, which creates:
- the super-admin account,
- the default system settings,
- 13 standard complaint categories (Plumbing, Electrical, Water Supply, Gas Supply, Lift / Elevator, Cleanliness & Sanitation, Garbage Collection, Security, Street Lights, Parking, Roads & Building Structure, Noise / Nuisance, Other).

It creates no fake residents or complaints. Running it again is safe, because it never duplicates rows.

### 6. Expose uploaded photos

```bash
php artisan storage:link
```

### 7. Start the app

```bash
php artisan serve
```

Open <http://localhost:8000>.

## Email setup (Mailtrap / SMTP)

1. Create a free inbox at <https://mailtrap.io> and open **Email Testing → Inboxes → SMTP Settings**.
2. Copy the credentials into `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_FROM_ADDRESS="no-reply@societycare.test"
MAIL_FROM_NAME="SocietyCare"
```

3. Clear the config cache:

```bash
php artisan config:clear
```

Emails go out when a complaint is submitted, assigned, changes status, gets a comment, is rated or reopened, and when a resident is approved. An email failure is logged and never breaks the request; the in-app notification is still saved.

- **Without SMTP:** set `MAIL_MAILER=log` and emails are written to `storage/logs/laravel.log`.
- **Turning email off:** use **Admin → System Settings → Send email notifications**.

## Default admin account

| Field | Value |
|---|---|
| Email | `admin@societycare.test` |
| Password | `ChangeMe@123` |

These come from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env` (see `config/societycare.php`). **Change the password after your first login** (Profile → Change password), or set your own values in `.env` before running `php artisan migrate --seed`.

## First steps after installing

1. Sign in as the admin.
2. **Blocks & Locations:** add your residential blocks (e.g. *Block A*, code `A`), plus any common areas (e.g. *Main Gate*, *Park*). Registration stays closed until at least one residential block exists.
3. **System Settings:** set the society name and contact details, then choose the duplicate policy.
4. **Users & Approvals → Add user:** create maintenance staff accounts (designation, e.g. *Plumber*).
5. Residents register at `/register`. They then appear under **Users & Approvals → Pending approval**, and you approve them there.
6. Residents submit complaints. You assign them, staff resolve them, and residents rate or reopen them.

## Running the tests

The test suite has 60 feature tests covering:
- authentication,
- registration and approval,
- role permissions,
- complaint CRUD and the full workflow,
- both duplicate-detection modes,
- admin management,
- localization key parity,
- rendering every page in all 4 languages.

Quick run, on in-memory SQLite (no setup needed):

```bash
php artisan test
```

To run against MySQL, create an empty test database once:

```sql
CREATE DATABASE societycare_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON societycare_test.* TO 'societycare'@'localhost';
```

Then run:

```bash
DB_CONNECTION=mysql DB_DATABASE=societycare_test DB_USERNAME=societycare DB_PASSWORD=secret php artisan test
```

On Windows PowerShell, set the variables first (`$env:DB_CONNECTION="mysql"`, etc.), then run `php artisan test`.

Code style:

```bash
vendor/bin/pint
```

## Architecture & folder map

The app uses strict MVC with a **service layer**: controllers validate input through Form Requests, authorise through policies and middleware, and delegate all business rules to `app/Services`.

```
app/
├── Enums/                 UserRole, ComplaintStatus (+ allowed transitions), ComplaintPriority, …
├── Exceptions/            DuplicateComplaintException, InvalidStatusTransitionException
├── Http/
│   ├── Controllers/
│   │   ├── Admin/         Dashboard, Complaint, User, Category, Location, Announcement, Settings
│   │   ├── Resident/      Dashboard, Complaint (+ live duplicate check), ComplaintResolution
│   │   ├── Staff/         Dashboard, Task
│   │   ├── Auth/          Breeze controllers (approval-aware)
│   │   └── …              Home, Tracking, Language, Notification, Profile, ComplaintComment
│   ├── Middleware/        SetLocale, EnsureRole, EnsureResidentApproved, EnsureUserIsActive
│   └── Requests/          Form Requests for every write action
├── Mail/                  ComplaintUpdateMail, AccountApprovedMail
├── Models/                User, Complaint, Category, Location, ComplaintComment, ComplaintAttachment,
│                          Feedback, Announcement, SystemSetting
├── Notifications/         ActivityNotification (database channel, translated at render time)
├── Policies/              ComplaintPolicy
└── Services/
    ├── ComplaintService           submit / update / delete / assign / status / reopen / feedback / comments
    ├── DuplicateDetectionService  strict_block vs allow_with_tracking, per-user override
    ├── TrackingIdService          SC-YYYY-NNNNNN generator (row lock + retry)
    ├── NotificationService        database notifications + Mailables
    ├── AnalyticsService           GROUP BY queries for the dashboards (MySQL & SQLite aware)
    ├── SettingsService            cached key/value settings
    └── UserManagementService      approvals, activation, duplicate permission
database/
├── migrations/            users, locations, categories, complaints, complaint_comments,
│                          complaint_attachments, feedback, announcements, notifications, system_settings
└── seeders/               EssentialSetupSeeder (admin + settings + categories), DatabaseSeeder
lang/                      en, ur, pa, sd  (app, validation, auth, passwords, pagination)
public/assets/             societycare.css, societycare.js, favicon
resources/views/
├── components/            layouts (app/public/auth), status & priority badges, empty states, …
├── layouts/partials/      head, sidebar, topbar, flash, language menu
├── public/ auth/ portal/  public site, auth screens, shared portal pages
├── resident/ staff/ admin/
├── complaints/partials/   timeline, status tracker, comments, photos, summary
└── errors/ mail/
routes/web.php             public → resident → staff → admin route groups
tests/Feature/             Auth, Roles, ComplaintCrud, DuplicateDetection, Workflow, Admin, Localization, PageRender
```

**Complaint lifecycle**

```
Pending ──assign──▶ Assigned ──▶ In Progress ──▶ Resolved ──rate──▶ Closed
   ▲                                               │
   └──────────────── reopen (resident) ◀───────────┘
```

The status timeline is stored in `complaint_comments` as system entries: every assignment, status change, link, reopen and rating. Each entry records its author and remarks, so it doubles as the audit trail.

## Duplicate complaint policy

A complaint is a *duplicate* when the same resident (or, depending on the match scope, the same block and house) already has an **active** complaint (Pending, Assigned or In Progress) in the **same category**.

| Mode | Setting value | Behaviour |
|---|---|---|
| Strict block | `strict_block` | The new complaint is rejected, and the resident sees the existing tracking ID so they can follow it. |
| Allow with tracking | `allow_with_tracking` | The complaint is saved with its own tracking ID, linked through `parent_complaint_id` to the original (root) complaint, and shown with a **Duplicate / Repeat Report** badge. |

- **Global setting:** *Admin → System Settings → Duplicate complaint policy*.
- **Per-user override:** *Admin → Users & Approvals → Repeat reports* toggle (`users.can_submit_duplicates`). It lets a trusted resident file repeat reports even under the strict policy.
- **Linking by hand:** admins can link or unlink duplicates manually on the complaint page.
- **Cascading:** when assigning or resolving the original complaint, staff and admins can apply the change to all linked repeat reports at once.

## Localization

- **Languages:** `en` (LTR), `ur`, `pa` (Shahmukhi) and `sd` (all RTL).
- **Switching language:** the switcher in the topbar (and on public pages) stores the choice in the session, and for signed-in users also in `users.locale`. The saved preference wins at the next login.
- **RTL layout:** RTL locales load `bootstrap.rtl.min.css`, set `<html dir="rtl">`, and use Noto Nastaliq Urdu (ur, pa) or Noto Naskh Arabic (sd).
- **Translation files:** every UI string lives in `lang/{locale}/app.php`. Validation, auth, password and pagination messages are fully translated too.
- **Key parity test:** `LocalizationTest` fails if any locale is missing a key that exists in English.
- **What is not translated:** category, location and notice text is entered by the society office and shown exactly as typed.

To add a language:
1. Copy `lang/en` to `lang/xx` and translate it.
2. Add `xx` to `User::SUPPORTED_LOCALES` (and `RTL_LOCALES` if it is right-to-left).
3. Add the language name under `app.languages` in every locale.

## Packaging the project as a ZIP

```bash
bash scripts/make-zip.sh
```

The script creates `../societycare.zip`. It leaves out:
- `vendor/`, `node_modules/` and `.env`,
- logs, cache, compiled views and sessions,
- uploaded photos and the `public/storage` symlink.

The recipient runs the [installation steps](#installation-local-mysql) from step 2 onwards.

On Windows without bash, use Git Bash, or zip the folder by hand after deleting `vendor/` and `.env`.

---

## 4-Member Team GitHub Workflow Guide

**Team:** Safi Raza · Wakeel Hussain · Ibrahim Abbasi · Umar Khan

### 1. Roles & module ownership

Each member *owns* a slice of the codebase. The owner reviews every PR that touches their slice, but anyone may contribute anywhere.

| Member | Role | Owns |
|---|---|---|
| **Safi Raza** (BSE-24S-069) | Team lead · Backend developer | Project setup and GitHub/branch management, Breeze authentication, role middleware, `ComplaintPolicy`, admin approval of residents, route structure and service-layer architecture, `NotificationService`, Mailables and database notifications, security review (CSRF, XSS, uploads), auth and role tests, CI, deployment and backups, code reviews, merging PRs, release tagging, `main` branch protection |
| **Wakeel Hussain** (BSE-24S-054) | Backend developer · Complaints & database | Migrations and seeders, `app/Models`, `app/Enums`, complaint CRUD with Form Requests, `ComplaintService`, `TrackingIdService`, `DuplicateDetectionService`, categories and locations, photo upload and secure storage, assignment and status workflow, comments, feedback, rating and reopen, announcements backend, `AnalyticsService` report queries, search and filters, complaint-module tests |
| **Ibrahim Abbasi** (BSE-24S-102) | Frontend developer | Blade layouts, navbar, sidebar, footer, Bootstrap 5 styling and RTL polish (`public/assets` CSS/JS), `lang/*` Urdu/Punjabi/Sindhi views, responsive forms (register, login, complaint, feedback), client-side validation, role-based dashboards (resident, staff, admin), complaint list/detail pages and status timeline, Chart.js charts, notice board page, notification bell, custom 403/404/419/500/503 pages |
| **Umar Khan** (BSE-24S-095) | Documentation & testing lead (no coding) | README and screenshots, test cases and manual testing of every module on mobile and desktop, bug reports to the responsible member and re-testing after fixes, ERD, use-case diagram and wireframes, user manual and final project report |

Umar does not write application code. He reviews and tests pull requests through the PR checklist and the GitHub Issues board, and he keeps the documentation current. Code review of his documentation PRs goes to the team lead (Safi).

### 2. Branch strategy

```
main        ← always deployable; protected; only release merges from develop
 └─ develop ← integration branch; protected; target of all feature PRs
     ├─ feature/<owner>-<short-topic>    e.g. feature/wakeel-complaint-photos
     ├─ fix/<owner>-<short-topic>        e.g. fix/ibrahim-rtl-table-alignment
     ├─ chore/<owner>-<short-topic>      e.g. chore/safi-upgrade-laravel
     └─ hotfix/<short-topic>             branched from main, merged into main AND develop
```

**Protection rules** (*Settings → Branches*), for both `main` and `develop`:
- require a pull request,
- require **1 approval** (2 for `main`),
- require status checks (tests) to pass,
- require branches to be up to date before merging,
- no force-pushes.

### 3. Day-to-day flow

1. Start from the latest `develop`:

```bash
git checkout develop
```

```bash
git pull origin develop
```

```bash
git checkout -b feature/ibrahim-staff-metrics-chart
```

2. Commit small, focused changes (see the conventions below), then push:

```bash
git push -u origin feature/ibrahim-staff-metrics-chart
```

3. Before opening the PR, rebase on `develop` and make sure tests and style pass:

```bash
git fetch origin
```

```bash
git rebase origin/develop
```

```bash
php artisan test
```

```bash
vendor/bin/pint
```

4. Open a **Pull Request into `develop`** and fill in the template below. Request a review from the **module owner**; if you are the owner, ask the lead (Safi).
5. Address the review comments with new commits, without force-pushing during review. The reviewer clicks **Approve**.
6. The author merges with **Squash and merge**, then deletes the branch.

### 4. Commit message convention (Conventional Commits)

```
<type>(<scope>): <short imperative summary>

<optional body: why, not what>
Refs #<issue-number>
```

- **Types:** `feat`, `fix`, `refactor`, `test`, `docs`, `style`, `chore`, `perf`
- **Scopes:** `complaints`, `duplicates`, `tracking`, `admin`, `staff`, `resident`, `auth`, `i18n`, `analytics`, `ui`, `db`

Examples:

```
feat(duplicates): link repeat reports to the root complaint
fix(i18n): correct Sindhi pagination labels
test(complaints): cover edit lock after assignment
```

### 5. Pull request template

Included as `.github/pull_request_template.md`:

```markdown
## What & why
<!-- One paragraph. Link the issue: Closes #12 -->

## Screenshots (UI changes)
<!-- LTR (English) and RTL (Urdu/Sindhi) if layout is affected -->

## How to test
1. …

## Checklist
- [ ] `php artisan test` passes
- [ ] `vendor/bin/pint` run
- [ ] New strings added to **all four** `lang/*/app.php` files
- [ ] Migrations are additive (no editing of merged migrations)
```

### 6. Review rules

- Review within **24 hours** of being requested.
- Look for: business rules kept in services rather than controllers, Form Request validation, policy checks, no N+1 queries (`with()`), translated strings with no hard-coded English, and RTL that still looks right.
- Use GitHub *suggestions* for small fixes. Use **Request changes** only for real bugs or rule violations.

### 7. Issues & project board

- Track work with **GitHub Issues** and a **Projects** board with the columns `Backlog → To do → In progress → In review → Done`.
- Labels: `module:resident`, `module:staff`, `module:admin`, `module:core`, `i18n`, `bug`, `enhancement`, `good first issue`.
- One issue per branch; the PR body says `Closes #<n>` so the issue closes on merge.

### 8. Suggested sprint split (2-week sprints)

| Sprint | Safi | Wakeel | Ibrahim | Umar |
|---|---|---|---|---|
| 1 | Project setup, repo and branch rules, Breeze auth | Migrations, enums, models, `TrackingIdService` | Layouts, navbar, public home and tracker | Requirements, ERD, use-case diagram, wireframes |
| 2 | Role middleware, policies, resident approval | Complaint CRUD, categories and locations, uploads | Login/register/complaint forms, resident dashboard | Test cases for auth and complaints, README draft |
| 3 | Notifications and Mailables, route/service review | `ComplaintService`, `DuplicateDetectionService`, assignment, comments, feedback | Staff and admin dashboards, Chart.js reports, ur/pa/sd and RTL polish | Manual testing on mobile and desktop, bug reports |
| 4 | Security review, CI, deployment, release `v1.0.0` | Announcements backend, report queries, filters, bug fixes | Notice board page, notification bell, error pages, UI polish | Re-testing, user manual, final project report |

### 9. Continuous integration

Included as `.github/workflows/tests.yml` (runs Pint and the test suite on MySQL for every PR):

```yaml
name: tests
on:
  pull_request:
    branches: [develop, main]
  push:
    branches: [develop, main]
jobs:
  phpunit:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_DATABASE: societycare_test
          MYSQL_ROOT_PASSWORD: secret
        ports: ['3306:3306']
        options: --health-cmd="mysqladmin ping" --health-interval=10s --health-timeout=5s --health-retries=5
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo_mysql, gd, intl, bcmath
      - run: composer install --no-interaction --prefer-dist
      - run: cp .env.example .env && php artisan key:generate
      - run: vendor/bin/pint --test
      - run: php artisan test
        env:
          DB_CONNECTION: mysql
          DB_HOST: 127.0.0.1
          DB_DATABASE: societycare_test
          DB_USERNAME: root
          DB_PASSWORD: secret
```

### 10. Releases

1. Safi opens a PR from `develop` into `main` titled `Release vX.Y.Z`. All four members check the changelog.
2. After the merge, tag the release:

```bash
git checkout main
```

```bash
git pull
```

```bash
git tag -a v1.0.0 -m "SocietyCare v1.0.0"
```

```bash
git push origin v1.0.0
```

3. Publish a GitHub Release with the notes.

### 11. Golden rules

1. Never commit `.env`, `vendor/`, or uploaded files (they are already in `.gitignore`).
2. Never edit a migration that has been merged; add a new one.
3. Every user-facing string goes through `__('app.…')`, in all four languages.
4. Business rules go in `app/Services`, not in controllers or Blade files.
5. A red CI build blocks merging, with no exceptions.

---

## Troubleshooting

| Problem | Fix |
|---|---|
| `SQLSTATE[HY000] [1045] Access denied` | Check the `DB_USERNAME` / `DB_PASSWORD` values in `.env`, then run `php artisan config:clear` |
| Photos don't display | Run `php artisan storage:link` and check that `APP_URL` matches the URL you browse to |
| "Registration is not available" | Add at least one **residential block** under Admin → Blocks & Locations |
| Resident can't submit complaints | Approve them under Admin → Users & Approvals → Pending approval |
| Page has no styling | The CDN assets (jsDelivr, Google Fonts) need internet access |
| Emails not arriving | Check the Mailtrap credentials, run `php artisan config:clear`, and look in `storage/logs/laravel.log` |
| 419 Page expired | The session expired. Refresh the page and submit again |
