# Online School Fee Payment System — Project Report

**Report date:** 2026-11-02  
**Project status:** Prototype in progress  
**Payment status:** Simulation only; no real payments are processed

## 1. Executive summary

The Online School Fee Payment System is a coursework project intended to help a school manage student fee records and provide students with an online way to check and pay fees. The planned system includes an Admin area for managing students and fees, and a Student area for viewing assigned fees, payment history, and receipts. Its future online payment workflow is explicitly a simulation; live KHQR/Bakong payment processing is outside the current scope.

The repository currently provides a Laravel API foundation with authentication, two roles, authorization middleware, and a tested fee-related database schema. The Next.js frontend is based on Laravel Breeze Next authentication scaffolding. The main fee-management, student-facing fee, and payment workflows have not yet been implemented. Accordingly, the project is a working foundation rather than a complete fee-payment application.

## 2. Problem and objectives

Paying school fees in person can require travel and queues, while manually recording payments can take staff time and introduce record-keeping errors. The project aims to centralize fee records and provide a self-service experience for students.

The intended objectives are to:

- Let students securely access their own fee assignments.
- Let Admin users manage students, terms, fees, and fee assignments.
- Support cash-payment recording by Admin.
- Provide a clearly labelled simulated online payment and a digital receipt.
- Enforce roles, ownership, and payment integrity on the backend.

## 3. Scope

### Intended for the first version

- Registration, login, and logout.
- Admin and Student roles.
- Student profiles, classes, terms, fees, and fee assignments.
- Student fee dashboard and payment history.
- Simulated online payments, Admin-recorded cash payments, and receipts.
- Backend authorization and safeguards against duplicate settlement.

### Out of scope

Live KHQR/Bakong integration, real-money processing, card payments, partial payments, refunds, discounts, attendance, grades, payroll, and advanced accounting reports.

## 4. System design and technology

The application is split into two parts:

- **Backend:** Laravel 13 REST API, using Laravel Sanctum for cookie-based SPA authentication and server-side authorization.
- **Frontend:** Next.js 14 App Router and React 18, using the Laravel Breeze Next authentication pattern, SWR, and Axios.
- **Data:** Eloquent models and relational database migrations. Project documentation records the domain schema as tested on SQLite; MySQL setup and migration verification are pending.

The documented toolchain is PHP 8.5, Composer 2.10, Node.js 24, and npm 10. Money values are designed in USD with two-decimal precision.

## 5. Current implementation

### Implemented and documented as tested

- Session-based authentication endpoints for registration, login, logout, and the authenticated user.
- Registration assigns the Student role; public input cannot promote a registrant to Admin.
- Admin-only role middleware and an Admin test endpoint.
- Domain models and schema for classes, students, terms, fees, student-fee assignments, payments, and receipts.
- Database uniqueness and relationship constraints, including one assignment per student/fee and one payment per assignment.
- Demo data seeder designed to be idempotent.
- Feature tests for authentication, authorization, schema relationships, constraints, and seeding.

### Present but incomplete as a user-facing product

The frontend includes Breeze Next authentication scaffolding and a dashboard that displays the authenticated user's role. The current home page is still the default Laravel-branded landing page. Fee-management screens, student fee views, payment workflows, and receipt views are not yet implemented.

### Planned or unverified

- Admin screens and API operations to manage students, terms, fees, and assignments.
- Student-specific fee dashboard and payment history.
- Simulated settlement and cash-payment workflows, with receipts.
- End-to-end ownership checks for fee and payment records.
- Browser verification of the full frontend authentication flow.
- MySQL connection and migration verification.

## 6. Testing and verification

The project progress and test-plan documents record the following results from **2026-10-25**:

| Check | Recorded result |
|---|---|
| Backend automated tests | 24 passed; 61 assertions |
| Backend code style (Laravel Pint) | Passed |
| Frontend production build | Passed |
| Authentication HTTP flow | Registration, authenticated user lookup, logout, then unauthenticated response passed |
| Authorization | Guest access rejected; Admin-only endpoint behavior tested |
| SQLite migrations and demo seeder | Passed; repeated seeding did not increase demo record counts |

These are results recorded in the project documentation and were not rerun while preparing this report. MySQL and full browser-based flows remain unverified. The test plan lists the business workflows that have not yet been built or tested.

## 7. Risks and limitations

- **Incomplete user workflows:** the schema exists, but key application screens and endpoints remain to be built.
- **Database configuration:** MySQL connectivity and migration behavior still need verification in the local environment.
- **Dependency advisories:** `npm install` on 2026-10-29 reported 28 frontend dependency vulnerabilities, including 2 critical and 18 high. Dependency updates should be assessed carefully for compatibility.
- **Payment expectations:** the UI and project demonstration must clearly state that payments are simulated and no real money moves.
- **Authorization coverage:** the existing role check is a foundation; ownership enforcement for student fee and payment records remains necessary.

## 8. Recommended next steps

1. Confirm the local database configuration and run the migrations and seed data against the intended database.
2. Implement Admin student management, then term/fee management and assignment.
3. Implement the Student fee dashboard with backend ownership enforcement.
4. Add the simulated payment and Admin cash-recording workflows, including duplicate-settlement protection and receipts.
5. Add and run authorization, payment-integrity, and browser-level tests.
6. Review and resolve frontend dependency advisories using a compatible, non-breaking update path.
7. Update the progress log and test plan with fresh execution results before the final coursework submission.

## 9. Conclusion

The project has established a useful technical base: authentication and role checks, a fee-domain schema, demo data, and recorded passing backend and frontend checks. It is not yet a complete school-fee system because the core Admin and Student workflows have not been implemented. The next development phase should focus on completing those workflows, enforcing record ownership, and verifying the intended database configuration. The payment feature must remain clearly identified as a simulation unless a separately scoped and verified live integration is undertaken.

## Project documentation

This report is based on the project plan, requirements, system design, progress log, test plan, deployment plan, and current repository code. See [01-project-plan.md](./01-project-plan.md), [02-requirements.md](./02-requirements.md), [03-system-design.md](./03-system-design.md), [progress.md](./progress.md), [05-test-plan.md](./05-test-plan.md), and [06-deployment-plan.md](./06-deployment-plan.md).
