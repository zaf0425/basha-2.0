-- Feature 17: separate lost reports, found items, private photos and ownership claims.
CREATE TABLE IF NOT EXISTS hostel_lost_reports (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 reporter_id INTEGER NOT NULL,
 title VARCHAR(150) NOT NULL,
 private_description TEXT NOT NULL,
 lost_on VARCHAR(10) NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'open',
 created_at VARCHAR(19) NOT NULL,
 closed_at VARCHAR(19) NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS hostel_found_items (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 finder_id INTEGER NOT NULL,
 title VARCHAR(150) NOT NULL,
 recovery_location VARCHAR(120) NOT NULL,
 found_on VARCHAR(10) NOT NULL,
 private_details TEXT NOT NULL,
 question_one VARCHAR(250) NOT NULL,
 question_two VARCHAR(250) NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'open',
 created_at VARCHAR(19) NOT NULL,
 returned_at VARCHAR(19) NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS hostel_found_photos (
 item_id INTEGER PRIMARY KEY,
 mime VARCHAR(30) NOT NULL,
 image_data LONGBLOB NOT NULL,
 FOREIGN KEY(item_id) REFERENCES hostel_found_items(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS hostel_item_claims (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 item_id INTEGER NOT NULL,
 claimant_id INTEGER NOT NULL,
 answer_one TEXT NOT NULL,
 answer_two TEXT NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 review_note TEXT NULL,
 reviewed_by INTEGER NULL,
 reviewed_at VARCHAR(19) NULL,
 created_at VARCHAR(19) NOT NULL,
 UNIQUE(item_id,claimant_id),
 FOREIGN KEY(item_id) REFERENCES hostel_found_items(id)
) ENGINE=InnoDB;
