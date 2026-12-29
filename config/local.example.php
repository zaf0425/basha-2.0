<?php
// Copy to local.php (ignored by Git). XAMPP defaults below; change only as needed.
putenv('DB_HOST=localhost');
putenv('DB_NAME=hostel_db');
putenv('DB_USER=root');
putenv('DB_PASSWORD=');
// preview writes .eml messages locally; it DOES NOT send mail to students.
// Use mail only after configuring PHP mail()/sendmail/SMTP in your environment.
putenv('MAIL_TRANSPORT=preview');
putenv('MAIL_FROM=hostel@example.com');
