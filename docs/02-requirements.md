# 02 — Requirements

Online School Fee Payment System with KHQR/Bakong

> **Verification legend**
> - **[PLANNED]** required but not implemented
> - **[VERIFIED-INSPECTION]** confirmed by reading code
> - **[VERIFIED-TEST]** confirmed by a command/test that ran
> - **[UNVERIFIED]** not confirmed
>
> Un-executed tests are marked **"Not run"** (see `05-test-plan.md`).

## 1. Functional requirements

Priorities: **M** = must have (v1), **S** = should have, **C** = could have.

### Authentication and roles

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-001 | Users can register with name, email, password. | M | [PLANNED] |
| FR-002 | Users can log in and log out. | M | [PLANNED] |
| FR-003 | Public registration always creates a **Student** role, never Admin. | M | [PLANNED] |
| FR-004 | The system supports exactly two roles: Admin and Student. | M | [PLANNED] |
| FR-005 | Role and ownership checks are enforced on the backend for every protected endpoint. | M | [PLANNED] |
| FR-006 | An Admin account is seeded/provisioned out-of-band (not via public registration). | M | [PLANNED] |
| FR-007 | Password reset is available. | S | [PLANNED] |

### Student management (Admin)

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-010 | Admin can create a student with name, ID card number, and class. | M | [PLANNED] |
| FR-011 | Admin can edit and (soft) remove a student. | M | [PLANNED] |
| FR-012 | Admin can list and search students. | S | [PLANNED] |
| FR-013 | A student profile may exist **without** a login account (for cash payment recording). | M | Schema supports it; admin UI in Phase 4 [VERIFIED-TEST / PLANNED] |
| FR-014 | Admin can link a login account to a student profile using a verified, non-guessable method (never ID-card alone). | M | [PLANNED] |

### Terms and fees (Admin)

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-020 | Admin can create/edit terms (e.g., academic period). | M | [PLANNED] |
| FR-021 | Admin can create/edit fees with an amount and currency sourced from server-side records. | M | Fee schema done (USD); admin UI in Phase 5 [VERIFIED-TEST / PLANNED] |
| FR-022 | Admin can assign a fee to one or more students. | M | [PLANNED] |
| FR-023 | An admin can see the settlement status of each assignment. | M | [PLANNED] |

### Student experience

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-030 | Student dashboard lists only the logged-in student's assigned fees. | M | [PLANNED] |
| FR-031 | Student sees each fee's amount, currency, term, and status (unpaid/paid). | M | [PLANNED] |
| FR-032 | Student can start an online payment for an unpaid fee. | M | [PLANNED] |
| FR-033 | The online payment flow is a clearly labelled simulation ("DEMO ONLY — No real payment is processed."). | M | [PLANNED] |
| FR-034 | Student views their own payment history. | M | [PLANNED] |
| FR-035 | Student can view/download a digital receipt for each successful payment. | M | [PLANNED] |

### Payments (Admin + system)

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-040 | Admin can record a cash payment against a student's assigned fee. | M | [PLANNED] |
| FR-041 | Payment amount and currency are taken from the server-side fee record, never from client input. | M | [PLANNED] |
| FR-042 | A successful (simulated) or recorded cash payment settles exactly one assigned fee for v1. | M | [PLANNED] |
| FR-043 | A fee must never be settled twice. | M | [PLANNED] |
| FR-044 | A receipt is issued only for a successful payment. | M | [PLANNED] |
| FR-045 | Payment history is preserved when student or fee details later change. | M | [PLANNED] |
| FR-046 | The simulated completion path is impossible to enable in production. | M | [PLANNED] |
| FR-047 | Payment provider credentials (if ever added) stay on the backend only. | M | [PLANNED] |

## 2. Non-functional requirements

| ID | Requirement |
|---|---|
| NFR-001 | Security: passwords hashed; sessions cookie-based (Sanctum SPA) with CSRF protection. |
| NFR-002 | Authorization: server-side enforcement; UI hiding is not sufficient. |
| NFR-003 | Data integrity: money stored with correct precision; fee settlement guarded by DB constraints + transactions. |
| NFR-004 | Maintainability: follow Laravel and Next.js conventions; changes are small and reviewable. |
| NFR-005 | Testability: backend feature tests cover authorization and payment integrity. |
| NFR-006 | Traceability: every requirement maps to at least one test or checkpoint. |
| NFR-007 | Usability: clear error messages; the simulated payment is unmistakably labelled. |
| NFR-008 | Performance: pages respond within ~2s locally with dummy data. |
| NFR-009 | Portability: runs on Windows PowerShell dev environment (PHP 8.5, Node 24). |
| NFR-010 | Secret handling: `.env`/`.env.local` never committed or copied into docs. |

## 3. Business rules

| ID | Rule |
|---|---|
| BR-01 | Public registration must never create an Admin user. |
| BR-02 | A student can access only their own records. |
| BR-03 | Account-to-student linking must not rely only on knowing another student's ID card number. |
| BR-04 | Student profiles may exist without login accounts so Admin can record their cash payments. |
| BR-05 | For v1, one successful full payment settles one assigned fee. |
| BR-06 | Payment amount and currency come from server-side records. |
| BR-07 | A fee must not be settled twice. |
| BR-08 | Receipts are issued only for successful payments. |
| BR-09 | Payment history is preserved when student or fee details change. |
| BR-10 | Currency must be confirmed before money fields are implemented. **← PENDING** |
| BR-11 | Simulated payments are demo-only and must not be usable in production. |
| BR-12 | A future live integration must verify provider transaction details before settling a fee. |

## 4. Acceptance criteria

| ID | Criterion | Linked requirements |
|---|---|---|
| AC-001 | A new registration results in a user whose role is `student`. | FR-003, BR-01 |
| AC-002 | A Student calling another student's fee/payment endpoint receives 403/404, not data. | FR-005, FR-030, BR-02 |
| AC-003 | An Admin can create a student profile, then link an account through a verified method. | FR-010, FR-014, BR-03, BR-04 |
| AC-004 | Admin can create a term, a fee, and assign it; the student sees it. | FR-020–FR-022, FR-030 |
| AC-005 | Completing the labelled simulation marks exactly that assignment paid and produces one receipt. | FR-032, FR-033, FR-042, FR-044 |
| AC-006 | Attempting to pay/record the same assignment twice is rejected. | FR-043, BR-07 |
| AC-007 | Client-supplied amount is ignored; server amount/currency are used. | FR-041, BR-06 |
| AC-008 | Payment records remain readable after editing the student or fee. | FR-045, BR-09 |
| AC-009 | Changing an assignment to unpaid is not possible via the simulated path. | FR-046, BR-11 |

## 5. Current state after Milestone 1 (2026-10-25)

| Area | Requirement | Status |
|---|---|---|
| Auth (login/register/logout) | FR-001/002 | **Implemented** — Sanctum + Breeze api **[VERIFIED-TEST]** |
| Roles | FR-004 | **Implemented** — enum, migration, middleware **[VERIFIED-TEST]** |
| API for frontend | FR-001… | **Implemented** — `routes/api.php`, `/api/user`, `/api/admin/ping` **[VERIFIED-TEST]** |
| Backend authorization | FR-005 | **Implemented** — `role` middleware + admin-only endpoint **[VERIFIED-TEST]** |
| Student-only registration | FR-003 | **Implemented** — explicit assignment + non-mass-assignable role **[VERIFIED-TEST]** |
| Initial Admin | FR-006 | **Command ready** — `admin:create`; not executed by design **[VERIFIED-INSPECTION]** |
| Database | — | PDO `mysql` + `sqlite` enabled; **MySQL connection pending `DB_*` in `.env`** **[VERIFIED-TEST / UNVERIFIED]** |
| Domain schema | FR-010+ | **Implemented** — classes, students, terms, fees, student_fees, payments, receipts **[VERIFIED-TEST]** |
| Domain CRUD/UI | FR-010+ | **Not implemented** — Phases 4–8 **[PLANNED]** |

### Requirement status after Milestone 1

| Requirement | Status |
|---|---|
| FR-001 register | Done **[VERIFIED-TEST]** |
| FR-002 login/logout | Done **[VERIFIED-TEST]** |
| FR-003 student-only registration | Done **[VERIFIED-TEST]** |
| FR-004 two roles | Done **[VERIFIED-TEST]** |
| FR-005 backend role/ownership checks | Role checks done; ownership checks come with domain records **[PLANNED]** |
| FR-006 initial Admin | Command done; account not created **[VERIFIED-INSPECTION]** |
| FR-007 password reset | Routes/scaffold done (Breeze tests) **[VERIFIED-TEST]** |
| FR-010–FR-046 | Not started **[PLANNED]** |

## 6. Decisions still needing confirmation

| # | Decision | Status |
|---|---|---|
| D1 | Currency: USD, KHR, or both? | **Resolved — USD** |
| D2 | MySQL local credentials (`DB_*` in `.env`) | **Pending owner action** |
| D3 | Enable `pdo_mysql` / `pdo_sqlite` in `php.ini` | **Resolved** — enabled |
| D4 | Install `laravel/breeze` (api) + `laravel/sanctum` | **Resolved** — installed |
| D5 | Install Laravel Boost per `backend/AGENTS.md`? | **Pending** |
| D6 | How does a student obtain a login account? | **Pending** — blocks Phase 2/4 linking |
| D7 | Is `class` free text or a lookup table? | **Resolved — lookup table (`classes`)** |
| D8 | Receipt format: printable HTML/in-app, or PDF? | **Pending** — blocks Phase 7 |
| D9 | Upgrade axios to ^1.x and apply non-breaking `npm audit fix`? | **Pending** — server-side flow verified; browser flow unverified |
| D10 | Should the backend be initialised as a git repository? | **Pending** |
