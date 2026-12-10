# SocietyCare – Smart Complaint & Issue Tracking System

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
7. [Duplicate complaint detection](#duplicate-complaint-detection)
8. [Team members & repository workflow](#team-members--repository-workflow)

---

## Features

* **Resident Portal:** Register, log in, submit complaints with category/priority/location details, attach photos, and track real-time status updates via unique tracking IDs (`SC-2026-000001`).
* **Smart Duplicate Complaint Detection:** Automatically detects repeat or similar complaint submissions from the same user ID/category and flags them with linked tracking IDs.
* **Admin Control Panel:** Manage residents and maintenance staff, assign complaints, monitor resolution timelines, and control permissions to allow or block duplicate complaint submissions.
* **Maintenance Staff Dashboard:** View assigned tasks, update complaint progress (`Pending`, `In Progress`, `Resolved`), and log resolution remarks.
* **Email Notifications:** Automated email alerts for complaint registration, status changes, and resolution updates via SMTP / Mailtrap.
* **Multilingual & RTL Support:** Seamless switching across **English**, **اردو (Urdu)**, **پنجابی (Punjabi, Shahmukhi)**, and **سنڌي (Sindhi)** with automatic right-to-left (RTL) layout adaptation.

---

## Tech stack

* **Backend:** PHP 8.2+, Laravel MVC Framework
* **Frontend:** Blade Templates, HTML5, CSS3, JavaScript, Vite
* **Database:** MySQL
* **Mail Testing:** Mailtrap Sandbox SMTP
* **Local Server Environment:** Laragon / XAMPP

---

## Requirements

* PHP `>= 8.2`
* Composer
* MySQL `>= 8.0` (or MariaDB equivalent)
* Node.js & NPM (for frontend asset compilation via Vite)
* Laragon or XAMPP (recommended on Windows)

---

## Installation (local, MySQL)

1. **Place the project folder**
   Extract or place the `societycare` folder inside your local web server directory (for example, `C:\laragon\www\societycare`).

2. **Install PHP & frontend dependencies**
   Open a terminal inside the project root and run:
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
   Open `.env` and update your MySQL database connection:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=societycare
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Generate application key & link storage**
   ```bash
   php artisan key:generate
   php artisan storage:link
   ```

5. **Run database migrations & seeders**
   Create an empty database named `societycare` in MySQL, then run:
   ```bash
   php artisan migrate --seed
   ```

6. **Start the local server**
   ```bash
   php artisan serve
   ```
   Visit `http://127.0.0.1:8000` in your browser.

---

## Email setup (Mailtrap / SMTP)

To test outgoing complaint notification emails locally using Mailtrap Sandbox, configure the mail settings in your `.env` file:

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

After updating `.env`, clear the configuration cache:
```bash
php artisan config:clear
```

---

## Default admin account

After running `php artisan migrate --seed`, you can sign in with the seeded administrator account:

* **Email:** `admin@societycare.com`
* **Password:** `password`

*(Change the default password after your first login.)*

---

## Duplicate complaint detection

* When a resident submits a complaint matching an existing open issue under the same user ID or category, SocietyCare automatically flags it as a duplicate and generates a traceable reference ID.
* Administrators can toggle duplicate submission permissions from the Admin Panel to either block repeat submissions or allow them under a tracked parent ticket.

---

## Team members & repository workflow

| Member | Role & Assigned Modules |
| :--- | :--- |
| **Safi Raza (BSE 24S 069) — Team Lead** | Project architecture, system integration, database schema, authentication, admin duplicate-complaint controls, and repository deployment |
| **Member 2** | Resident portal, complaint submission forms, and tracking ID generation (`SC-2026-000001`) |
| **Member 3** | Maintenance staff dashboard, task assignment workflow, and status/email notifications |
| **Member 4** | Responsive frontend UI design and multilingual localization (English, Urdu, Punjabi, Sindhi with RTL support) |

### Repository Workflow

* Each team member developed and tested their assigned pages and modules locally according to the project work breakdown.
* All completed pages and components were submitted directly to the **Team Lead (Safi Raza)** for integration and final testing.
* The complete, integrated project was pushed directly to the **`main`** branch of this GitHub repository by the Team Lead.
