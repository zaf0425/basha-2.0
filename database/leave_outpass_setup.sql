CREATE TABLE IF NOT EXISTS leave_outpass_requests (
  request_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  request_type ENUM('leave', 'outpass') NOT NULL DEFAULT 'outpass',
  from_datetime DATETIME NOT NULL,
  to_datetime DATETIME NOT NULL,
  reason TEXT NOT NULL,
  document_path VARCHAR(255) NULL,

  warden_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  warden_id INT NULL,
  warden_remark VARCHAR(255) NULL,
  warden_action_at DATETIME NULL,

  authority_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  authority_id INT NULL,
  authority_remark VARCHAR(255) NULL,
  authority_action_at DATETIME NULL,

  overall_status ENUM('pending_warden', 'pending_authority', 'approved', 'rejected') NOT NULL DEFAULT 'pending_warden',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_leave_student (student_id),
  INDEX idx_leave_status (overall_status)
);