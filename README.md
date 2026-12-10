# INSURECARE – Online Insurance Management System

**University of Rwanda | Bachelor of Science with Honours in Business Information Technology | Year 3**

## 1. Project Overview

INSURECARE is a web-based insurance management system designed to simplify and improve the management of insurance services. It provides a central platform where clients can access insurance services while administrators manage clients, policies, claims, payments, and other operational activities.

The system aims to improve service accessibility, record management, transparency, and efficiency by reducing reliance on manual processes.

## 2. Project Objectives

The main objectives are to:

- Provide an online platform for managing insurance services.
- Simplify client registration and account management.
- Support insurance policy creation and administration.
- Allow clients to submit and track insurance claims.
- Support payment-related processes and verification.
- Help administrators monitor policies, claims, and payments.
- Improve the organisation and security of insurance records.

## 3. Main Features

| Module | Description |
|---|---|
| Authentication | User registration, login, logout, and session management. |
| Dashboard | Displays relevant system information and activities. |
| Client Management | Allows administrators to manage client records. |
| Policy Management | Supports insurance policy creation and management. |
| Claims Management | Allows claims to be submitted and reviewed. |
| Payment Management | Supports payment records and payment-proof handling. |
| Reports | Provides access to system reports. |
| Notifications | Supports communication of relevant system updates. |
| Audit | Provides facilities for monitoring recorded system activities. |
| Product Management | Supports the management and presentation of insurance products. |

*The availability of individual operations depends on the implemented user permissions and workflow.*

## 4. Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Page structure |
| CSS3 | Interface design and responsive styling |
| JavaScript | Client-side interaction and validation |
| Fetch API | Asynchronous communication |
| PHP | Server-side application logic |
| MySQL/MariaDB | Database management |
| PDO | Database connectivity and prepared statements |
| JSON | Data exchange |
| Git and GitHub | Version control and project hosting |

The project uses native web technologies without relying on frameworks such as Laravel, React, Vue, or Bootstrap.

## 5. System Requirements

To run the application locally, you need:

- Windows, Linux, or another compatible operating system.
- XAMPP or an equivalent PHP and MySQL development environment.
- PHP with the PDO MySQL extension enabled.
- MySQL or MariaDB.
- A modern web browser.
- Git (optional, for cloning and version control).

## 6. Installation and Setup

### Step 1: Get the Project

Clone the repository:

```bash
https://github.com/MUGISHA-Boase/BIT-Y3-G2--224009513---INSURECARE-Online-Insurance-Management-System-
```

Alternatively, download the repository as a ZIP file and extract it.

### Step 2: Place the Project in the Web Server Directory

For XAMPP, place the project folder inside:

```text
C:\xampp\htdocs\
```

The expected project location is:

```text
C:\xampp\htdocs\insurance_system\
```

### Step 3: Start XAMPP Services

Open the XAMPP Control Panel and start:

- Apache
- MySQL

Make sure both services are running.

### Step 4: Create the Database

1. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

2. Create a database named:

   `insurance_system`

3. Import the database structure from:

   `database/schema.sql`

4. Import the initial records from:

   `database/seed.sql`

5. Apply any additional migration files in the appropriate order if they are required for your database version.

**Important:** Check the database configuration before importing or running the application. Use the database name, username, password, and host that match your local MySQL configuration.

### Step 5: Configure Database Connection

Open:

```text
config/database.php
```

Check that the connection settings match your local environment.

Do not commit real database passwords or other sensitive credentials to GitHub.

### Step 6: Run the Application

Open your browser and visit:

```text
http://localhost/insurance_system/public/index.php
```

The application should display its entry page.

## 7. Project Structure

The project follows an MVC-inspired architecture, separating application logic, database operations, views, configuration, and public resources.

```text
insurance_system/
│
├── README.md
├── TEST_PLAN.md
├── .gitignore
│
├── backups/
│   └── *.sql
│
├── config/
│   ├── csrf.php
│   ├── database.php
│   └── session.php
│
├── database/
│   ├── schema.sql
│   └── seed.sql
│
├── demo/
│   └── insurecare-project-demo.mp4
│
├── migrations/
│   └── *.sql
│
├── public/
│   ├── index.php
│   ├── login/register/logout/setup PHP files
│   └── assets/
│       ├── css/
│       └── js/
│
├── scripts/
│   └── policy_maintenance.php
│
├── src/
│   ├── Controllers/
│   ├── Middleware/
│   │   └── AuthMiddleware.php
│   ├── Models/
│   └── Views/
│       ├── admin/
│       ├── audit/
│       ├── auth/
│       ├── claims/
│       ├── client/
│       ├── clients/
│       ├── errors/
│       ├── layouts/
│       ├── notifications/
│       ├── payments/
│       ├── policies/
│       ├── products/
│       └── reports/
│
├── storage/
│   ├── backups/
│   ├── claim-documents/
│   ├── logs/
│   ├── payment-proofs/
│   └── uploads/
│
└── tests/
    └── phase_remediation_integration.php
```

### Directory Responsibilities

| Directory/File | Responsibility |
|---|---|
| `config/` | Application configuration, database connection, sessions, and CSRF protection. |
| `database/` | Database schema and initial records. |
| `migrations/` | SQL changes applied to the database over time. |
| `public/` | Web entry point and publicly accessible assets. |
| `public/assets/css/` | Stylesheets. |
| `public/assets/js/` | JavaScript files. |
| `src/Controllers/` | Handles application requests and coordinates operations. |
| `src/Models/` | Handles data and database-related operations. |
| `src/Views/` | Contains the user interface pages. |
| `src/Middleware/` | Handles request checks such as authentication. |
| `scripts/` | Contains maintenance and utility scripts. |
| `storage/` | Stores uploaded files, payment proofs, claim documents, logs, and backups. |
| `tests/` | Contains project testing files. |
| `backups/` | Contains database backup files. |
| `demo/` | Contains the project demonstration video. |
| `TEST_PLAN.md` | Documents the project's testing plan. |

## 8. Database

The application uses MySQL/MariaDB to store and manage system information.

The main database setup files are:

- `database/schema.sql` – defines the database structure.
- `database/seed.sql` – provides initial records.
- `migrations/` – contains additional database changes.

The main business entities include:

- Users
- Clients
- Policies
- Claims

Additional application functionality may use supporting records and tables, such as payment-related records and notifications, as defined in the actual database schema.

## 9. Security

The project includes security-related mechanisms such as:

- State-changing forms use CSRF tokens; server-side input validation and output escaping are used throughout.
- Session cookies use HttpOnly and SameSite=Lax; Secure is enabled under HTTPS.
- Failed sign-in limits are stored in the database, so opening a new session does not reset them. Five failures for the same account/IP pair or 20 failures from one IP within 15 minutes trigger a 15-minute lock.
- Clients can change their passwords from their profile after verifying their current password. Forgot-password recovery is deferred until private email delivery is configured; reset tokens are not exposed in the browser.
- Claim files and payment proof are stored outside the public web root. Do not move customer uploads into `public` or commit them.
- Use HTTPS and fictional data for local academic demonstrations.
- New and renewed coverage starts only after an administrator verifies the first installment. Renewal premiums and terms are snapshotted from the active catalogue when the renewal is requested. If the first renewal installment is verified before expiry, the renewed term starts the day after expiry; if verified on or after expiry, it starts on the verification date.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.



hsbfcmnb cnmsbhjcbsfcb 