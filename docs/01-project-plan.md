# 01 — Project Plan

Online School Fee Payment System with KHQR/Bakong (coursework project)

> **Verification legend used across all docs**
>
> - **[PLANNED]** — required by the project but **not implemented** yet.
> - **[VERIFIED-INSPECTION]** — confirmed to exist by reading the repository (not executed).
> - **[VERIFIED-TEST]** — confirmed by actually running a command/test that passed.
> - **[UNVERIFIED]** — not confirmed; treated as unknown. No guessing.
> - Tests that have not been executed are labelled **"Not run"**.

## Document status

| Field | Value |
|---|---|
| Status | Draft for review |
| Author | Coursework developer (with AI mentor assistance) |
| Last updated | 2026-10-25 |
| Application code changed by this document | No |
| Currency | **Pending confirmation** — money fields not yet designed |

## 1. Problem statement

Students currently pay school fees in person at the finance counter, which requires travel, queuing, and staff time. There is no self-service way for a student to view outstanding fees or pay online, and finance staff record cash payments manually. The result is slow service, high counter load, and error-prone manual records.

This project delivers a web system where students can view their own fees and pay them online (QR-based via KHQR/Bakong), while the finance office retains the ability to record cash payments for students who cannot pay online. For the first version, online payment is an **explicitly simulated** flow — no real money moves.

## 2. Objectives

1. Allow a student to log in and see only their own assigned fees. **[PLANNED]**
2. Allow a student to complete a clearly labelled **simulated** online payment and receive a digital receipt. **[PLANNED]**
3. Allow an Admin to manage students (name, ID card number, class) and fees/terms. **[PLANNED]**
4. Allow an Admin to assign fees to students and record cash payments. **[PLANNED]**
5. Enforce two roles (Admin, Student) and record ownership **on the backend**, not just the UI. **[PLANNED]**
6. Never let public registration create an Admin. **[PLANNED]**
7. Prevent a fee from being settled twice. **[PLANNED]**
8. Produce SDLC documentation suitable for coursework assessment. **[IN PROGRESS]**

## 3. Stakeholders

| Stakeholder | Interest |
|---|---|
| Student | View own fees, pay online (simulated), get receipts, see payment history |
| Admin / Finance officer | Manage students, terms, fees; assign fees; record cash payments |
| Coursework assessor | Clear SDLC artefacts, demonstrable functionality, tested behaviour |
| Project developer | Deliver a working, defensible system within scope |
| School institution (context) | Reduced counter load, accurate records (context only for v1) |
| Bakong/KHQR provider (future) | Live payment integration — **out of scope for v1** |

## 4. Scope and limitations

### In scope (v1)

1. Login, registration, logout. **[PLANNED]**
2. Two roles: Admin and Student. **[PLANNED]**
3. Admin student management: name, ID card number, class. **[PLANNED]**
4. Admin term and fee management. **[PLANNED]**
5. Assignment of fees to students. **[PLANNED]**
6. Student dashboard showing only their own fees. **[PLANNED]**
7. Online payment workflow — **simulation first**, clearly labelled. **[PLANNED]**
8. Cash payment recording by Admin. **[PLANNED]**
9. Student payment history. **[PLANNED]**
10. Digital receipts for successful payments. **[PLANNED]**
11. Backend-enforced role and record ownership checks. **[PLANNED]**

### Out of scope (v1)

Attendance and grades; separate Parent accounts; payroll; partial payments; discounts; refunds; card payments; SMS/email reminders; advanced accounting reports; live KHQR/Bakong integration (separate future milestone).

### Current limitations (updated after Milestone 1)

- ~~Backend has no authentication~~ — **resolved**: Sanctum + Breeze api installed. **[VERIFIED-TEST]**
- ~~Frontend endpoints missing~~ — **resolved**: auth routes, `/api/user`, `/api/admin/ping`. **[VERIFIED-TEST]**
- **MySQL not connected yet** — `.env` still uses SQLite; awaiting local `DB_*`. **[UNVERIFIED]**
- Currency is confirmed as **USD**; classes use a lookup table. **[VERIFIED-INSPECTION]**
- ~~No PDO driver~~ — **resolved**: `mysql` + `sqlite` enabled. **[VERIFIED-TEST]**
- Frontend dependency tree still has 2 critical / 18 high advisories. **[VERIFIED-TEST]** (`npm audit`)
- Browser-level CSRF flow with `axios@0.32.0` is still unverified. **[UNVERIFIED]**

## 5. Risks

| ID | Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|---|
| R1 | No PDO driver → no DB, no sessions, no auth | High | Critical | Enable `pdo_mysql` (and `pdo_sqlite` for tests) before any data work (Phase 0) |
| R2 | Breeze/Sanctum not installed; frontend cannot authenticate | High | Critical | Install `laravel/breeze` (api) + `laravel/sanctum`; verify end-to-end |
| R3 | PHP 8.5 + Laravel 13 combination is very new | Medium | High | Pin known-good versions; verify by running commands after install |
| R4 | `axios@0.32` may not honour `withXSRFToken` in frontend | Medium | High | Confirm CSRF flow; consider axios ^1.x (needs approval) |
| R5 | Frontend security advisories (next critical CVEs) | Medium | High | Non-breaking `npm audit fix`; plan Next upgrade (needs approval) |
| R6 | Simulated payment mistaken for real integration | Medium | High | Prominent "DEMO ONLY" labelling; server-side simulation guard |
| R7 | Double-settling a fee due to race condition | Medium | High | DB unique constraint + transaction + status check |
| R8 | Student linking via ID-card knowledge only | Medium | High | Link by admin action / verified email; never ID-card alone |
| R9 | Backend not under git → risk of untracked changes | Medium | Medium | Initialise git or back up before edits (needs approval) |
| R10 | Currency unconfirmed blocks money design | High | Medium | Confirm currency before Phase 3 |

## 6. Milestones

| # | Milestone | Depends on | Status |
|---|---|---|---|
| M0 | Environment fixed (PDO driver, DB reachable) | — | **Partial** — PDO enabled; MySQL pending `DB_*` |
| M1 | Auth working end-to-end (login/register/logout) | M0 | **Complete (server-side)** — 14 tests pass |
| M2 | Roles + backend authorization working | M1 | **Complete** — role middleware + tests pass |
| M3 | Domain schema (students, classes, terms, fees, assignments) | M2, currency | **Complete on SQLite** — 24 tests pass; MySQL pending `DB_*` |
| M4 | Admin student management | M3 | **Not started** |
| M5 | Admin term/fee management + assignment | M3 | **Not started** |
| M6 | Student dashboard (own fees only) | M3 | **Not started** |
| M7 | Simulated payment + receipt | M6 | **Not started** |
| M8 | Cash payment recording + payment history | M7 | **Not started** |
| M9 | Authorization + payment-integrity tests passing | M8 | **Not started** |
| M10 | Deployment + maintenance docs finalised | M9 | **In progress** (this docs set) |

## 7. Assumptions

- Local development only for v1; no production hosting requirement.
- Dummy student data will be used during development.
- The Next.js frontend (Breeze Next) is the intended UI; the Laravel backend is the API/auth server.
- Payment is simulated; no provider credentials are needed for v1.
