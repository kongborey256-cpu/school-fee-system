# 06 — Deployment Plan

Online School Fee Payment System with KHQR/Bakong

> **Verification legend:** [PLANNED] · [VERIFIED-INSPECTION] · [VERIFIED-TEST] · [UNVERIFIED]. Unexecuted tests = **"Not run"**.

> This plan targets **local demonstration** for coursework v1. Production hosting is not required. The payment flow is simulated and must never be presented as a live payment service.

## 1. Environment configuration

### Required environment variables (names only — never commit values)

Backend (`backend/.env`):
- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `SESSION_DRIVER`, `SESSION_DOMAIN`
- `SANCTUM_STATEFUL_DOMAINS`, `FRONTEND_URL`
- `CACHE_STORE`, `QUEUE_CONNECTION`

Frontend (`frontend/.env.local`):
- `NEXT_PUBLIC_BACKEND_URL`

> `.env` and `.env.local` are git-ignored in both projects [VERIFIED-INSPECTION]. They must never be copied into docs or committed.

### Verified toolchain [VERIFIED-TEST]

| Tool | Version |
|---|---|
| PHP | 8.5.10 |
| Composer | 2.10.3 |
| Node | 24.16.0 |
| npm | 10.9.4 |
| Laravel | 13.38.0 |

### Prerequisites status after Milestone 1

- **PDO drivers enabled** — `mysql` and `sqlite` available. **[VERIFIED-TEST]**
- **Sanctum v4.3.3 + Breeze v2.4.2 installed**; auth endpoints available. **[VERIFIED-TEST]**
- **MySQL not yet connected** — `backend/.env` still `DB_CONNECTION=sqlite`. **[UNVERIFIED]**
- **Domain schema implemented** (7 tables) and seeded on SQLite. **[VERIFIED-TEST]**
- **Frontend `.env.local` created** with `NEXT_PUBLIC_BACKEND_URL`. **[VERIFIED-INSPECTION]**
- **Frontend build passes** (`npm run build`). **[VERIFIED-TEST]**

## 2. Deployment checklist

- [x] Enable `pdo_mysql` (and `pdo_sqlite` for tests) in `php.ini`. **[VERIFIED-TEST]**
- [x] Confirm currency (D1) — **USD**. **[VERIFIED-INSPECTION]**
- [ ] Configure `.env` for MySQL (D2); create database. **(pending owner)**
- [x] `composer install` / dependency install (no `--ignore-platform-reqs`).
- [x] `php artisan key:generate` (already set).
- [x] Install Sanctum/Breeze api and publish config/migrations. **[VERIFIED-TEST]**
- [x] Domain migrations + seeder on SQLite. **[VERIFIED-TEST]**
- [ ] `php artisan migrate --seed` on MySQL (SQLite passes; MySQL pending).
- [x] Configure `SANCTUM_STATEFUL_DOMAINS` + `FRONTEND_URL` for `localhost:3000`.
- [x] Create `frontend/.env.local` with `NEXT_PUBLIC_BACKEND_URL=http://localhost:8000`.
- [x] `npm install` (no `audit fix --force` used).
- [x] `npm run build` succeeds. **[VERIFIED-TEST]**
- [ ] Start backend: `php artisan serve`. **(manual)**
- [ ] Start frontend: `npm run dev`. **(manual)**
- [ ] Browser smoke-test register → login → dashboard → logout. (server-side flow passed)
- [ ] Confirm "DEMO ONLY" label on the payment screen. (Phase 7)

## 3. Security checks

| Check | Status |
|---|---|
| `.env` / `.env.local` ignored by git | [VERIFIED-INSPECTION] |
| Passwords hashed (`password => hashed` cast) | [VERIFIED-INSPECTION] |
| Role checks enforced server-side | **Implemented** (`role` middleware) **[VERIFIED-TEST]** |
| Ownership checks enforced server-side | [PLANNED] (needs domain records) |
| CSRF protection via Sanctum SPA | **Implemented** **[VERIFIED-TEST]** |
| Amount/currency not trusted from client | [PLANNED] (Phase 7) |
| Double-settlement prevented | [PLANNED] (Phase 7) |
| Simulated payment disabled in production | [PLANNED] (Phase 7) |
| Provider credentials backend-only | [PLANNED] (not applicable v1) |
| Dependency audit clean | Composer: clean [VERIFIED-TEST]; npm: 30 vulns [VERIFIED-TEST] |

## 4. Demo limitations

- Currency is **USD** for v1; money is stored as `DECIMAL(12,2)`.
- Online payment is a **simulation**: "DEMO ONLY — No real payment is processed." No QR is a valid KHQR payload.
- No live Bakong integration, webhooks, or transaction verification.
- No partial payments, refunds, discounts, or card payments.
- Single school context; no multi-tenant isolation.
- Seed/dummy data only; not production-grade.
- Frontend dependency advisories remain until an approved upgrade path is chosen.

## 5. Rollback considerations

- **Code:** no rollback automation exists. Because `backend/` is not a git repo [VERIFIED-INSPECTION], create a backup or initialise git **before** edits (D10).
- **Database:** use `php artisan migrate:rollback` only on disposable dev data. No destructive commands without approval.
- **Frontend:** has its own git history; use normal git revert if needed.
- **Config:** keep `.env` backups locally (never commit); restoring a previous `.env` reverts DB/session settings.
- **Simulation:** if demo data is corrupted, `migrate:fresh --seed` on a dev database (explicit approval required).
