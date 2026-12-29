# cse-470-smart-hostel

Features 7 and 8 have been added to the existing PHP MVC project.

- [Windows setup, demo and local commit guide](docs/FEATURES_7_8_START_HERE.md)
- [Verification report](docs/VALIDATION.md)

Run `php scripts/migrate.php` against the existing database, then `php -S 127.0.0.1:8000 scripts/router.php`.

Email defaults to local preview mode. Configure the mail transport and schedule `scripts/billing_daily.php` for actual automatic email.

## Features 9, 16 and 17

- [Staff scheduling, notice board and lost & found: setup, testing and Git instructions](docs/FEATURES_9_16_17.md).
- After the existing migration, run `php scripts/migrate_9_16_17.php` against the same hostel database. This creates only the new feature tables.
