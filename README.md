# University / Polytechnic Leaflet Verification System

A web application that lets an institution register, approve and publish official leaflets, and lets **anyone** check whether a leaflet is genuine, expired, revoked or fake by entering its reference number or scanning its QR code. No account is needed to verify.

Built with **Laravel 13 (PHP 8.3+)**, **SQLite** by default (MySQL supported), **Blade + Bootstrap 5**, plain JavaScript, Spatie Laravel Permission, endroid/qr-code, barryvdh/laravel-dompdf, Chart.js and html5-qrcode. There is no React, Vue, Inertia or Livewire, and no separate frontend.

---

## 1. Installation

### Requirements
- PHP 8.3 or newer with these extensions: `pdo_sqlite` (or `pdo_mysql`), `mbstring`, `gd`, `fileinfo`, `intl`, `zip`
- Composer 2
- Node.js 20+ with npm: optional, compiled assets are already in `public/build`
- MySQL 8 / MariaDB 10.6+: optional, SQLite is used by default

### Steps

```bash
# 1. Install dependencies (npm steps only if you change CSS/JS)
composer install
# npm install && npm run build

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database (SQLite, default): create the empty database file
#    Windows:     type nul > database\database.sqlite
#    Linux/macOS: touch database/database.sqlite
#    (MySQL instead: create a database, set DB_CONNECTION=mysql and DB_* in .env)

# 4. Tables + roles/permissions + settings + categories + demo users + demo data
php artisan migrate --seed

# 5. Public storage link (institution logo)
php artisan storage:link

# 6. Run
php artisan serve
```

Open http://127.0.0.1:8000 for the public portal and http://127.0.0.1:8000/login for the staff dashboard.

### Scheduler (production)
`leaflets:sync-statuses` runs every hour. It moves *Approved* leaflets to *Active* when their issue date arrives, and marks leaflets *Expired* once their expiry date has passed. Add the standard Laravel cron entry:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

The command also runs whenever the dashboard, leaflet list or reports are opened, and the verification engine checks expiry dates at the moment of each verification. So results stay correct even if cron is not set up.

---

## 2. Environment configuration

| Key | Purpose | Example |
|---|---|---|
| `APP_URL` | Base URL. QR codes encode `APP_URL/v/{token}` | `https://verify.myuni.edu.ng` |
| `APP_TIMEZONE` | Timezone shown on results and reports | `Africa/Lagos` |
| `DB_CONNECTION` | `sqlite` (default) or `mysql` | `sqlite` |
| `DB_HOST` / `DB_PORT` | MySQL only | `127.0.0.1` / `3306` |
| `DB_DATABASE` | MySQL database name (SQLite uses `database/database.sqlite`) | `leaflet_verify` |
| `DB_USERNAME` / `DB_PASSWORD` | MySQL only | |
| `MAIL_*` | Delivery of password-reset emails. `MAIL_MAILER=log` writes them to `storage/logs` | |
| `VERIFICATION_RATE_PER_MINUTE` | Public verification attempts allowed per IP per minute | `20` |
| `LEAFLET_DOCUMENT_MAX_KB` | Maximum upload size for leaflet documents | `10240` |
| `SEED_DEMO_DATA` | `false` skips the sample leaflets and verification history | `true` |

> **Production:** set `APP_ENV=production` and `APP_DEBUG=false`, and serve over **HTTPS**. Browsers only allow camera access (needed for the QR scanner) on HTTPS or localhost.

---

## 3. Database setup and commands

```bash
php artisan migrate                 # create tables
php artisan db:seed                 # roles, permissions, settings, categories, demo users (+ demo data)
php artisan migrate:fresh --seed    # rebuild everything from scratch (DESTROYS existing data)
SEED_DEMO_DATA=false php artisan migrate:fresh --seed   # clean install without sample leaflets
php artisan db:seed --class=RolesAndPermissionsSeeder    # re-sync default role permissions
php artisan leaflets:sync-statuses  # run the activation/expiry sweep manually
php artisan test                    # run the automated test suite
```

### Tables
| Table | Contents |
|---|---|
| `users` | Staff accounts: `is_active`, last login, created by |
| `roles`, `permissions`, `model_has_*`, `role_has_permissions` | Spatie permission tables |
| `settings` | Institution name, logo, contacts, branding colours, reference prefix |
| `leaflet_categories` | Categories, with active/inactive flag |
| `reference_sequences` | Per-year counter, row-locked to issue unique reference numbers |
| `leaflets` | Leaflet records, soft deletes, document metadata and SHA-256 hash, workflow actors and timestamps |
| `leaflet_qr_codes` | QR credentials: token SHA-256 hash (unique), encrypted token, version, current flag |
| `leaflet_approvals` | Workflow history for each leaflet (submitted, approved, rejected, revoked and so on) |
| `verification_logs` | Every public verification attempt |
| `activity_logs` | Administrative audit trail |

---

## 4. Demo credentials

All demo accounts use the password **`Password@123`**. Change them before going live.

| Role | Email | What they can do |
|---|---|---|
| Super Administrator | `superadmin@leaflet.test` | Everything, including settings, roles and staff |
| Administrator | `admin@leaflet.test` | Approve, reject, revoke and restore leaflets; categories; reports; audit logs |
| Verification Officer (staff) | `staff@leaflet.test` | Register and submit leaflets, QR download/print, own verification records |
| Verification Officer (staff) | `staff2@leaflet.test` | Same as above (lets you test separation of duties) |

The demo seeder creates 18 leaflets covering every status (active, scheduled, pending, draft, rejected, revoked, expired). They go through the real services, so each one has a real PDF, QR code, history and audit trail. It also adds 60 days of verification history for the charts. Try verifying **`UNI/LEAF/2026/000001`**.

---

## 5. Features

### Public verification portal (no login)
- Homepage with a hero section, a verification box, a QR scanner, "how verification works", an explanation of each outcome, FAQ, contact details and footer. Name, logo, colours, contacts and wording all come from **Settings**.
- **Method A – reference number:** input is normalised (case and whitespace).
- **Method B – QR code:** scan with the device camera (html5-qrcode), or upload a photo of the QR. Camera-permission errors are handled, and you can always switch to typing the reference instead. The scanner only follows URLs that point to this portal's `/v/{token}` route, so a malicious QR code cannot redirect visitors elsewhere.
- **Result page:** shows **VALID / EXPIRED / REVOKED / INVALID / PENDING / REJECTED** with colour, icon, explanation, a verification ID and print/report buttons. Full leaflet details appear only for registered leaflets (valid, expired, revoked). Pending and rejected leaflets are never shown as authentic and their titles are hidden.
- Optional **public document download**. The leaflet must be flagged public and currently valid, and the download is reached through the QR token, never a database ID.

### Verification engine (`App\Services\Verification\VerificationService`)
Each attempt checks, in order: does the reference/token exist → does the token belong to this leaflet and is it the current one → was the token issued for the current document (SHA-256 hash match) → is the leaflet approved → is it active (issue date reached) → has it passed its expiry date → has it been revoked.
Every attempt is logged (leaflet, submitted reference, method, result, reason code, IP, user agent, timestamp), including unknown references. Rate limited per IP: 20 per minute and 1,000 per day.

### Leaflet management
- Register, edit, view, search, filter (status, category, department, issue-date range), paginate, archive (soft delete) and restore.
- Reference numbers look like `UNI/LEAF/2026/000001`. Prefix and digit count are configurable, numbering restarts each year, numbers come from a row-locked counter inside a transaction, and a unique index blocks duplicates.
- Documents (PDF/JPG/PNG/WEBP, size-limited, MIME checked by content) are stored on the **private** disk with random file names. A SHA-256 fingerprint and version number are recorded for each one.
- Full history timeline and a per-leaflet audit trail.

### Approval workflow
`DRAFT → PENDING → APPROVED (scheduled) → ACTIVE → EXPIRED (automatic)`, with `PENDING → REJECTED`, `PENDING → DRAFT` (corrections requested) and `ACTIVE → REVOKED → (restore)`.
- Rejecting, requesting corrections, revoking and regenerating a QR code all **require a written reason**.
- **Separation of duties:** reviewers cannot approve a leaflet they registered or submitted. The exceptions are the `leaflets.approve-own` permission or the "allow self-approval" setting.
- Approved leaflets are locked. Replacing the document of an approved leaflet invalidates its QR code and sends it back for re-approval.
- Row locking stops two reviewers from acting on the same leaflet at once.

### QR codes
- 256-bit random tokens (`random_bytes`), base64url-encoded. Only the SHA-256 hash is used for lookup. The token is stored **encrypted** (with APP_KEY) so authorised staff can re-download the image. Sequential IDs are never used as credentials.
- Generated automatically on approval. Staff can preview, download PNG, print label sheets (small/medium/large, 1–48 per page) and download a **PDF verification certificate**.
- Regenerating a QR code (administrators only) invalidates **all** earlier codes, which then verify as INVALID ("superseded").

### Admin dashboard
Statistics counted from the database: total, active, pending, rejected, expired and revoked leaflets, plus total, successful and invalid verifications. Charts: verification activity (30 days), registrations (12 months) and status distribution. Also shows recent leaflets, recent verifications, recent admin activity and the approval queue. Staff see figures for their own leaflets only.

### Administrative modules
- **Staff management:** create and edit accounts, activate/deactivate (deactivation ends the user's sessions), assign a role plus individual permissions, reset passwords. Only a Super Administrator can grant the Super Administrator role or privileged permissions.
- **Roles & permissions:** 24 granular permissions in 6 groups. Create custom roles. System roles cannot be deleted.
- **Categories:** create, edit, activate/deactivate. Categories in use cannot be deleted.
- **Verification history:** search, filter by result, method and date, and a detail view.
- **Audit logs:** user, action, affected resource, old/new values, IP and user agent. Passwords and tokens are never stored.
- **Reports:** leaflet registration, verification, expired, revoked, staff activity and approval reports. Filters include date range, category, status, department, result, method and decision. **CSV and PDF exports use the same filters as the screen.** CSV cells are protected against spreadsheet formula injection.
- **Settings:** institution name, logo, address, email, phone, website, portal title and tagline, colours, footer, reference prefix and digits, self-approval toggle.

### Security
CSRF protection on all forms. Validation through Form Requests. Authorisation through Policies and Gates plus permission middleware. Mass-assignment protection: workflow fields are never fillable. Eloquent/PDO parameter binding against SQL injection. Blade escaping against XSS. Private file storage. UUIDs instead of IDs in admin URLs. Rate limits on login (5 per minute), password reset and verification. Security headers (`nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`). Passwords hashed with bcrypt. Inactive users are blocked at login and on every request. Password-reset responses do not reveal whether an account exists.

---

## 6. Automated tests

`php artisan test`: **102 tests, 374 assertions, all passing**. They run against an in-memory SQLite database, so no MySQL is needed.

| Suite | Covers |
|---|---|
| `AuthenticationTest` | Admin login, staff login, wrong password, inactive accounts, session kill on deactivation, login throttling, logout, guest redirects, password reset, password hashing, no secrets in audit logs |
| `PermissionTest` | Restricted modules for staff, full access for super admin, granular permissions vs roles, custom roles, staff can only see their own leaflets, no privilege escalation, deactivate/reset password, system roles protected |
| `LeafletManagementTest` | Registration with upload, register + submit in one step, validation, file type and size rules, sequential reference numbers, configurable prefix, skipping existing numbers, duplicate prevention, edit and document replacement, approved records locked, search and filters, archive/restore rules, UUID routing, private document access |
| `ApprovalWorkflowTest` | Submit, approve → QR generated, scheduled activation, self-approval blocked or allowed by permission/setting, rejection reason required, correction loop, revoke/restore, staff cannot revoke, invalid transitions, automatic expiry, history recorded |
| `QrCodeTest` | Token randomness and hash-only lookup, uniqueness, QR URL, PNG download, labels and certificate, no QR before approval, regeneration invalidates old codes, document replacement invalidates QR |
| `VerificationTest` | Public access, dynamic branding, valid (reference and QR), input normalisation, expired, valid through expiry date, revoked, invalid and malformed input, pending, draft, rejected, scheduled, tampered document hash, archived leaflets, logging metadata, no internal data exposed, public document rules, rate limiting |
| `ReportTest` | All six reports, CSV filters, verification filters, revoked report, PDF export, staff activity counts, CSV injection, unknown report type, staff access denied |
| `AdminModulesTest` | Dashboard figures from the database, category CRUD and in-use protection, inactive categories, settings and logo, staff-scoped verification history, audit diffs, every admin page renders |

---

## 7. Project structure (key files)

```
app/Enums/                       LeafletStatus, VerificationResult, VerificationMethod
app/Services/                    LeafletService, LeafletWorkflowService, QrCodeService,
                                 ReferenceNumberGenerator, SettingsService, AuditLogger,
                                 DashboardService, Reports/ReportService,
                                 Verification/VerificationService (+ VerificationOutcome)
app/Policies/                    LeafletPolicy, UserPolicy, LeafletCategoryPolicy, VerificationLogPolicy
app/Support/Permissions.php      Permission catalogue and default role grants
app/Http/Requests/               Form Requests (leaflets, admin, auth, public verify)
app/Http/Controllers/            PublicController, Auth/*, Admin/*
resources/views/components/      Layouts (admin, public, auth) and reusable UI components
resources/views/public/          Homepage and verification result
resources/views/admin/           Dashboard and all admin modules
resources/views/pdf/             Certificate, report and demo-leaflet PDF templates
resources/js/                    app.js (UI + charts), scanner.js (QR scanner)
routes/web.php, routes/console.php
tests/Feature/                   Automated tests
```
