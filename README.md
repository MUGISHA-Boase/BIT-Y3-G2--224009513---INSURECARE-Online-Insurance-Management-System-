# InsureCare

InsureCare is an academic Online Insurance Management System built with PHP, MySQL, HTML, CSS, and vanilla JavaScript.

## Lecturer requirement mapping

The four core entities remain the required entities from the assignment:

| Entity | Table and relationships | Main operations |
| --- | --- | --- |
| Users | `users.user_id` (PK) | Registration, login, logout, roles, hashed passwords |
| Clients | `clients.client_id` (PK), `clients.user_id` (FK to users) | Create, view, update, delete, and asynchronous search |
| Policies | `policies.policy_id` (PK), `policies.client_id` (FK to clients) | Create, view, update, delete, and client purchases that proceed directly to payment verification |
| Claims | `claims.claim_id` (PK), `claims.policy_id` (FK to policies), `claims.approved_by` (FK to users) | Submit, view, update, delete, and administrator review |

The schema uses InnoDB primary and foreign keys. Supporting tables `admin_profiles`, `login_rate_limits`, `notifications`, `audit_logs`, `claim_documents`, `claim_settlements`, `payment_plans`, `payments`, `policy_renewals`, and `policy_expiration_notices` keep staff contact details separate from insured clients, persist authentication throttles and mutation history, and support notifications, claim attachments and partial settlements, premium proof/receipt workflows, and policy lifecycle history. They supplement the required four entities.

Administrator live search for clients, policies, claims, and client accounts uses the authenticated JSON endpoint in `public/index.php` and browser `fetch()` without reloading the page. The endpoint returns matching record IDs only and rejects non-administrator access. Database access uses PDO prepared statements. Passwords are stored using `password_hash()` and checked using `password_verify()`.

## Database design notes

`users.email` is the unique sign-in and contact address; `clients` stores customer-specific identity and contact fields without duplicating that email. The four assignment entities are structured around their keys: `users.user_id`, `clients.client_id`/unique `clients.user_id`, `policies.policy_id`, and `claims.claim_id`. Each non-key field in these core tables describes its row's key; multivalued records such as claim settlements are stored in their own table. The `insurance_products` catalogue stores current defaults, while a policy's premium, coverage, product name, and duration are issue-time contract snapshots, so later catalogue edits do not alter historical terms. The supporting `payments` table retains a `policy_id` alongside its optional `plan_id` for direct manual-payment history; this is a deliberate convenience outside the four core entities and should be removed if the payment model is later normalized to require a plan for every payment.

## Requirements

- PHP 8.0 or later with PDO MySQL and Fileinfo enabled
- MySQL or MariaDB with InnoDB support
- Apache with PHP support (XAMPP is suitable)

## Local setup

1. Place the project in the web server's document tree and configure the document root to the project's `public` directory.
2. Create the database by importing `database/schema.sql`, then run `database/seed.sql` to add the starter insurance products. The seed intentionally creates no default users or credentials.
   For an existing database, back it up and apply required upgrade scripts once in order: run `migrations/migrate_20261203_recommendation_fixes.sql` if the product catalogue and policy/claim snapshot fields are missing; run `migrations/migrate_20261203_auth_management.sql` if `users.account_status`, `login_rate_limits`, and `admin_profiles` are missing; run `migrations/migrate_20261203_policy_lifecycle.sql` for payment-gated activation, renewal history, and expiration reminders; then run `migrations/migrate_20261203_phase_remediation.sql` to add audit logs and partial claim settlements and remove the duplicated `clients.email`. The auth migration transfers staff contact details to `admin_profiles` and removes legacy staff rows from `clients` only when they have no policy history; review any retained rows linked to policies manually. Do not run these scripts against a fresh database created from the current schema. Authenticated requests check for required schema objects and show a maintenance notice rather than a blank page when an upgrade is missing.
3. Configure host, port, database name, username, and password in `config/database.php`.
4. Open `setup_admin.php` through the web server and create the first administrator using your own name, email, password, and staff contact details. The setup endpoint returns 404 after an administrator exists, and concurrent setup requests are serialized. Administrator credentials and contact details are stored separately from customer profiles.
5. Open the public application and register a client account. Successful registration takes the client directly into the portal.

## 9. Security

The project includes security-related mechanisms such as:

- State-changing forms use CSRF tokens; server-side input validation and output escaping are used throughout.
- Session cookies use HttpOnly and SameSite=Lax; Secure is enabled under HTTPS.
- Failed sign-in limits are stored in the database, so opening a new session does not reset them. Five failures for the same account/IP pair or 20 failures from one IP within 15 minutes trigger a 15-minute lockout.
- Clients can change their passwords from their profile after verifying their current password. Password recovery is deferred until private email delivery is configured; reset tokens are not exposed in the browser.
- Claim files and payment proof are stored outside the public web root. Do not move customer uploads into `public` or commit them.
- Use HTTPS and fictional data for local academic demonstrations.

## Policy and payment workflow

- New and renewed coverage starts only after an administrator verifies the first installment. Renewal premiums and terms are snapshotted from the active catalogue when the renewal is requested. If the first renewal installment is verified before expiry, the renewed term starts the day after expiry; if verified on or after expiry, it starts on the verification date.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.


- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
- A client purchase creates a policy awaiting its first payment and opens the payment form immediately. Clients can remove their own unapproved purchase while it has no payment, claim, or renewal history. Submitted proof appears in the administrator payment queue; verifying the first installment activates coverage and sets its effective dates. Rejected proof leaves the policy inactive and can be resubmitted.
- The Payments page shows account/portfolio totals, policy-level balances, and installment amounts, due dates, and verification states. Administrator views group policy summaries by client; unverified submissions remain outstanding until approved.
- Run `scripts/policy_maintenance.php` daily to apply paid renewals when their effective date arrives, mark policies expired, and send deduplicated reminders 30 and 7 days before expiry.
   