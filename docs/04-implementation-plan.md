# 04 — Implementation Plan

Online School Fee Payment System with KHQR/Bakong

> **Verification legend:** [PLANNED] · [VERIFIED-INSPECTION] · [VERIFIED-TEST] · [UNVERIFIED]. Unexecuted tests = **"Not run"**.

## How each phase is delivered

For every phase: (1) explain goal, (2) inspect relevant code, (3) list planned file changes, (4) implement only the approved phase, (5) run checks/tests, (6) report honestly, (7) update `progress.md`, (8) **stop and wait** for approval before the next phase.

## Phase overview and dependencies

```mermaid
flowchart TD
    P0[Phase 0: Environment fix] --> P1[Phase 1: Auth foundation]
    P1 --> P2[Phase 2: Roles + authorization]
    P2 --> P3[Phase 3: Domain schema]
    P3 --> P4[Phase 4: Admin student mgmt]
    P3 --> P5[Phase 5: Terms/Fees + assignment]
    P4 --> P6[Phase 6: Student dashboard]
    P5 --> P6
    P6 --> P7[Phase 7: Simulated payment + receipt]
    P7 --> P8[Phase 8: Cash payment + history]
    P8 --> P9[Phase 9: Hardening + tests]
    P9 --> P10[Phase 10: Final docs]
```

`Phase 3` decisions resolved: **USD** (D1) and **classes lookup table** (D7). MySQL verification (D2) is still pending. `Phase 1` required **D4** (resolved). `Phase 0` required **D2/D3** (D3 resolved).

## Phase details

### Phase 0 — Environment fix (no application code)
Goal: make the database reachable so any data feature can work.
Tasks:
- Enable `pdo_mysql` (and `pdo_sqlite` for tests) in `php.ini`.
- Point `.env` at MySQL; create the database; keep secrets out of git/docs.
- Run `php artisan migrate` on the default migrations.
Checkpoints: `PDO::getAvailableDrivers()` lists `mysql`; `php artisan migrate:status` succeeds.
Status: **Partial** — `pdo_mysql`/`pdo_sqlite` enabled and SQLite migrations pass; MySQL connection/migrations pending owner `DB_*` in `.env`. **[VERIFIED-TEST / UNVERIFIED]**

### Phase 1 — Auth foundation
Goal: match the Next.js frontend's expectations.
Tasks:
- `composer require laravel/sanctum`; `php artisan install:api` (or Breeze api stack).
- `composer require laravel/breeze --dev` + `php artisan breeze:install api` (pending D4).
- Configure `FRONTEND_URL`, CORS/stateful domains, `SANCTUM_STATEFUL_DOMAINS`.
- Set `frontend/.env.local` with `NEXT_PUBLIC_BACKEND_URL` (not committed).
Checkpoints: register → login → `/api/user` → logout work from the browser; frontend auth pages function.
Status: **Done (server-side verified)** — live HTTP flow passed (register 204, `/api/user` 200, logout 204, then 401); browser-level `axios@0.32` flow still manual. **[VERIFIED-TEST / UNVERIFIED]**

### Phase 2 — Roles and authorization
Goal: two roles, backend-enforced, student-only registration.
Tasks: add `role` column + `Role` enum; `role:admin` middleware; registration forces `student`; seed one Admin; policy stubs.
Checkpoints: AC-001 passes; student blocked from admin endpoints.
Status: **Done** — 14 tests pass (28 assertions); live guest 401 and role checks passed. **[VERIFIED-TEST]**

### Phase 3 — Domain schema (USD, class lookup table)
Status: **Done on SQLite** — 7 migrations, 7 models, factories, idempotent `DemoDataSeeder`; **24 tests pass**; Pint passes. MySQL migration/verification pending D2.
Goal: tables for students, classes, terms, fees, assignments, payments, receipts.
Tasks: migrations + models + relationships + factories/seeders with dummy data; unique constraints for BR-07.
Checkpoints: `migrate` + `db:seed` yield dummy students/fees; ER matches `03-system-design.md`.
Scope note: no new HTTP endpoints or screens in this phase; those start in Phase 4.

### Phase 4 — Admin student management
Goal: CRUD + safe account linking (never ID-card alone).
Checkpoints: AC-003; profile-without-account supported (BR-04).

### Phase 5 — Terms/fees + assignment
Checkpoints: AC-004; server-sourced amount/currency (BR-06).

### Phase 6 — Student dashboard
Checkpoints: AC-002; only own fees visible.

### Phase 7 — Simulated payment + receipt
Goal: clearly labelled "DEMO ONLY" flow; one payment settles one fee; receipt on success.
Checkpoints: AC-005, AC-006, AC-009.

### Phase 8 — Cash payment + history
Checkpoints: AC-007 implicitly covered; admin records cash; student sees history.

### Phase 9 — Hardening + tests
Tasks: authorization tests, payment-integrity tests, double-settle test; fill `05-test-plan.md` Actual results.

### Phase 10 — Final docs
Finalise `06`/`07` and `progress.md` with real evidence.

## Guardrails for all phases

- Inspect before editing; preserve existing work; never recreate `backend/`/`frontend/`.
- Never `npm audit fix --force`; never destructive DB commands without approval.
- Never commit `.env`/`.env.local`; never expose secrets.
- Do not claim a test passed unless it was actually run.
