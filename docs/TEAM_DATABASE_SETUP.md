# Current merged team database integration (snapshot 35dacc7)

This independent review patch uses the latest source archive and the original
team database definitions only. No original user records, credentials or contacts
are included.

## Scope
- 12 original tables in database/000_team_schema.sql. Preserves original enums,
  keys and relationships; excludes fixed password default and existing sequence
  counters for fresh installations.
- Existing migrations for 7, 8, 9, 16, 17, curfew and leave/outpass:
  30 tables total, plus three nullable curfew columns on users.
- scripts/migrate_full_team.php executes the additive migrations and checks
  whether curfew columns already exist instead of relying on vendor-specific SQL.
- Fixes wrong room questionnaire and pair table references and filename case.
- Connects student, warden and authority links to existing curfew/leave routes
  and rejects unrelated roles.
- Proposed curfew policy for team review: one log per student/day to prevent
  repeated charges. Post the assessed curfew fine to the existing open invoice
  for that month as integer-cent violation charges. Without an open invoice,
  retain the logged fine as unapplied for manual review. Do not alter weekly
  overdue fines. The existing mail queue requires an invoice ID, so queue a
  guardian alert only if a matching invoice and valid contact email exist.
  Otherwise flag it as not queued for manual follow-up. Queued is not delivered.
  No changes to existing billing model or mail worker; obtain team approval
  for this policy before merging.
- Local-only synthetic demo seed; no data from the upload.

## Fresh local test
1. Create a NEW empty MySQL/MariaDB database named hostel_team_demo.
2. Import database/000_team_schema.sql into that empty database only.
3. Configure ignored config/local.php for hostel_team_demo (do not overwrite
   another local config); keep MAIL_TRANSPORT=preview.
4. Run php scripts/migrate_full_team.php twice, then
   php scripts/seed_team_demo.php. Use C:\xampp\php\php.exe if PHP is not on PATH.
   Alternatively import standalone hostel_team_clean.sql into the empty database
   instead of the base schema, then rerun the full migration and seed.
5. Keep the random demo password private; start
   php -S 127.0.0.1:8000 scripts/router.php and open the local URL.
   Test all roles only with synthetic data and synthetic test files.

## Existing team database
Use a separate backed-up and restored local development copy. Never import the
base or combined SQL into a populated database and never seed synthetic accounts
into it. Configure ignored local.php and run php scripts/migrate_full_team.php.
CREATE IF NOT EXISTS does not repair drift in already-existing tables. Configure
authorized student and warden notice audiences; curfew floor_number and emergency
contact fields are separate. Only use real data after authorization and security
review.

## Tests
- Lint changed PHP files; run both existing suites with TEST_DSN, TEST_DB_USER,
  TEST_DB_PASSWORD unset (default in-memory SQLite).
- Check 30 tables and repeat migration; original records unchanged on a restored copy.
- Exercise room requests, occupancy, roommate finder, room swap, laundry, mess,
  menu, billing, maintenance, staff scheduling/proof, scoped notices and lost
  and found/claim review.
- Leave/outpass: synthetic student submits; warden reviews; authority approves;
  unrelated roles denied.
- Curfew: on-time and late returns on distinct days/students; verify exact cents
  added to an open monthly invoice, no posted charge without one, duplicate
  day rejected. Use only preview mail with synthetic contacts.
- Desktop and smartphone-sized browser checks.

## Limits and public hosting
Some dashboard modules remain placeholders in the teammate source and are not
implemented by this patch. Legacy authentication/signup allows plaintext passwords
and errors are publicly displayed, older role/floor-scoping and CSRF need review,
and leave documents are directly addressable within the running server. Do not
host publicly or use real documents until coordinated security changes are made.
Use a real PHP web server and HTTPS for eventual deployment; never publish the
development server. Static and translated SQLite checks are not live PHP/MySQL
verification. Tests on XAMPP and team approval remain required before merging.
