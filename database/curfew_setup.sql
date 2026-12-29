
CREATE TABLE IF NOT EXISTS curfew_logs (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  warden_id INT NOT NULL,
  floor_number VARCHAR(20) NULL,
  curfew_date DATE NOT NULL,
  curfew_deadline TIME NOT NULL DEFAULT '22:30:00',
  exit_time DATETIME NULL,
  return_time DATETIME NULL,
  status ENUM('on_time', 'late', 'missing') NOT NULL DEFAULT 'on_time',
  late_minutes INT NOT NULL DEFAULT 0,
  penalty_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  penalty_applied TINYINT(1) NOT NULL DEFAULT 0,
  alert_sent TINYINT(1) NOT NULL DEFAULT 0,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_curfew_date (curfew_date),
  INDEX idx_student_status (student_id, status)
);

ALTER TABLE users ADD COLUMN IF NOT EXISTS floor_number VARCHAR(20) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS emergency_contact_name VARCHAR(100) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS emergency_contact_email VARCHAR(150) NULL;