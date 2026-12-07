# Progress Log

Online School Fee Payment System with KHQR/Bakong

> **Verification legend:** [PLANNED] · [VERIFIED-INSPECTION] · [VERIFIED-TEST] · [UNVERIFIED]. Unexecuted tests = **"Not run"**.
>
> Last updated: 2026-10-25

## Milestone 1 — Environment, database connectivity, authentication

### Completed

- Enabled `pdo_mysql`, `pdo_sqlite`, and `sqlite3` in `C:\php\php.ini` (backup taken). `PDO::getAvailableDrivers()` now returns `mysql` and `sqlite`. **[VERIFIED-TEST]**
- Installed `laravel/sanctum` v4.3.3 and `laravel/breeze` v2.4.2 (dev); ran `breeze:install api`. **[VERIFIED-TEST]**
- Auth endpoints available: `POST /register`, `POST /login`, `POST /logout`, `GET /api/user`, `GET /sanctum/csrf-cookie`. **[VERIFIED-TEST]**
- Two roles implemented: `App\Enums\Role` (Admin, Student), `users.role` migration default `student`, `User` enum cast, `HasApiTokens`, factory `admin()` state. **[VERIFIED-TEST]**
- Backend authorization: `EnsureUserHasRole` middleware, `role` alias, admin-only `GET /api/admin/ping`. **[VERIFIED-TEST]**
- Public registration always creates a Student (explicit assignment, DB default, and `role` is not mass-assignable). **[VERIFIED-TEST]**
- Interactive `php artisan admin:create` command (name/email prompts, hidden password + confirmation, never promotes an existing user without confirmation, never prints the password). Command is registered. **[VERIFIED-INSPECTION]**
- CORS configured for `http://localhost:3000` with credentials; Sanctum stateful domains cover localhost. **[VERIFIED-TEST]**
- Frontend `frontend/.env.local` created with `NEXT_PUBLIC_BACKEND_URL=http://localhost:8000` (git-ignored). **[VERIFIED-INSPECTION]**
- Dashboard displays the authenticated user's role. **[VERIFIED-INSPECTION]**
- Backend test suite: **14 passed, 28 assertions**. **[VERIFIED-TEST]**
- Pint style check: **passed**. **[VERIFIED-TEST]**
- Frontend production build: **passed** (`npm run build`). **[VERIFIED-TEST]**
- Live HTTP SPA flow on SQLite: register `204` → `/api/user` `200` with `role: student` → logout `204` → `/api/user` `401`. **[VERIFIED-TEST]**

### In progress

- **MySQL connectivity**: `backend/.env` still has `DB_CONNECTION=sqlite`. Awaiting the owner to set the local MySQL `DB_*` values.
- **Initial Admin account**: command is ready; the owner will run it after MySQL connectivity and migrations are verified and approved.

### Blocked

| Blocker | Evidence | Impact |
|---|---|---|
| MySQL credentials not set | `.env` still `DB_CONNECTION=sqlite` [VERIFIED-INSPECTION] | MySQL connection/migrations not run |
| Currency unconfirmed (D1) | — | Blocks money fields and Phase 3+ |

### Not started

- Phase 4 — Admin student management
- Phase 5 — Terms/fees + assignment
- Phase 6 — Student dashboard
- Phase 7 — Simulated payment + receipt
- Phase 8 — Cash payment + history
- Phase 9 — Hardening + remaining tests
- Phase 10 — Final docs

## Milestone 2 — Phase 3: Domain schema (USD, class lookup table)

### Completed

- Added enums: `StudentFeeStatus`, `PaymentMethod`, `PaymentStatus`. **[VERIFIED-TEST]**
- Added migrations: `classes`, `students`, `terms`, `fees`, `student_fees`, `payments`, `receipts`. **[VERIFIED-TEST]**
- Added constraints: unique class name; unique ID card; unique `(student_id, fee_id)` assignment; unique payment per assignment; unique receipt per payment; FKs with restrict/null/cascade. **[VERIFIED-TEST]**
- Added Eloquent models with relationships and casts (`SchoolClass`, `Student`, `Term`, `Fee`, `StudentFee`, `Payment`, `Receipt`). **[VERIFIED-TEST]**
- Added factories for every domain model. **[VERIFIED-TEST]**
- Added idempotent `DemoDataSeeder`: 2 classes, 1 term, 2 USD fees, 2 students (one without a login account), 3 assignments, 1 paid assignment with payment + receipt. **[VERIFIED-TEST]**
- Added 10 domain tests (relationships, uniqueness constraints, USD default, seeder counts, idempotency). **[VERIFIED-TEST]**
- Full backend suite: **24 passed, 61 assertions**. Pint: **passed**. **[VERIFIED-TEST]**
- Migrations + seeder run on the SQLite dev DB; the seeder was run twice with no duplicate growth. **[VERIFIED-TEST]**

### In progress

- **MySQL migration/verification**: `backend/.env` still has `DB_CONNECTION=sqlite`. Awaiting the owner's `DB_*` values.

### Blocked

| Blocker | Evidence | Impact |
|---|---|---|
| MySQL credentials not set | `.env` still `DB_CONNECTION=sqlite` [VERIFIED-INSPECTION] | MySQL migrations/verification not run |

### Not started

- Phase 4 — Admin student management
- Phase 5 — Terms/fees + assignment
- Phase 6 — Student dashboard
- Phase 7 — Simulated payment + receipt
- Phase 8 — Cash payment + history
- Phase 9 — Hardening + remaining tests
- Phase 10 — Final docs

### Scope note

Phase 3 is a schema milestone. There are **no new HTTP endpoints or frontend screens** in this phase; validation/authorization at the HTTP layer and all UI (including loading/error states) belong to Phases 4–6. Existing auth/role endpoints remain unchanged and passing.

### Evidence — Phase 3

| Command | Result |
|---|---|
| `php artisan migrate --force` | 7 new tables created on SQLite **[VERIFIED-TEST]** |
| `php artisan db:seed --force` | `DemoDataSeeder` completed **[VERIFIED-TEST]** |
| `php artisan db:seed --force` (second run) | Completed; counts unchanged (idempotent) **[VERIFIED-TEST]** |
| `php artisan tinker --execute="..."` | classes 2, terms 1, fees 2, students 2, student_fees 3, payments 1, receipts 1 **[VERIFIED-TEST]** |
| `php artisan test` | **24 passed, 61 assertions** **[VERIFIED-TEST]** |
| `vendor\bin\pint --test` | passed **[VERIFIED-TEST]** |

### Test results — Phase 3

| Test | Result |
|---|---|
| Student can exist without a login account (BR-04) | **Pass** |
| Student ↔ user/class relationships | **Pass** |
| ID card number uniqueness | **Pass** |
| Fee currency defaults to USD | **Pass** |
| One assignment per student/fee | **Pass** |
| One payment per assignment (BR-07 groundwork) | **Pass** |
| Payment ↔ receipt relationships | **Pass** |
| Term ↔ fee relationship | **Pass** |
| Demo seeder creates expected dummy data | **Pass** |
| Demo seeder is idempotent | **Pass** |

## Milestone 3 — Admin student management (Phase 4 slice)

> Added 2026-11-29.

### Completed

- Backend `StudentController` with admin-only `GET/POST/PATCH/DELETE /api/students` (search by name/ID card, optional `class_id` filter, soft delete). **[VERIFIED-TEST]**
- `StoreStudentRequest` / `UpdateStudentRequest` validation (unique ID card, class must exist, admin + active user). **[VERIFIED-TEST]**
- Payload includes `class_name`, `has_account`, and linked `account_email`. **[VERIFIED-TEST]**
- Audit logs for `student.created`, `student.updated`, `student.deleted`. **[VERIFIED-TEST]**
- 6 new feature tests cover CRUD, duplicate ID card, unknown class, search, soft delete, and non-admin denial. **[VERIFIED-TEST]**
- Full backend suite: **70 passed, 278 assertions**. Pint: **passed**. **[VERIFIED-TEST]**
- Frontend `/students` page: create/edit form, class selector, search, remove, loading/error/unauthorized states. **[VERIFIED-TEST]**
- Admin navigation now includes **Students** (desktop + responsive). **[VERIFIED-INSPECTION]**
- Fixed `frontend/jsconfig.json` alias config (`baseUrl` + `@/* -> ./src/*`); production build previously failed on `@/` imports. **[VERIFIED-TEST]**
- Frontend `npm run lint` and `npm run build` pass; `/students` route generated. **[VERIFIED-TEST]**

### Not included

- Account-to-student linking (FR-014/D6 still pending; `has_account` is read-only for now).
- Fee assignment and payments (next modules).

## Milestone 4 — Fee assignment + student fee view

> Added 2026-11-29.

### Completed

- Migration `2026_11_29_000000_extend_student_fees_for_fee_structures`: `student_fees` now supports `fee_structure_id`, snapshotted `amount_minor`/`currency`, unique `(student_id, fee_structure_id)`; legacy `fee_id` made nullable (legacy rows preserved). **[VERIFIED-TEST]**
- `StudentFee` model exposes snapshot helpers (`feeName`, `amountDecimal`, `currencyCode`) and a `feeStructure` relationship. **[VERIFIED-TEST]**
- Admin API: `GET/POST/DELETE /api/student-fees` (list with year/class/status/search filters, bulk assign, remove unpaid only). Assignments copy amount/currency from the fee structure and record audit logs. **[VERIFIED-TEST]**
- Student API: `GET /api/student/fees` returns only the signed-in student's assignments, with receipt info. **[VERIFIED-TEST]**
- Class integrity: students can only be assigned to fee structures for their own class. **[VERIFIED-TEST]**
- 7 new feature tests; full backend suite: **77 passed, 317 assertions**; Pint **passed**. **[VERIFIED-TEST]**
- Frontend admin **Fees** page (`/fees`): year/class/fee-structure pickers, student multi-select, bulk assign, assignment table with remove. **[VERIFIED-TEST]**
- Frontend student **My Fees** page (`/my-fees`): totals, fee list, status, receipt number; unlinked-account message. **[VERIFIED-TEST]**
- Navigation updated: admins see **Fees**, students see **My Fees**. **[VERIFIED-INSPECTION]**
- Frontend lint and build pass; `/fees` and `/my-fees` routes generated. **[VERIFIED-TEST]**

### Not included

- Payment recording (cash) and the demo online payment flow.
- Student account linking (D6 still pending).

## Verification status summary

| Category | Items |
|---|---|
| **Verified by test execution** | PDO drivers; **77 backend tests (317 assertions)**; Pint; frontend lint/build; live register/login-session/logout HTTP flow; CORS headers; guest 401 on `/api/user` and `/api/admin/ping`; all Phase 3 migrations, constraints, relationships, and seeder behaviour; admin student management and fee assignment endpoints |
| **Verified by inspection** | Routes, role enum/migration/middleware, admin command registration, `.env.local`, dashboard role display, config files, domain models/factories/seeders |
| **Unverified** | **MySQL connection/migrations (awaiting `DB_*`)**; browser-level cookie flow through `axios@0.32.0`; execution of `admin:create` (intentionally not run); student account linking, payments, receipts, and payment history (not implemented) |

## Evidence — commands actually run

| Command | Where | Result |
|---|---|---|
| `php -v`, `composer -V`, `node -v`, `npm -v` | root | PHP 8.5.10, Composer 2.10.3, Node 24.16.0, npm 10.9.4 **[VERIFIED-TEST]** |
| `composer show laravel/framework` | backend | v13.38.0 **[VERIFIED-TEST]** |
| `php -r "var_dump(PDO::getAvailableDrivers());"` (before) | root | `array(0) {}` **[VERIFIED-TEST]** |
| Edit `C:\php\php.ini` | system | enabled `pdo_mysql`, `pdo_sqlite`, `sqlite3` **[VERIFIED-TEST]** |
| `php -r "var_dump(PDO::getAvailableDrivers());"` (after) | root | `mysql`, `sqlite` **[VERIFIED-TEST]** |
| `composer require laravel/sanctum` | backend | sanctum v4.3.3 installed **[VERIFIED-TEST]** |
| `composer require laravel/breeze --dev` | backend | breeze v2.4.2 installed **[VERIFIED-TEST]** |
| `php artisan breeze:install api --no-interaction` | backend | auth scaffolding installed **[VERIFIED-TEST]** |
| `php artisan migrate --force` | backend | role migration applied (SQLite dev DB) **[VERIFIED-TEST]** |
| `php artisan test` | backend | **14 passed, 28 assertions** **[VERIFIED-TEST]** |
| `vendor\bin\pint --test` | backend | passed **[VERIFIED-TEST]** |
| `php artisan route:list` | backend | 14 routes incl. `/api/admin/ping`, `/api/user`, `/sanctum/csrf-cookie` **[VERIFIED-TEST]** |
| `php artisan admin:create --help` | backend | command registered **[VERIFIED-TEST]** |
| Live HTTP smoke (`artisan serve --port=8010`) | backend | `/up` 200; guest `/api/user` 401; guest `/api/admin/ping` 401; CSRF 204; CORS origin + credentials correct **[VERIFIED-TEST]** |
| Live SPA flow (register/login-session/logout) | backend | register 204; `/api/user` 200 `role: student`; logout 204; then 401 **[VERIFIED-TEST]** |
| `npm run build` | frontend | passed (after disabling `linebreak-style` for CRLF on Windows) **[VERIFIED-TEST]** |

## Test results — required tests

| Required test | Test location | Result |
|---|---|---|
| Valid login | `tests/Feature/Auth/AuthenticationTest.php` | **Pass** |
| Invalid login | `tests/Feature/Auth/AuthenticationTest.php` | **Pass** |
| Unauthenticated access | `tests/Feature/Authorization/RoleAuthorizationTest.php` | **Pass** |
| Student denied admin endpoint | `tests/Feature/Authorization/RoleAuthorizationTest.php` | **Pass** |
| Student cannot self-assign Admin | `tests/Feature/Auth/RegistrationRoleTest.php` (+ live HTTP) | **Pass** |
| Admin can access admin endpoint | `tests/Feature/Authorization/RoleAuthorizationTest.php` | **Pass** |

## Decisions

- **Resolved:** D1 (currency = **USD**), D3 (PDO extensions), D4 (Sanctum + Breeze), D7 (class = **lookup table**).
- **Pending:** D2 MySQL credentials, D5 Laravel Boost, D6 student-account linking, D8 receipt format, D9 axios upgrade, D10 backend git init.

## Manual verification steps (owner)

1. Set the local MySQL values in `backend/.env` (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). Do not commit this file.
2. Create the database if needed, then run from `backend/`: `php artisan config:clear`, `php artisan migrate`, `php artisan db:seed`.
3. Verify connectivity: `php artisan migrate:status` should list all migrations as `Ran`.
4. Verify Phase 3 data: `php artisan tinker --execute="echo json_encode(['classes'=>App\Models\SchoolClass::count(),'terms'=>App\Models\Term::count(),'fees'=>App\Models\Fee::count(),'students'=>App\Models\Student::count(),'student_fees'=>App\Models\StudentFee::count(),'payments'=>App\Models\Payment::count(),'receipts'=>App\Models\Receipt::count()]);"`
   Expected: `{"classes":2,"terms":1,"fees":2,"students":2,"student_fees":3,"payments":1,"receipts":1}`.
5. Start the backend: `php artisan serve` (http://localhost:8000).
6. Start the frontend: from `frontend/`, `npm run dev` (http://localhost:3000).
7. In the browser: register a new account, confirm the dashboard shows `(student)`, then log out and back in.
8. Create the first Admin only after steps 1–3 are verified and approved: `php artisan admin:create` (hidden password prompt + confirmation).

> Phase 3 has no new frontend screens. Loading/error states and admin/student UI begin in Phases 4–6.
