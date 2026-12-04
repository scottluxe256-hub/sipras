# Implementation Plan: SIPRAS UKK 2026/2027

## 1. Preserve and Verify Existing Work
- Treat all uncommitted changes as existing user work.
- Preserve authentication, role dashboards, complaint workflow, maintenance, sparepart, budget/procurement, reporting, and API behavior.
- Use the passing baseline of 304 tests and successful Vite build as regression anchors.

## 2. Close UKK Compliance Gaps
- Verify route coverage for login/logout, role dashboard, master CRUD, search/filter, workflow, and reports.
- Fix concrete defects exposed by tests or browser validation only; do not rewrite stable modules.
- Ensure every write action remains authorized and server validated.
- Verify empty states, validation messages, success/warning alerts, and delete confirmations.

## 3. UI Polish
- Normalize layouts for desktop and mobile.
- Keep Bootstrap 5 and local vendor assets.
- Verify login, sidebar, topbar, dashboard cards, tables, forms, modal, and report views.
- Preserve role-specific navigation and existing behavior.

## 4. UKK Deliverables
- Verify database SQL contains usable demo data.
- Complete flowchart and ERD deliverables.
- Produce or refresh data dictionary/rancangan database documentation.
- Produce application result documentation with screenshots, feature descriptions, test results, and demo account information.
- Keep source deliverables in `docs/sipras/` and database deliverable at `database/sipras.sql`.

## 5. Verification
- Run targeted feature tests first.
- Run the full Laravel suite.
- Run `npm run build`.
- Run `vendor/bin/pint --dirty --format agent`.
- Check key pages through HTTP/browser where available.
- Produce a final requirement matrix showing which UKK items are met and with evidence.

## Dependencies
1. Existing baseline -> route and feature audit
2. Feature audit -> targeted fixes
3. UI polish -> browser/build verification
4. SQL/fixtures and screenshots -> final UKK documentation
5. Verification -> requirement matrix and final package

## Risks and Mitigations
- Dirty worktree: inspect diffs and touch only files needed for the approved scope.
- Existing DB state: test migrations and seeders before exporting SQL.
- Visual bugs: verify desktop/mobile and preserve Bootstrap conventions.
- Documentation screenshots: use demo data and redact secrets.
- Slow full suite: run targeted tests during fixes, then full suite once.
