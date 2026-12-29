# Verification report

Executed on 18 November 2026 against the delivered source based on uploaded snapshot `2a4d27c`.

## Results

- **51 PHP files:** PHP 8.4 syntax checks passed, including existing source and new files.
- **47 assertions on SQLite:** passed using the isolated in-memory test database.
- **47 assertions on MariaDB 11.8 with PDO MySQL:** passed against a clean test database, including rerunning the additive migration.
- **3 concurrent-process MySQL scenarios:** passed. Two creates for one resident/month produced one invoice; two reviews verified one payment once; two assignments using the same ticket version produced one update.
- **30 HTTP/browser checks:** passed. These used an isolated SQLite fixture and PHP's development server with the supplied router. They exercised existing login for six roles; student and authority billing; payment verification; maintenance assignment and resolution; authorization; CSRF; read-only GET restrictions; stored-HTML escaping; private-path blocking; Chromium rendering; mobile viewport width; and automatic ticket polling without reload.
- Desktop invoice/ticket layouts and mobile ticket layout were visually inspected. No clipping or horizontal page overflow was observed in the inspected views.
- `git diff --check`: passed.

## Representative verified results

| Scenario | Observed result |
|---|---|
| Rent 3000 + utilities 500 + meals 180 + violation 100 | Invoice total BDT 3780 |
| Submit BDT 1000 payment | Balance remains BDT 3780 until verified |
| Authority verifies BDT 1000 | Outstanding BDT 2780 |
| Reuse transaction reference / review twice | Rejected |
| Overdue day 1 / retry / day 7 / day 8 | One fine / no duplicate / no second fine / second fine |
| Fully paid invoice | No further late fines |
| Approved extension | Covered unposted intervals skipped; prior penalties preserved |
| Another student requests invoice or complaint | Access denied |
| Unassigned staff requests complaint | Access denied |
| Assigned staff progresses ticket | Assigned → In progress → Resolved |
| Stale ticket form version | Rejected; reload required |
| Live ticket opened by student | Status and history update within polling interval without reload |
| `/storage`, database SQL and `.git` paths through local router | HTTP 403 |
| Mail preview worker run twice | Previews generated once, no messages marked sent |

## Reproduce backend tests

From the project root:

```text
php tests/features_test.php
```

Requires PDO SQLite. For MySQL, point `TEST_DSN` at an **empty disposable database**, set `TEST_DB_USER` and `TEST_DB_PASSWORD`, then run the same test. It refuses a nonempty database. Never point test configuration at the team's actual hostel database.

## Limits of verification

The team's current database dump and Windows/XAMPP installation were not supplied. Runtime checks used schema inferred from the existing source plus the new migration. Recheck the included demo checklist on your own machine after migration. Tests were run by the assistant during development; they are not a claim of testing already performed by the students.

No real email was sent. Actual inbox delivery requires a configured PHP mail transport, sender address, scheduler and provider. Mail handoff can have an ambiguous result if a process crashes after the mail server accepts a message but before its database update; it is not an exactly-once delivery guarantee. Financial interval keys and payment state changes remain transactionally protected.

Feature 6 remains absent in the supplied source: the authority explicitly enters approved meal charges. The original account/authentication and room-module design are retained, apart from session renewal/cookie settings and the Linux include-case fix. Existing plaintext-password authentication, advanced floor scoping, payment gateway transfer/reconciliation and Feature 9 task scheduling are not implemented by this update.
