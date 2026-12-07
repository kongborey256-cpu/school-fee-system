# 05 — Test Plan

Online School Fee Payment System with KHQR/Bakong

> **Status of this document:** All planned tests are **Not run** unless explicitly stated. No application tests have been executed, because the application features do not exist yet and the database driver is not enabled.
>
> **Verification legend:** [PLANNED] · [VERIFIED-INSPECTION] · [VERIFIED-TEST] · [UNVERIFIED]. Unexecuted tests = **"Not run"**.

## 1. Test approach

- **Backend feature tests** (PHPUnit, Laravel's `php artisan test`) for auth, roles, ownership, and payment integrity.
- **Manual/browser checks** for the Next.js UI flows.
- **Command checks** for environment/dependency readiness.

Current environment checks already executed (not application tests):

| ID | Check | Command | Result |
|---|---|---|---|
| ENV-01 | PDO drivers available | `php -r "var_dump(PDO::getAvailableDrivers());"` | **PASS** — `mysql`, `sqlite` [VERIFIED-TEST] |
| ENV-02 | Backend dependency advisories | `composer audit` | No advisories [VERIFIED-TEST] |
| ENV-03 | Frontend dependency advisories | `npm audit` | 30 vulns (2 critical, 18 high) [VERIFIED-TEST] |
| ENV-04 | Backend migration status | `php artisan migrate` | **PASS** on SQLite; MySQL **Not run** (credentials pending) [VERIFIED-TEST / UNVERIFIED] |
| ENV-05 | Backend test suite | `php artisan test` | **PASS** — 24 tests, 61 assertions [VERIFIED-TEST] |
| ENV-06 | Backend code style | `vendor\bin\pint --test` | **PASS** [VERIFIED-TEST] |
| ENV-07 | Frontend production build | `npm run build` | **PASS** [VERIFIED-TEST] |
| ENV-08 | Live SPA auth flow | `artisan serve` + HTTP requests | **PASS** — register 204, `/api/user` 200 `role: student`, logout 204, then 401 [VERIFIED-TEST] |
| ENV-09 | CORS for frontend | HTTP request with `Origin: http://localhost:3000` | **PASS** — allow-origin + credentials [VERIFIED-TEST] |

## 2. Functional tests

| ID | Test | Expected result | Actual result |
|---|---|---|---|
| FT-001 | Register a new user | Account created; role = student | **PASS** — feature test + live HTTP [VERIFIED-TEST] |
| FT-002 | Log in with valid credentials | Authenticated; `/api/user` returns user | **PASS** — feature test [VERIFIED-TEST] |
| FT-003 | Log out | Session ends; protected page redirects to login | **PASS** — feature test + live HTTP [VERIFIED-TEST] |
| FT-004 | Register with attempted `role=admin` in payload | Server ignores/forces `student` | **PASS** — feature test + live HTTP [VERIFIED-TEST] |
| FT-005 | Admin creates student (name, ID card, class) | Student stored and listed | **Not run** |
| FT-006 | Admin edits/deactivates student | Changes persisted | **Not run** |
| FT-007 | Admin creates term | Term stored | **Not run** |
| FT-008 | Admin creates fee (amount, currency) | Fee stored | **Not run** |
| FT-009 | Admin assigns fee to student | Assignment appears on student dashboard | **Not run** |
| FT-010 | Student dashboard loads | Shows only own assigned fees | **Not run** |
| FT-011 | Student starts simulated payment | "DEMO ONLY" label visible; flow proceeds | **Not run** |
| FT-012 | Simulated payment completes | Assignment → paid; receipt created | **Not run** |
| FT-013 | Student views payment history | Lists own payments only | **Not run** |
| FT-014 | Student views receipt | Receipt renders/downloads | **Not run** |
| FT-015 | Admin records cash payment | Assignment → paid; receipt created | **Not run** |
| FT-016 | Receipt only after success | No receipt for failed attempt | **Not run** |

## 3. Authorization tests

| ID | Test | Expected result | Actual result |
|---|---|---|---|
| AT-001 | Student calls admin-only endpoint (`GET /api/admin/ping`) | 403 Forbidden | **PASS** [VERIFIED-TEST] |
| AT-002 | Student calls another student's `GET /api/student/fees` | 403/404; no foreign data | **Not run** (endpoint not built) |
| AT-003 | Student calls `POST /api/payments/simulate` for another student's assignment | 403/404 | **Not run** (endpoint not built) |
| AT-004 | Student views another student's receipt | 403/404 | **Not run** (endpoint not built) |
| AT-005 | Guest calls protected endpoint (`/api/user`, `/api/admin/ping`) | 401 Unauthenticated | **PASS** [VERIFIED-TEST] |
| AT-006 | Admin accesses admin endpoint | 200 | **PASS** [VERIFIED-TEST] |
| AT-007 | Student cannot self-assign Admin (registration payload) | Role stays `student` | **PASS** [VERIFIED-TEST] |

## 4. Payment integrity tests

| ID | Test | Expected result | Actual result |
|---|---|---|---|
| PT-001 | Pay an already-paid assignment | 409 Conflict; no second payment | **Not run** |
| PT-002 | Two concurrent settlement attempts | Exactly one succeeds (unique constraint/transaction) | **Not run** |
| PT-003 | Client sends a different amount/currency | Server ignores; uses fee record | **Not run** |
| PT-004 | Payment amount equals fee amount | Stored amount matches server fee | **Not run** |
| PT-005 | Receipt number unique | Duplicate receipt impossible | **Not run** |
| PT-006 | Edit fee amount after payment | Existing payment/receipt unchanged | **Not run** |
| PT-007 | Edit student details after payment | Payment history still resolves correctly | **Not run** |
| PT-008 | Simulated path in production config | Simulation disabled/rejected | **Not run** |
| PT-009 | Failed payment attempt | No receipt; assignment stays unpaid | **Not run** |

## 4.1 Domain schema tests (Phase 3)

| ID | Test | Expected | Actual |
|---|---|---|---|
| DS-001 | Student profile without a login account | Allowed; `user_id` null | **PASS** [VERIFIED-TEST] |
| DS-002 | Student ↔ user/class relationships | Correct models returned | **PASS** [VERIFIED-TEST] |
| DS-003 | Duplicate ID card number | DB rejects | **PASS** [VERIFIED-TEST] |
| DS-004 | Fee currency default | `USD` | **PASS** [VERIFIED-TEST] |
| DS-005 | Duplicate student/fee assignment | DB rejects | **PASS** [VERIFIED-TEST] |
| DS-006 | Second payment for one assignment | DB rejects (BR-07 groundwork) | **PASS** [VERIFIED-TEST] |
| DS-007 | Payment ↔ receipt relationships | Correct models returned | **PASS** [VERIFIED-TEST] |
| DS-008 | Term ↔ fee relationship | Correct models returned | **PASS** [VERIFIED-TEST] |
| DS-009 | Demo seeder counts | 2 classes, 1 term, 2 fees, 2 students, 3 assignments, 1 payment, 1 receipt | **PASS** [VERIFIED-TEST] |
| DS-010 | Seeder idempotency | Second run creates no duplicates | **PASS** [VERIFIED-TEST] |

## 5. Test execution summary (2026-10-25)

| Run | Command | Result |
|---|---|---|
| Backend suite | `php artisan test` | **24 passed, 61 assertions** [VERIFIED-TEST] |
| Migrations + seed | `php artisan migrate` + `db:seed` | 7 tables created; seeder completed; counts stable on re-run [VERIFIED-TEST] |
| Style | `vendor\bin\pint --test` | **passed** [VERIFIED-TEST] |
| Frontend build | `npm run build` | **passed** [VERIFIED-TEST] |
| Live auth flow | `artisan serve` + HTTP | register 204 → `/api/user` 200 (`role: student`) → logout 204 → 401 [VERIFIED-TEST] |
| Live authorization | `artisan serve` + HTTP | guest `/api/user` 401, guest `/api/admin/ping` 401, CORS headers correct [VERIFIED-TEST] |

Required tests from the milestone are all **Pass**: valid login, invalid login, unauthenticated access, student denied admin endpoint, student cannot self-assign Admin.

## 6. Test data

Dummy students only (no real personal data). Example fixtures to be created in seeders during Phase 3: two students, one class, one term, two fees, one assignment each.

## 7. Entry / exit criteria

- **Entry:** environment checks (ENV-01…04) pass; Phase 3 schema exists.
- **Exit:** all FT/AT/PT tests run with results recorded; no critical/high failures outstanding.
