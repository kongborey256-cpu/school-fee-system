# 07 — Maintenance

Online School Fee Payment System with KHQR/Bakong

> **Verification legend:** [PLANNED] · [VERIFIED-INSPECTION] · [VERIFIED-TEST] · [UNVERIFIED]. Unexecuted tests = **"Not run"**.

## 1. Known issues (as of 2026-10-25)

| ID | Issue | Severity | Evidence | Status |
|---|---|---|---|---|
| KI-01 | No PDO database driver enabled | Critical | `PDO::getAvailableDrivers()` → `[]` [VERIFIED-TEST] | **Resolved** — mysql + sqlite enabled |
| KI-02 | No authentication installed on backend | Critical | No Sanctum/Breeze/auth routes [VERIFIED-INSPECTION] | **Resolved** — Sanctum + Breeze api |
| KI-03 | Frontend endpoints missing on backend | Critical | `routes/` had only `web.php` + `console.php` [VERIFIED-INSPECTION] | **Resolved** — auth + `/api/user` + `/api/admin/ping` |
| KI-04 | Database configured as SQLite, not MySQL | High | `.env` still `DB_CONNECTION=sqlite` [VERIFIED-INSPECTION] | **Open** — awaiting owner `DB_*` |
| KI-05 | `database/database.sqlite` missing | High | `migrate:status` failure [VERIFIED-TEST] | **Resolved** (dev SQLite created and migrated) |
| KI-06 | Frontend `axios@0.32.0` may not honour `withXSRFToken` (requires axios ≥1.6) | High | `package.json`, `src/hooks/auth.js` [VERIFIED-INSPECTION] | **Unverified** — server-side flow passed; browser flow pending |
| KI-07 | Frontend dependency advisories (2 critical, 18 high) | High | `npm audit` [VERIFIED-TEST] | **Open** — no force fix applied |
| KI-08 | Backend not a git repository | Medium | `Test-Path .git` → False [VERIFIED-TEST] | Open — decision D10 |
| KI-09 | `frontend/.env.local` missing → backend URL unset | Medium | Created [VERIFIED-INSPECTION] | **Resolved** |
| KI-10 | `backend/AGENTS.md` requests Laravel Boost install | Low | File content [VERIFIED-INSPECTION] | Pending decision (D5) |
| KI-11 | Currency unconfirmed | Medium | — | **Resolved** — USD |
| KI-12 | Frontend ESLint `linebreak-style` enforced LF while `core.autocrlf=true` produces CRLF | Medium | `npm run build` failed on CRLF [VERIFIED-TEST] | **Mitigated** — rule set to `off`; normalise line endings later |
| KI-13 | Domain schema verified only on SQLite | Medium | `.env` still `DB_CONNECTION=sqlite` [VERIFIED-INSPECTION] | **Open** — MySQL migrations pending `DB_*` |
| KI-14 | Payments/assignments have no HTTP validation or UI yet | Medium | Phase 3 is schema-only [VERIFIED-INSPECTION] | **Expected** — Phases 4–8 |

## 2. Dependency review

### Backend (`composer audit`) [VERIFIED-TEST]
- **No security vulnerability advisories found.**
- Framework: Laravel 13.38.0; PHP constraint `^8.3` (running 8.5.10).
- Installed: `laravel/sanctum` v4.3.3, `laravel/breeze` v2.4.2 (dev).
- Compatibility: Breeze v2.4.x and Sanctum 4.3.x support Laravel 13 / PHP 8.5.

### Frontend (`npm audit`) [VERIFIED-TEST]
- **30 vulnerabilities:** 1 low, 9 moderate, 18 high, 2 critical.
- Critical: `next` (many advisories; fix = Next 16, breaking) and `@babel/traverse`.
- High: `axios` (fix = axios 1.20, breaking), plus `postcss`, `glob`, `minimatch`, `js-yaml`, `braces`, `semver`, `source-map-js`, and others.
- Non-breaking fixes may be available via `npm audit fix` (needs approval, D9).
- **`npm audit fix --force` must not be run** (would force major upgrades).

### Review cadence
- Re-run `composer audit` and `npm audit` before each phase that changes dependencies.
- Re-check framework/starter compatibility after any Laravel or Next major bump.

## 3. Future improvements (post-v1)

1. **Live KHQR/Bakong integration** — verify provider API and transaction details before settling (BR-12); do not assume webhooks.
1a. **Multi-currency support** — v1 is USD-only; adding KHR requires migration/rounding/provider review.
2. Upgrade Next.js to a supported major version to clear critical advisories.
3. Upgrade axios to ^1.x and confirm CSRF/`withXSRFToken` behaviour.
4. Partial payments, discounts, refunds, and card payments.
5. Email/SMS reminders and receipts.
6. Advanced accounting/reporting dashboards.
7. Parent accounts and multi-role support.
8. Automated CI (lint, tests, audit) and proper git history for the backend.
9. Stronger student-account linking (verified email / admin invitation tokens).
10. Audit logging for admin actions.

## 4. Operational notes

- Never commit `.env` / `.env.local`.
- Keep dummy data only in development.
- Back up `.env` and (if initialised) the git repo before structural changes.
- Do not run destructive DB commands without explicit approval.
