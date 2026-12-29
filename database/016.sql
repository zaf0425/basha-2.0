-- Feature 16: focused notices and audience metadata separate from existing users.
CREATE TABLE IF NOT EXISTS hostel_notice_audience (
 user_id INTEGER PRIMARY KEY,
 block_code VARCHAR(30) NULL,
 study_year INTEGER NULL,
 warden_floor INTEGER NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS hostel_notices (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 author_id INTEGER NOT NULL,
 title VARCHAR(150) NOT NULL,
 body TEXT NOT NULL,
 target_block VARCHAR(30) NULL,
 target_floor INTEGER NULL,
 target_year INTEGER NULL,
 created_at VARCHAR(19) NOT NULL,
 archived_at VARCHAR(19) NULL
) ENGINE=InnoDB;
