# SIPRAS UKK Task List

- [ ] Task: Verify authentication and role boundaries
  - Acceptance: login/logout, password reset, and cross-role access pass existing and targeted tests.
  - Verify: `php artisan test --compact --filter=SiprasAuthTest`
  - Files: tests/Feature/SiprasAuthTest.php, auth routes/controllers as needed

- [ ] Task: Verify and close master CRUD/search gaps
  - Acceptance: users, facilities, categories, and supporting data have create/read/update/delete/search behavior with valid authorization.
  - Verify: focused CRUD feature tests, then `php artisan test --compact`
  - Files: app/Http/Controllers/UserController.php, FacilityController.php, CategoryController.php, matching views/tests

- [ ] Task: Verify core workflow and reporting
  - Acceptance: complaint, work order, maintenance, sparepart, budget/procurement, and report flows are complete.
  - Verify: `php artisan test --compact --filter=RepairWorkflowTest`, `php artisan test --compact --filter=SparePartInventoryTest`, `php artisan test --compact --filter=AdminReportHubTest`
  - Files: workflow/report controllers, views, and tests

- [ ] Task: Polish responsive UI
  - Acceptance: login, sidebar, dashboard, tables, forms, alerts, and reports are consistent and usable on desktop/mobile.
  - Verify: `npm run build`, browser screenshots, and responsive/sidebar feature tests
  - Files: resources/views/layouts/, resources/views/components/, resources/css/

- [ ] Task: Prepare database deliverable
  - Acceptance: database SQL includes schema and demo seed data sufficient for all major UKK demonstrations.
  - Verify: import SQL or run migrations/seeders on clean database and run targeted database tests.
  - Files: database/sipras.sql, database/seeders/

- [ ] Task: Complete UKK documentation
  - Acceptance: flowchart, ERD, data dictionary/database design, screenshots, feature guide, test evidence, and demo accounts are readable.
  - Verify: open PDF/Draw.io artifacts and run documentation generator.
  - Files: docs/sipras/, spec/

- [ ] Task: Run final compliance verification
  - Acceptance: full suite passes, frontend build passes, requirement matrix and deliverable checklist are complete.
  - Verify: `php artisan test --compact`; `npm run build`; `vendor/bin/pint --dirty --format agent`
  - Files: affected source and docs
