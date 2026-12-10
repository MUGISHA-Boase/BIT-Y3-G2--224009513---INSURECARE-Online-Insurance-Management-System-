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
https://github.com/MUGISHA-Boase/BIT-Y3-G2--224009513---INSURECARE-Online-Insurance-Management-System-?utm_source=chatgpt.com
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

- Password hashing for account credentials.
- PDO prepared statements for database operations.
- Session management.
- Authentication and access-control middleware.
- CSRF protection.
- Input validation and output escaping.

Uploaded files and sensitive records should be protected against unauthorised access. The `storage/` directory should not be directly accessible through the public web server.

## 10. Testing

Testing documentation is available in:

```text
TEST_PLAN.md
```

The project also includes an integration testing file:

```text
tests/phase_remediation_integration.php
```

Testing should cover:

- User registration and authentication.
- Role-based access.
- Client management.
- Policy management.
- Claims submission and review.
- Payment-related operations.
- Database interactions.
- Form validation.
- Navigation and responsive interface behaviour.
- Security controls.

Test results should be recorded based on actual execution. The presence of a test file alone does not prove that all tests have passed.

## 11. Project Demonstration

A demonstration video is included in:

```text
demo/insurecare-project-demo.mp4
```

It provides a visual overview of the system and its main workflows.

## 12. Limitations

Potential limitations to consider include:

- The system requires a configured PHP and MySQL/MariaDB environment.
- Some operations may depend on administrator verification.
- Online payment gateway integration should not be assumed unless it has been implemented and tested.
- Production deployment requires additional server configuration, security checks, and backup procedures.

## 13. Future Improvements

Possible improvements include:

- Integration with secure online payment gateways.
- Email and SMS notifications.
- More advanced reporting and analytics.
- Improved automated testing.
- Enhanced mobile responsiveness.
- Deployment to a secure production hosting environment.

## 14. Project Information

| Item | Details |
|---|---|
| Project Name | INSURECARE |
| Project Type | Online Insurance Management System |
| Course | Web Programming |
| Programme | BSc (Hons) Business Information Technology |
| Academic Level | Year 3 |
| Institution | University of Rwanda |
| Academic Year | 2026–2027 |
| Database | MySQL/MariaDB |

## 15. Repository

**GitHub Repository:** YOUR_REPOSITORY_URL

## 16. Contributors

Add the names and student registration numbers of the actual project contributors here.

## 17. Licence

This project was developed for academic purposes as part of the Web Programming course at the University of Rwanda.