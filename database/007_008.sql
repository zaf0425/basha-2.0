-- Additive migration. Never drops or modifies existing users, rooms or room_requests.
CREATE TABLE IF NOT EXISTS billing_invoices (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 student_id INTEGER NOT NULL,
 period VARCHAR(7) NOT NULL,
 due_date VARCHAR(10) NOT NULL,
 email VARCHAR(254) NOT NULL,
 rent_cents BIGINT NOT NULL,
 utilities_cents BIGINT NOT NULL,
 meals_cents BIGINT NOT NULL,
 violation_cents BIGINT NOT NULL,
 weekly_fine_cents BIGINT NOT NULL,
 notes TEXT NOT NULL,
 created_by INTEGER NOT NULL,
 created_at VARCHAR(19) NOT NULL,
 UNIQUE(student_id,period)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS billing_payments (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 invoice_id INTEGER NOT NULL,
 amount_cents BIGINT NOT NULL,
 method VARCHAR(30) NOT NULL,
 reference VARCHAR(120) NOT NULL UNIQUE,
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 submitted_by INTEGER NOT NULL,
 reviewed_by INTEGER NULL,
 review_note TEXT NULL,
 created_at VARCHAR(19) NOT NULL,
 reviewed_at VARCHAR(19) NULL,
 FOREIGN KEY(invoice_id) REFERENCES billing_invoices(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS billing_penalties (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 invoice_id INTEGER NOT NULL,
 period_index INTEGER NOT NULL,
 assessed_date VARCHAR(10) NOT NULL,
 amount_cents BIGINT NOT NULL,
 created_at VARCHAR(19) NOT NULL,
 UNIQUE(invoice_id,period_index),
 FOREIGN KEY(invoice_id) REFERENCES billing_invoices(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS billing_extensions (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 invoice_id INTEGER NOT NULL,
 reason TEXT NOT NULL,
 requested_until VARCHAR(10) NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 review_note TEXT NULL,
 reviewed_by INTEGER NULL,
 created_at VARCHAR(19) NOT NULL,
 reviewed_at VARCHAR(19) NULL,
 FOREIGN KEY(invoice_id) REFERENCES billing_invoices(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS app_mail_outbox (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 event_key VARCHAR(160) NOT NULL UNIQUE,
 invoice_id INTEGER NOT NULL,
 recipient VARCHAR(254) NOT NULL,
 subject VARCHAR(200) NOT NULL,
 body TEXT NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'queued',
 attempts INTEGER NOT NULL DEFAULT 0,
 last_error TEXT NULL,
 created_at VARCHAR(19) NOT NULL,
 sent_at VARCHAR(19) NULL,
 FOREIGN KEY(invoice_id) REFERENCES billing_invoices(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS maintenance_tickets (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 student_id INTEGER NOT NULL,
 location VARCHAR(120) NOT NULL,
 category VARCHAR(30) NOT NULL,
 title VARCHAR(150) NOT NULL,
 description TEXT NOT NULL,
 priority VARCHAR(20) NOT NULL DEFAULT 'normal',
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 assigned_to INTEGER NULL,
 version INTEGER NOT NULL DEFAULT 1,
 created_at VARCHAR(19) NOT NULL,
 updated_at VARCHAR(19) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS maintenance_events (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 ticket_id INTEGER NOT NULL,
 actor_id INTEGER NOT NULL,
 status VARCHAR(20) NOT NULL,
 note TEXT NOT NULL,
 created_at VARCHAR(19) NOT NULL,
 FOREIGN KEY(ticket_id) REFERENCES maintenance_tickets(id)
) ENGINE=InnoDB;
