# Features 7 and 8 — run and commit locally

This update is based on the uploaded ZIP for commit `2a4d27c426576b1d50b69348b69c7bd0db8a1306` of `https://github.com/zaf0425/cse-470-smart-hostel`. It keeps the existing custom PHP MVC architecture. It does not replace your project with Laravel or another framework.

## 1. Apply the patch in your existing Git checkout

Use the project folder that already contains your `.git` directory. Do **not** run `git init` or replace `.git`. Open that folder in VS Code and select **Terminal → New Terminal**.

```powershell
git status
```

If there are uncommitted edits, save/commit them or use `git stash push -u -m "Before features 7 and 8"` before applying the patch. Do not discard teammates' work.

```powershell
git switch -c feature/billing-maintenance
```

Extract the supplied delivery ZIP. Find `features-7-8.patch`. Use its actual path below (quotes support spaces):

```powershell
git apply --check "C:\Users\YOUR_NAME\Downloads\Hostel_Features_7_8\features-7-8.patch"
git apply "C:\Users\YOUR_NAME\Downloads\Hostel_Features_7_8\features-7-8.patch"
```

Run the second command only if the check succeeds. If the check fails, your local files differ from the supplied snapshot. Do not force-apply or overwrite the whole project: inspect `git status` and the error first. The delivery also includes the complete updated project for comparison or a separate demo.

## 2. Start MySQL in XAMPP and migrate

The existing application expects `users(user_id, name, password, role, ...)`. Feature tables are additive; no existing user, room or room-request records are dropped. Back up your development database before changing its schema.

In PowerShell, from the project root:

```powershell
Copy-Item config\local.example.php config\local.php
```

If `config/local.php` already exists, edit it instead of overwriting it. Set `DB_NAME`, `DB_USER` and `DB_PASSWORD` to match your existing database. Defaults are `hostel_db`, `root`, and an empty password, matching the supplied code.

```powershell
& "C:\xampp\php\php.exe" scripts\migrate.php
```

Expected output: `Features 7 and 8 tables are ready. Existing records preserved.` The migration is safe to rerun. In phpMyAdmin you can alternatively select your **existing** database and import `database/007_008.sql`.

## 3. Run the application

Leave XAMPP MySQL running. From the project root:

```powershell
& "C:\xampp\php\php.exe" -S 127.0.0.1:8000 scripts\router.php
```

Keep that terminal open. Browse to **http://127.0.0.1:8000/index.php** and sign in with your existing accounts. The included router blocks private application folders. Alternatively place the project under XAMPP `htdocs`, enable Apache, and use its usual localhost URL; keep the supplied `.htaccess` files.

Use PHP 8.0+ with PDO MySQL enabled. The actual verification environment used PHP 8.4. If `php` is already on PATH, you can replace the quoted XAMPP executable with `php`.

## 4. Demonstrate Feature 7

1. Sign in as a user whose database role is **authority**.
2. Open **Rent & Meal Billing** or **Bills**.
3. Expand **Create a monthly invoice**, select a resident and enter their email, month and due date.
4. Example: rent `3000`, utilities `500`, meals `180`, violation `100`, weekly fine `50`. Add an explanation. Total must be **BDT 3,780.00**.
5. Sign in as that student in a separate browser profile/incognito window. Open **My Bills & Payments**.
6. Submit `1000` with a unique transaction reference. The balance remains `3780` while pending.
7. As authority, verify that reference and add a verification note. Balance becomes **BDT 2,780.00**. Repeated verification is rejected.
8. Students can request a payment extension. Authority approves/rejects with a reason. Approval exempts unposted penalty dates from request date through the approved date; it does not erase existing penalties.
9. Open **Print statement** for the itemized invoice and payment history.

The uploaded meal module (Feature 6) is empty. Meal totals are therefore entered explicitly by authority and documented in the charge explanation. The feature does **not** silently invent meal counts or claim automatic Feature 6 integration.

### Overdue fines and automatic email

The due date includes the full day in `Asia/Dhaka`. A fine is assessed on due date + 1 day, then +8, +15, etc., while unpaid. Both the amount and the charge breakdown are entered by authority. Zero weekly fine disables penalties for that invoice. Each invoice/interval is unique, so rerunning the job cannot double-charge that interval. Payment submission/review first updates applicable late fees.

Run this in a **second terminal**:

```powershell
& "C:\xampp\php\php.exe" scripts\billing_daily.php
```

For a quick overdue demo, create an invoice with a past due date in its billing month and run the job. A pending payment does not stop late charges until verified. Fully settled invoices receive no new fines.

By default `MAIL_TRANSPORT=preview`: emails are queued and then written to `storage/mail/*.eml`. Open an `.eml` file locally to show the deadline and penalty message. The authority invoice page shows `queued`, `preview`, `sent` or `failed`. **Preview is not a real sent email.** This lets you demonstrate safely without emailing real residents.

For actual delivery, configure PHP's SMTP/sendmail transport, set a real `MAIL_FROM` and set `MAIL_TRANSPORT=mail` in `config/local.php`. The worker retries failures up to five times. `sent` means the configured mail transport accepted the message, not guaranteed inbox receipt. Preview messages are not retroactively sent when switching transport; create a new test invoice with an address you control after configuring delivery.

To automate locally on Windows, open **Task Scheduler → Create Task**:

- Trigger: daily, repeat every **5 minutes**, indefinitely.
- Program: `C:\xampp\php\php.exe`
- Arguments: `"C:\path\to\your\project\scripts\billing_daily.php"`
- Start in: `C:\path\to\your\project`
- Choose “Do not start a new instance” when the task is already running.

On a Unix host, run the same CLI script via cron. No page needs to stay open. Real email requires your mail-server setup; the code cannot supply your account credentials.

## 5. Demonstrate Feature 8

Use three separate browser sessions for student, authority and staff.

1. Student → **Maintenance Tickets** → enter location, category, title and description.
2. Authority → **Maintenance Tickets & Assignment** → open the ticket, select priority, select a user with role **maintenance**, set **Assigned**, and add a note.
3. Assigned staff → **My Assigned Tasks** → set **In progress** and add a progress note.
4. Keep the student's ticket page open. Status, staff, priority and history update automatically within about **10 seconds**; no reload is needed.
5. Staff → set **Resolved** with a resolution note. Student sees it in the history.
6. Authority may reopen a resolved ticket as **Pending** with a reason; this clears the assignment.

Students see only their own complaints; maintenance staff see only assigned tickets. Authority manages all. Warden has read-only visibility in this snapshot. Floor-scoped restrictions are not claimed because the supplied users schema/code has no verified floor-scope mapping.

This is Feature 8 ticket assignment, not the separate Feature 9 scheduling/proof-of-completion module. That module remains outside this update.

## 6. Optional clean demo when you do not have the team's database

Do this only in a separate local demo setup. Import `database/demo_mysql.sql` in phpMyAdmin. It creates **hostel_features_demo**, not `hostel_db`, and refuses to overwrite existing demo tables. Set `DB_NAME=hostel_features_demo` in `config/local.php`, then run `scripts/migrate.php`.

| Username | Password | Role |
|---|---|---|
| demo_student | demo123 | student |
| demo_student2 | demo123 | student |
| demo_authority | demo123 | authority |
| demo_staff | demo123 | maintenance |
| demo_staff2 | demo123 | maintenance |
| demo_warden | demo123 | warden |

These are local demonstration accounts compatible with the original login code. Never use them on a public host. The existing application's plaintext-password authentication is unchanged; this update does not claim production-ready account security.

## 7. Test and commit using your own Git identity

The repeatable backend suite uses an isolated in-memory SQLite database, not your hostel database:

```powershell
& "C:\xampp\php\php.exe" tests\features_test.php
```

Enable `extension=pdo_sqlite` in XAMPP's CLI `php.ini` if the test reports `could not find driver`. Application operation still uses MySQL. A disposable, **empty** MySQL test database can alternatively be supplied through `TEST_DSN`, `TEST_DB_USER` and `TEST_DB_PASSWORD`. The tests refuse a nonempty database.

Inspect the changes:

```powershell
git diff --check
git diff --stat
git status
```

Set your real identity if it is not already configured (replace both placeholders):

```powershell
git config user.name "YOUR REAL NAME"
git config user.email "YOUR VERIFIED GITHUB EMAIL"
```

Then commit the complete tested update locally:

```powershell
git add .gitignore .htaccess config controllers models index.php views assets services database scripts tests docs README.md storage/mail/.gitkeep
git diff --cached --stat
git commit -m "Implement F07 billing payments and late fees; F08 maintenance tracking"
git log -1 --oneline
```

`config/local.php`, generated emails and SQLite files are ignored. Check the staged list before committing. This commit uses **your** local Git identity. The package's workspace commit history is not a replacement for the team's original history.

When you are ready to upload the branch:

```powershell
git remote -v
git push -u origin feature/billing-maintenance
```

Confirm `origin` points to `https://github.com/zaf0425/cse-470-smart-hostel` before pushing. A local commit succeeds without GitHub access; a push needs your normal GitHub authentication and repository permission. No force push is needed. If you stashed earlier work, restore it only after checking this update and resolve conflicts normally.

## Troubleshooting

- **Class/database include error on Linux:** updated controllers use the actual `config/Database.php` filename with exact case.
- **Unknown table:** run `scripts/migrate.php` against the same database used by the web app.
- **No staff in the dropdown:** add a legitimate existing user with database role `maintenance`; no staff accounts are silently created in your real database.
- **No student in the invoice dropdown:** only database role `student` is eligible.
- **No email in your inbox:** preview mode never sends; inspect `.eml`, then configure SMTP/mail if actual delivery is required.
- **No automatic late fines:** configure Task Scheduler. Manual CLI run processes missed intervals; refresh the invoice afterward.
- **Access denied after switching users:** use separate incognito/browser profiles to avoid sharing the same session.
- **Ticket changed message:** another user updated it; reload the form. The version check protects against overwriting their update.

## Files and viva explanation

- `controllers/billingcontroller.php`: validates request context, checks login/CSRF, calls billing model, redirects or renders.
- `models/bill.php`: invoice rules, exact money calculations, locked payment review, extension decisions and idempotent late fees.
- `controllers/maintenancecontroller.php`: role-aware ticket pages, form actions and read-only polling endpoint.
- `models/maintenance.php`: ticket ownership, staff assignment, allowed status transitions, version checking and history.
- `views/billing` and `views/maintenance`: forms, tables and live progress display.
- `services/feature_support.php`: shared validation, authorization, transactions and view helpers.
- `services/mail_queue.php`: queue processing and preview/mail adapters.
- `scripts/billing_daily.php`: scheduled fine assessment and mail worker.
- `database/007_008.sql`: additive schema. Related records reference new parent tables; existing user IDs are validated by the application rather than assuming the team's MySQL integer type.

AI assistance was used to implement and test this update. Review and understand the submitted code, adapt it with your team, and include that assistance in the course disclosure. The validation report states checks actually executed; it does not claim that the team has already performed them or that faculty has approved the work.
