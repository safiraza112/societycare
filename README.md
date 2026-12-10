# SocietyCare – Smart Complaint & Issue Tracking System

**Live Demo:** [https://societycare.infinityfree.io/](https://societycare.infinityfree.io/)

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
8. [Duplicate complaint detection](#duplicate-complaint-detection)
9. [Project structure](#project-structure)
10. [Testing](#testing)
11. [Group members & repository workflow](#group-members--repository-workflow)

---

## Features

* **Resident Portal:**
  * User registration, login, and profile management.
  * Submit maintenance complaints with category, priority, block/house location, description, and photo evidence.
  * Track live complaint progress using a unique tracking ID (`SC-2026-000001`).
  * View complaint history, status timeline, and resolution notes.
* **Smart Duplicate Complaint Detection:**
  * Automatically checks repeat or similar complaint submissions from the same user ID and category.
  * Assigns traceable tracking IDs to repeat submissions and links them to existing records.
  * Admin-controlled permission toggle to allow or block duplicate complaint submissions system-wide or per case.
* **Admin Control Panel:**
  * Full overview dashboard with complaint statistics (Total, Pending, In Progress, Resolved, Duplicate Flagged).
  * Manage residents and maintenance staff accounts.
  * Assign complaints to specific maintenance staff members and update priorities.
  * Configure duplicate complaint submission rules and permissions.
* **Maintenance Staff Portal:**
  * Dedicated dashboard showing assigned complaints.
  * Update complaint status (`Pending` → `In Progress` → `Resolved`) and attach resolution remarks.
* **Automated Email Notifications:**
  * Sends email alerts via SMTP / Mailtrap upon complaint registration, staff assignment, status updates, and resolution.
* **Multilingual & Automatic RTL Support:**
  * Full UI translation in **English**, **اردو (Urdu)**, **پنجابی (Punjabi, Shahmukhi)**, and **سنڌي (Sindhi)**.
  * Selecting Urdu, Punjabi, or Sindhi automatically switches the entire page direction (`dir="rtl"`) and layout alignment.

---

## Tech stack

* **Backend:** PHP 8.2+, Laravel MVC Framework
* **Frontend:** Blade Templates, HTML5, CSS3, JavaScript, Vite
* **Database:** MySQL / MariaDB
* **Mail Testing:** Mailtrap Sandbox SMTP
* **Testing:** PHPUnit (Feature & Unit Tests)
* **Local Server Environment:** Laragon / XAMPP

---

## Requirements

* PHP `>= 8.2` (with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo` extensions enabled)
* Composer `>= 2.x`
* MySQL `>= 8.0` or MariaDB `>= 10.4`
* Node.js `>= 18.x` & NPM (for compiling frontend assets with Vite)
* Laragon or XAMPP (recommended on Windows)

---

## Installation (local, MySQL)

1. **Place the project folder**
   Extract or copy the `societycare` folder into your local web server root directory (e.g., `C:\laragon\www\societycare`).

2. **Install PHP and frontend dependencies**
   Open a terminal inside the project root directory and run:
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Configure environment variables**
   Copy `.env.example` to `.env`:
   ```bash
   copy .env.example .env
   ```
   Open `.env` and set your local MySQL database credentials:
   ```env
   APP_NAME=SocietyCare
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=[http://127.0.0.1:8000](http://127.0.0.1:8000)

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=societycare
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Generate application key & create storage symlink**
   ```bash
   php artisan key:generate
   php artisan storage:link
   ```

5. **Create database, run migrations & seeders**
   Create an empty database named `societycare` in MySQL, then run:
   ```bash
   php artisan migrate --seed
   ```

6. **Start the local development server**
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

---

## Email setup (Mailtrap / SMTP)

To test outgoing complaint email notifications locally using **Mailtrap Sandbox**, add your Mailtrap SMTP credentials to `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@societycare.local"
MAIL_FROM_NAME="SocietyCare"
```

After saving `.env`, clear the configuration cache so Laravel picks up the new mail settings:
```bash
php artisan config:clear
```

---

## Default admin account

Running `php artisan migrate --seed` creates the default administrator account:

* **Email:** `admin@societycare.com`
* **Password:** `password`

*(Please change the default password after your first login.)*

---

## First steps after installing

1. **Log in as Admin** using the default administrator credentials above.
2. **Add Maintenance Staff** accounts (for example, electricians, plumbers, and general maintenance staff) from the Admin User Management panel.
3. **Verify Duplicate Settings** in the Admin panel to confirm whether repeat complaint submissions from the same user are allowed with tracking IDs or blocked.
4. **Register a Resident Account** (or log in with a seeded resident user) and submit a test complaint to verify tracking ID generation (`SC-2026-000001`), staff assignment, and Mailtrap email delivery.
5. **Test Language Switching** from the top navigation bar across **English**, **اردو**, **پنجابی**, and **سنڌي** to verify translations and RTL layout switching.

---

## Duplicate complaint detection

* Every complaint receives a sequential tracking identifier formatted as `SC-YYYY-XXXXXX` (e.g., `SC-2026-000001`).
* When a resident submits a new complaint matching an existing open issue under the same user ID or category, SocietyCare flags it as a repeat/duplicate submission and assigns a linked tracking ID.
* Administrators retain full control in the Admin Panel to allow repeat tracked complaints or enforce blocking rules for duplicate submissions.

---

## Project structure

```text
societycare/
├── app/
│   ├── Http/Controllers/      # Auth, Resident, Admin, Staff & Language controllers
│   ├── Mail/                  # Complaint notification mailables
│   ├── Models/                # User, Complaint, Category, StatusLog models
│   └── Services/              # Tracking ID generator & duplicate detection logic
├── database/
│   ├── migrations/            # Database table schemas
│   └── seeders/               # Default admin, staff, categories & sample seeders
├── lang/
│   ├── en/                    # English translations
│   ├── ur/                    # Urdu translations (RTL)
│   ├── pa/                    # Punjabi Shahmukhi translations (RTL)
│   └── sd/                    # Sindhi translations (RTL)
├── public/                    # Public assets & uploaded complaint attachments
├── resources/views/           # Blade templates (Admin, Resident, Staff, Auth)
├── routes/web.php             # Application web routes
└── tests/Feature/             # PHPUnit feature test suite
```

---

## Testing

Run the automated PHPUnit feature test suite (covering authentication, complaint CRUD, workflow transitions, duplicate detection, role permissions, and localization):

```bash
php artisan test
```

---

## Group members & repository workflow

| Name | Roll Number | GitHub Username | Role & Assigned Modules |
| :--- | :--- | :--- | :--- |
| **Safi Raza (Team Lead)** | BSE-24S-069 | [@safiraza112](https://github.com/safiraza112) | Project architecture, system integration, database schema, authentication, admin duplicate-complaint controls, and repository deployment |
| **Wakeel Hussain** | BSE-24S-054 | [@wakeelh1](https://github.com/wakeelh1) | Resident portal, complaint submission forms, and tracking ID generation (`SC-2026-000001`) |
| **Ibrahim Abbasi** | BSE-24S-102 | [@abbasiibrahim851-web](https://github.com/abbasiibrahim851-web) | Maintenance staff dashboard, task assignment workflow, and status/email notifications |
| **Umar Khan** | BSE-24S-095 | [@umarkhan987](https://github.com/umarkhan987) | Responsive frontend UI design and multilingual localization (English, Urdu, Punjabi, Sindhi with RTL support) |

### Repository Workflow

* Each team member developed and tested their assigned pages and modules locally according to the project work breakdown.
* All completed pages and components were submitted directly to the **Team Lead (Safi Raza)** for integration and final testing.
* The complete, integrated project was pushed directly to the **`main`** branch of this GitHub repository by the Team Lead.
