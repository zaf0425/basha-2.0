# Features 9, 16 and 17 — setup and contribution guide

This update extends the supplied **Basha 2.0 / Smart Hostel and Mess Management** PHP MVC project. It was built from the uploaded `cse-470-smart-hostel-main (2).zip`, not from a newly cloned repository. It does not remove or replace the existing room, roommate, room-swap, mess/menu, laundry, billing, maintenance-ticket, login or occupancy implementations.

The feature databases are additive. The only nonempty teammate PHP files modified are `index.php` (nine new routes) and `controllers/authcontroller.php` (dashboard links). Existing Feature 8 maintenance routes and links remain intact. Four previously empty feature placeholders now contain code. The original migration and CSS remain unchanged.

## 1. Apply changes to your actual Git repository

Use the existing Git checkout that has its original `.git` directory. Do not copy this delivery over your teammates' latest code, replace `.git`, run `git init` in your existing checkout, or force push.

Extract the **delivery ZIP** to a separate folder, for example `C:\Users\YOUR_NAME\Downloads\Hostel_Features_9_16_17`. It contains an updated project for comparison plus three numbered patches under `patches/`.

From your existing repository (example PowerShell in VS Code):

```powershell
git status
git remote -v
```

Check that origin is your team's `https://github.com/zaf0425/cse-470-smart-hostel.git`. Save/commit any local edits first. If you intend to base your contribution on current main and your status is clean:

```powershell
git switch main
git pull --ff-only origin main
git switch -c feature/9-16-17
```

Use your assigned branch instead if the team has one. The following are three distinct changes based on the provided ZIP. Update the variable to the **actual extracted path** where the patches folder is located. Run each `git apply --index` only if the preceding `--check` succeeds. If a patch fails, stop and inspect which files changed upstream; do not force-apply or replace the entire repository.

```powershell
$patches = "C:\Users\YOUR_NAME\Downloads\Hostel_Features_9_16_17\patches"

git apply --check "$patches\01-feature-9.patch"
git apply --index "$patches\01-feature-9.patch"
git diff --cached --check
git commit -m "Implement feature 9: staff task scheduling and completion proof"

git apply --check "$patches\02-feature-16.patch"
git apply --index "$patches\02-feature-16.patch"
git diff --cached --check
git commit -m "Implement feature 16: scoped hostel announcement board"

git apply --check "$patches\03-feature-17.patch"
git apply --index "$patches\03-feature-17.patch"
git diff --cached --check
git commit -m "Implement feature 17: lost and found with claim verification"
```

If not already configured, use your actual Git name and verified GitHub email in the checkout **before committing**. Do not try to use another person's credentials. No GitHub account was impersonated during this delivery.

```powershell
git config user.name "YOUR REAL NAME"
git config user.email "YOUR VERIFIED GITHUB EMAIL"
git log -3 --oneline
```

Run the migrations and tests below, then push **only** after validation on your machine:

```powershell
git status
git push -u origin feature/9-16-17
```

Open a pull request to the agreed team branch for review. Do not merge to main without agreement. Use the actual branch name in the push command if different.

## 2. Database setup and start (Windows / XAMPP)

Use the existing team database, with a backup first. The supplied repository includes an older **partial** demo SQL dump (not a complete schema for the current room, mess and laundry modules). That file is unsuitable for a full fresh installation of every feature. If starting from scratch, obtain the team's current MySQL schema or a sanitized development database dump. Do not replace existing tables with a test fixture.

Start MySQL in XAMPP. Set your project's `config/local.php` DB settings to match the development database. If it does not exist, copy `config/local.example.php` and edit it locally. Never commit `local.php`, passwords or .env files.

Use PHP 8+ with PDO MySQL and fileinfo enabled. PDO SQLite is needed for the isolated tests. Run from the project root:

```powershell
& "C:\xampp\php\php.exe" scripts\migrate.php
& "C:\xampp\php\php.exe" scripts\migrate_9_16_17.php
& "C:\xampp\php\php.exe" -S 127.0.0.1:8000 scripts\router.php
```

If PHP is already on your PATH, use `php` instead of the quoted executable.

Expected additional migration output:

```text
009.sql ready.
016.sql ready.
017.sql ready.
New feature tables are ready. Existing records preserved.
```

Open http://127.0.0.1:8000/index.php. Alternatively use Apache/XAMPP with the project's original .htaccess protection. The migration can be rerun safely. With phpMyAdmin you can instead import 009.sql, 016.sql and 017.sql into the **existing** hostel database in that order (after the existing teammate migration).

Images are validated and stored in the new database tables, not in public upload folders. JPEG/PNG/WebP images must be at most 2 MB. Ensure PHP upload_max_filesize is at least 2M and post_max_size is greater than 2M. MySQL's max_allowed_packet must also support the upload size. Do not upload faces, identity documents, passwords or personal details when demonstrating.

## 3. Feature 9: staff task scheduling

| Role in existing database | Access |
| --- | --- |
| authority | Create, assign, reschedule pending/assigned tasks, review progress & proof |
| warden | Read-only schedule/progress/proof |
| maintenance | Only assigned tasks; start work, update notes, complete with photo proof |
| student, kitchen | No access to staff scheduling |

1. Sign in as authority and open **Staff Task Scheduling**.
2. Create a task with category, location, instructions, start/end times (Dhaka time). Select an existing maintenance user, or leave it pending.
3. Open the task and assign/reassign staff or change its timing before work starts. The history records changes.
4. Sign in as the assigned maintenance staff member, then open **Work Schedule**. Open the task and mark it **In progress** with a note.
5. Upload a JPEG/PNG/WebP photograph of completed work and add a completion note. Select **Resolved**.
6. Authority or warden can view the status, history and secured proof image.

Verify: a different maintenance user cannot read the task/proof; resolution before starting or without photo is rejected; a stale form cannot overwrite newer progress. Feature 9 operates independently of Feature 8 complaints. The existing maintenance accounts are used for cleaners/electricians/plumbers via the task category; no new account roles are invented. Scheduling does not automatically notify staff or enforce overlapping time-slot prevention.

## 4. Feature 16: notice board

Existing project roles are reused: `authority` is the administrator, and `warden` is a floor warden. Current rooms use a floor-number prefix, e.g. 2A, so changing a student's allocated room automatically changes their floor audience.

The ZIP did not contain student block, study-year or warden-floor metadata. The separate `hostel_notice_audience` table supplies these without modifying the team's users table. Authority manages them through **Global Notice Board → Audience settings**.

1. As authority, configure student profiles with block and year as needed. Set each warden's floor (1–5) and optionally their block. An unconfigured warden cannot publish.
2. As authority, publish a notice with no targets. It is global for all five existing roles.
3. Publish block/floor/year notices. Filters are optional and combined with AND: selecting block A and floor 2 restricts the notice to students matching both. Study years 1–6 are supported.
4. As a warden, open **Floor Notices** and publish. The destination is enforced server-side from that warden's configured floor and block, not from submitted form inputs. Leaving the warden's block blank means their floor across blocks.
5. As students in different rooms/years/blocks, verify that only matching or global notices show up. Wardens see their own notices, relevant non-year-targeted notices and global notices; authority sees all.
6. Authority can archive any active notice. A warden can archive only their own. Archived records are kept in the database and removed from the active board.

## 5. Feature 17: lost & found

1. As student A, open **Lost & Found**, submit a lost-item report with a generic title, date and private description.
2. As student B, post a found item: generic title, date, recovery location, photo, private identifying details and two different ownership questions. The questions must refer to details not visible in the public title/photo.
3. As student A, open that found item and answer the questions. Track the claim under **My ownership claims**.
4. As authority, open **Lost & Found Claims**. Items with pending claims appear first. Open one, compare the answers against the finder's private details and relevant private lost report; enter a verification note, approve or reject.
5. After physical handover to the approved claimant, mark the item **Returned**. The original lost reporter or authority can also close the lost report as **Recovered**.

A lost report's private description is visible only to its reporter and authority. Found-item private clues are visible only to the finder and authority. Claim answers are visible only to the claimant and authority. Wardens can view the public board but do not review private reports or claims. Public found photos are available only to authenticated board roles. The finder cannot claim their own item; a student can submit one claim per item. Authority can approve at most one claimant: approval changes the item status and rejects competing pending claims in the same transaction. The item cannot be marked returned before ownership verification. Ownership is manually verified by authority; there is no automatic proof-of-ownership claim.

## 6. Tests and verification

### Tests to run locally before pushing

Syntax check all PHP files:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object {
    & "C:\xampp\php\php.exe" -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "PHP lint failed" }
}
```

Run both isolated suites (they default to a temporary in-memory SQLite database):

```powershell
& "C:\xampp\php\php.exe" tests\features_test.php
& "C:\xampp\php\php.exe" tests\features_9_16_17_test.php
```

The new suite has 63 assertions for migration preservation, role access, task workflow, image validation, scope targeting, lost-and-found privacy and claim state transitions. Enable PDO SQLite and fileinfo if needed. Do not set TEST_DSN to the real database. To run against MySQL instead, create a **disposable empty database**, set TEST_DSN, TEST_DB_USER and TEST_DB_PASSWORD for it, and run the test; it refuses nonempty databases. The old suite still tests Features 7 and 8.

Also smoke-test every existing teammate module using the real development schema: login/signup, occupancy/room requests, roommate matching, swaps, weekly menu, meal opt-in, guests/kitchen, billing, maintenance tickets and laundry. Use test accounts, never disclose real residents' private information.

### Checks actually executed during development

- SQLite (Python): original 007_008 migration and all three new migration scripts applied twice; nine new tables created; original user and room fixture records unchanged.
- 43 model SQL statement literals prepared with SQLite, with dynamic fragments inspected separately.
- SQLite audience filtering: global, combined and unassigned scopes tested.
- SQLite constraints: duplicate claim and orphan photo rejected.
- Lexical PHP bracket-balance scan of 18 changed PHP files; this is **not PHP lint**.
- Git whitespace checks and sequential patch reapplication checked against the supplied project baseline.

**Limitations:** PHP and a MySQL server were not available in the development workspace, and the full team's current database schema was not supplied. PHP lint, PHP model assertions, HTTP/browser end-to-end tests and MySQL execution were **not run** here. The 63-test suite is provided for local execution, not claimed to pass. The existing code's authentication/security design has not been refactored or certified. A successful patch application or SQLite schema check does not establish that the full site is production-ready. Run the above checks on your XAMPP installation before pushing or presenting.

## 7. Code layout and viva

- `controllers/stafftaskcontroller.php`, `models/stafftask.php`, `views/admin/task_scheduling.php`, `views/tasks/detail.php`, `database/009.sql`: task creation, assignment, schedule, staff progress, proof, history.
- `controllers/noticecontroller.php`, `models/notice.php`, `views/notices/`, `views/warden/floor_notices.php`, `database/016.sql`: targeted publishing, audience metadata, role-filtered SQL and archive.
- `controllers/lostfoundcontroller.php`, `models/lostfound.php`, `views/lostfound/`, `database/017.sql`: lost reports, found photos, questionnaires, private claim answers, transaction-protected verification and return.
- `services/hostel_feature_support.php`: shared image validation/storage/serving, date-time validation and error handling. Reuses the existing CSRF, role, PDO, transaction and view helpers.
- `scripts/migrate_9_16_17.php`: separate additive CLI migration.
- `tests/features_9_16_17_test.php`: isolated regression suite.

The controller dispatches authenticated requests and checks CSRF on POST; the model checks permissions, validates inputs, performs SQL with parameters and controls workflow state; the view escapes dynamic output. Existing authentication and all previous maintenance logic are reused, not replaced.

AI-assisted implementation was used. Review and understand the changes, run the tests with your team, and follow your course's rules on disclosure and authorship. The delivery does not claim the student personally wrote or executed the tests or that an instructor has approved the work.
