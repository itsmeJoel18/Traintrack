# TrainTrack: TESDA Training Enrollment & Records Management System with Demand Forecasting & Algorithmic Decision Support

TrainTrack is a full-stack Laravel 13 + MySQL web application built for TESDA training centers to centralize qualification and training program management, online/walk-in applications, document verification, batch scheduling, attendance tracking, learner progress monitoring, competency assessment referrals, national certification tracking, demand forecasting, and explainable algorithmic decision support.

> **Governance Principle:** All forecasting projections and algorithmic decision-support outputs are strictly **explainable and advisory**. Authorized TESDA personnel always retain final approval and override authority (with documented reasons in the audit log).

---

## Technology Stack

- **Backend:** Laravel 13 (PHP 8.3+), Eloquent ORM, Form Requests, Middleware, Authorization Policies, Service Layer
- **Frontend:** Laravel Blade, Bootstrap 5, Bootstrap Icons, Chart.js
- **Database:** MySQL 8.0+ (normalized 50-table schema with foreign keys & indexes)
- **Reporting & Exports:** Dompdf (`dompdf/dompdf`) for PDF & PhpSpreadsheet (`phpoffice/phpspreadsheet`) for Excel (`.xlsx`)
- **Testing:** PHPUnit 12 (Unit & Feature test suites with manual calculation checks)

---

## Installation & Environment Setup

### Prerequisites
- PHP 8.3+ (with `pdo_mysql`, `mbstring`, `xml`, `gd`, `zip`, `fileinfo` extensions)
- Composer 2.x
- MySQL 8.0+
- Node.js 18+ & NPM (optional for custom asset builds)

### Step-by-Step Setup

1. **Navigate to the application directory**
   ```bash
   cd traintrack
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Configure `.env` for MySQL**
   Copy `.env.example` to `.env` (if not already present) and update your MySQL credentials:
   ```env
   APP_NAME=TrainTrack
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=traintrack
   DB_USERNAME=root
   DB_PASSWORD=your_mysql_password
   ```

4. **Create the MySQL Database**
   ```sql
   CREATE DATABASE traintrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Generate App Key, Run Migrations & Seed Initial Data**
   ```bash
   php artisan key:generate
   php artisan migrate:fresh --seed
   ```

6. **Launch the Development Server**
   ```bash
   php artisan serve
   ```
   Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

---

## Seeded Demonstration Accounts

All seeded demo accounts use the password: `Password123!`

| Role | Email | Dashboard URL |
|---|---|---|
| **Applicant** | `applicant@traintrack.tesda.gov.ph` | `/applicant/dashboard` |
| **Trainee** | `trainee@traintrack.tesda.gov.ph` | `/trainee/dashboard` |
| **TESDA Staff** | `staff@traintrack.tesda.gov.ph` | `/staff/dashboard` |
| **Approving Officer / Management** | `director@traintrack.tesda.gov.ph` | `/management/dashboard` |
| **System Administrator** | `admin@traintrack.tesda.gov.ph` | `/admin/dashboard` |

> **Demonstration Data Disclosure:** Seeded multi-period forecasting rows (EIM NC II, SMAW NC II, Bread & Pastry Production NC II) are explicitly tagged as `Demonstration Sample` (`is_demo = true`). Driving NC II is seeded with **1 baseline period** (`2025-Q4`, ~25 trainees) tagged `Actual TESDA Data` so advisers can observe the live **Insufficient-Data Warning**.

---

## Running Automated Tests

Run the complete PHPUnit test suite (covering all 22 required test scenarios, manual algorithm math verification, RBAC, capacity validation, forecasting, and PDF/Excel exports):

```bash
php artisan test
```

---

## Additional Documentation

- [User Guide](docs/USER_GUIDE.md) — Role-by-role operational instructions
- [Technical Documentation](docs/TECHNICAL_DOCUMENTATION.md) — Database design, service classes, mathematical models, and backup procedures
