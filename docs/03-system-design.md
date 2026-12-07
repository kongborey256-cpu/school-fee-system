# 03 — System Design

Online School Fee Payment System with KHQR/Bakong

> **Verification legend:** [PLANNED] · [VERIFIED-INSPECTION] · [VERIFIED-TEST] · [UNVERIFIED]. Unexecuted tests = **"Not run"**.
>
> **Currency is not yet confirmed.** All money columns below use the placeholder `amount` + `currency` and must be finalised before Phase 3.

## 1. System architecture

Two-tier separated application:

- **Backend** — Laravel 13.38.0 REST API + session/CSRF auth server, MySQL, domain logic, authorization, simulated payment service, receipts.
- **Frontend** — Next.js 14 (App Router) + React 18, using the Breeze Next `useAuth` hook and axios. Talks to the backend over HTTP with cookie-based (Sanctum SPA) sessions.

```mermaid
flowchart LR
    subgraph Client
        B[Browser]
    end
    subgraph Frontend["Next.js 14 (frontend/)"]
        UI[Pages / Components]
        HOOK[useAuth hook]
        AX[axios instance withCredentials]
    end
    subgraph Backend["Laravel 13 (backend/)"]
        R[Routes: web + api]
        MW[Middleware: auth, role]
        C[Controllers]
        POL[Policies / ownership checks]
        SVC[Simulated Payment Service]
        EL[Eloquent Models]
    end
    DB[(MySQL)]

    B --> UI --> HOOK --> AX --> R
    R --> MW --> C --> POL --> EL --> DB
    C --> SVC --> EL
```

### Current architecture reality (after Milestone 1)

| Component | Intended | Present today |
|---|---|---|
| Sanctum SPA auth | Yes | **Installed** — Sanctum v4.3.3 + Breeze api **[VERIFIED-TEST]** |
| API routes (`/api/*`) | Yes | **Implemented** — `/api/user`, `/api/admin/ping` **[VERIFIED-TEST]** |
| Role middleware | Yes | **Implemented** — `role:admin` alias **[VERIFIED-TEST]** |
| MySQL | Yes | PDO `mysql` enabled; **connection pending `DB_*` in `.env`** **[VERIFIED-TEST / UNVERIFIED]** |
| CORS (credentials) | Yes | **Configured** for `http://localhost:3000` **[VERIFIED-TEST]** |

### Implemented authentication/authorization slice

- Session/CSRF SPA auth via Sanctum (`/sanctum/csrf-cookie`, `POST /login`, `POST /register`, `POST /logout`).
- `users.role` enum (`admin`/`student`), default `student`.
- `EnsureUserHasRole` middleware; alias `role`.
- Admin-only `GET /api/admin/ping` used to verify authorization.
- Registration cannot set the role (not mass-assignable + explicit `student` assignment).
- Initial Admin is created out-of-band with `php artisan admin:create` (not executed yet).

## 2. Database design

**Phase 3 status:** schema implemented on SQLite and verified by tests; MySQL migration pending `DB_*`. **Currency is USD** (`DECIMAL(12,2)`), and classes are a lookup table.

### `users` (exists, extended)
Current columns [VERIFIED-INSPECTION]: `id, name, email, email_verified_at, password, remember_token, role, timestamps`.
`role` is `admin` | `student` (default `student`). Student linking is via `students.user_id` (nullable, unique).

### `students` (implemented)
`id, user_id (nullable, unique, FK->users, nullOnDelete), full_name, id_card_number (unique), class_id (nullable FK->classes, nullOnDelete), timestamps, deleted_at`
Supports a profile without a login account (BR-04). Soft deletes preserve history.

### `classes` (implemented — lookup table)
`id, name (unique), timestamps`

### `terms` (new)
`id, name, start_date, end_date, is_active, timestamps`

### `fees` (new)
`id, term_id (FK), name, amount DECIMAL(12,2), currency CHAR(3), timestamps`

### `student_fees` (new — assignment + settlement state)
`id, student_id (FK), fee_id (FK), status ENUM('unpaid','paid'), due_date (nullable), paid_at (nullable), timestamps`
Unique constraint: `(student_id, fee_id)` to help enforce BR-07.

### `payments` (implemented)
`id, student_fee_id (FK, unique, restrictOnDelete), method ENUM('online_simulated','cash'), amount DECIMAL(12,2), currency CHAR(3) default 'USD', status ENUM('success','failed') default 'success', reference (unique), paid_at, recorded_by (nullable FK->users, nullOnDelete), timestamps`
**v1 persists only successful payments**, so the unique `student_fee_id` enforces one settlement per assignment (BR-07). Failed attempts are not stored.

### `receipts` (implemented)
`id, payment_id (FK, unique, cascadeOnDelete), receipt_number (unique), issued_at, timestamps`

> Currency is **USD** (`DECIMAL(12,2)`). A future multi-currency change would require a migration and provider/rounding review.

## 3. Entity-relationship diagram

```mermaid
erDiagram
    USERS ||--o| STUDENTS : "may link to"
    CLASSES ||--o{ STUDENTS : "contains"
    STUDENTS ||--o{ STUDENT_FEES : "is assigned"
    TERMS ||--o{ FEES : "groups"
    FEES ||--o{ STUDENT_FEES : "assigned as"
    STUDENT_FEES ||--o| PAYMENTS : "settled by"
    PAYMENTS ||--o| RECEIPTS : "produces"
    USERS ||--o{ PAYMENTS : "recorded by (cash)"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "admin|student"
    }
    STUDENTS {
        bigint id PK
        bigint user_id FK "nullable, unique"
        string full_name
        string id_card_number UK
        bigint class_id FK "nullable"
    }
    CLASSES {
        bigint id PK
        string name
    }
    TERMS {
        bigint id PK
        string name
        date start_date
        date end_date
        bool is_active
    }
    FEES {
        bigint id PK
        bigint term_id FK
        string name
        decimal amount
        char currency
    }
    STUDENT_FEES {
        bigint id PK
        bigint student_id FK
        bigint fee_id FK
        string status "unpaid|paid"
        timestamp paid_at
    }
    PAYMENTS {
        bigint id PK
        bigint student_fee_id FK
        string method "online_simulated|cash"
        decimal amount
        char currency
        string status "success|failed"
        string reference UK
        bigint recorded_by FK "nullable"
    }
    RECEIPTS {
        bigint id PK
        bigint payment_id FK
        string receipt_number UK
        timestamp issued_at
    }
```

## 4. Use cases

### Admin use cases

```mermaid
flowchart TD
    A([Admin])
    A --> U1[Log in / log out]
    A --> U2[Manage students: create, edit, list, deactivate]
    A --> U3[Link login account to a student profile]
    A --> U4[Manage terms]
    A --> U5[Manage fees]
    A --> U6[Assign fees to students]
    A --> U7[Record a cash payment]
    A --> U8[View student payment history]
```

### Student use cases

```mermaid
flowchart TD
    S([Student])
    S --> V1[Register / log in / log out]
    S --> V2[View own fee list + status]
    S --> V3[Start simulated online payment]
    S --> V4[View own payment history]
    S --> V5[View/download own receipt]
```

> A Student can never reach U2–U8; these are authorization-blocked (see §8).

## 5. Payment workflow (simulated, v1)

```mermaid
sequenceDiagram
    participant St as Student (Browser)
    participant API as Laravel API
    participant DB as MySQL

    St->>API: POST /api/payments/simulate {student_fee_id}
    API->>API: auth + role=student
    API->>DB: load student_fee (ownership check: belongs to me?)
    alt not owned or already paid
        API-->>St: 403 / 409
    else unpaid and owned
        API->>API: read amount + currency from fee (server-side)  %% BR-06
        API->>DB: BEGIN transaction
        API->>DB: insert payment (method=online_simulated, status=success)  %% DEMO ONLY
        API->>DB: set student_fee.status=paid, paid_at
        API->>DB: insert receipt
        API->>DB: COMMIT   %% unique constraint prevents double settle (BR-07)
        API-->>St: 200 { payment, receipt }
    end
```

Provider (KHQR/Bakong) integration is **future** and must verify transaction details before settling (BR-12). No webhook assumption is made; the provider API must be verified when integrated.

## 6. UI page list

Frontend (Next.js App Router):

| Route | Purpose | Role | Status |
|---|---|---|---|
| `/login` | Log in | Public | Exists [VERIFIED-INSPECTION] |
| `/register` | Register (student only) | Public | Exists [VERIFIED-INSPECTION] |
| `/forgot-password`, `/reset-password` | Password reset | Public | Exists [VERIFIED-INSPECTION] |
| `/dashboard` | Role-based landing | Both | Exists (placeholder) [VERIFIED-INSPECTION] |
| `/fees` | Student's own fees | Student | [PLANNED] |
| `/payments` | Student's payment history | Student | [PLANNED] |
| `/receipts/[id]` | View/print receipt | Student | [PLANNED] |
| `/admin/students` | Student management | Admin | [PLANNED] |
| `/admin/terms` | Term management | Admin | [PLANNED] |
| `/admin/fees` | Fee management + assignment | Admin | [PLANNED] |
| `/admin/payments` | Record cash payment / history | Admin | [PLANNED] |

## 7. API endpoint plan

Domain endpoints are [PLANNED]. The auth endpoints below are **implemented** and verified.

### Auth (Breeze/Sanctum) — implemented

| Method | Path | Purpose | Status |
|---|---|---|---|
| GET | `/sanctum/csrf-cookie` | CSRF cookie for SPA | Done **[VERIFIED-TEST]** |
| POST | `/register` | Register (student only) | Done **[VERIFIED-TEST]** |
| POST | `/login` | Log in | Done **[VERIFIED-TEST]** |
| POST | `/logout` | Log out | Done **[VERIFIED-TEST]** |
| GET | `/api/user` | Current user (includes `role`) | Done **[VERIFIED-TEST]** |
| GET | `/api/admin/ping` | Admin-only authorization probe | Done **[VERIFIED-TEST]** |

### Student

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/student/fees` | Own assigned fees |
| GET | `/api/student/payments` | Own payment history |
| GET | `/api/student/receipts/{id}` | Own receipt |
| POST | `/api/payments/simulate` | Simulated online payment |

### Admin

| Method | Path | Purpose |
|---|---|---|
| GET/POST/PUT/DELETE | `/api/admin/students[/{id}]` | Student CRUD |
| POST | `/api/admin/students/{id}/link` | Link account to student |
| GET/POST/PUT/DELETE | `/api/admin/terms[/{id}]` | Term CRUD |
| GET/POST/PUT/DELETE | `/api/admin/fees[/{id}]` | Fee CRUD |
| POST | `/api/admin/fees/{id}/assign` | Assign fee to students |
| POST | `/api/admin/payments/cash` | Record cash payment |
| GET | `/api/admin/students/{id}/payments` | Student payment history |

## 8. Authorization rules

| Rule | Enforced by | Requirement |
|---|---|---|
| Only authenticated users reach protected endpoints | `auth:sanctum` middleware | FR-005 |
| Student can read only their own fees/payments/receipts | Policy + `student_fee.student_id == auth user's student id` | BR-02 |
| Only Admin reaches `/api/admin/*` | `role:admin` middleware | FR-004/005 |
| Registration cannot set role (forced to student) | Server-side validation | BR-01 |
| Amount/currency ignored from client | Controller uses fee record | BR-06 |
| Fee settled once | DB unique constraint + status check in transaction | BR-07 |
| Receipt only on success | Created inside success branch only | BR-08 |

The backend is the source of truth. Hiding UI elements is **not** considered enforcement.
