-- OPTIONAL: fresh local demonstration database only. Does not touch hostel_db.
-- Refuses to overwrite existing demo tables. Never run on a production database.
CREATE DATABASE IF NOT EXISTS hostel_features_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hostel_features_demo;
CREATE TABLE users (
 user_id INTEGER PRIMARY KEY AUTO_INCREMENT,
 name VARCHAR(100) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role VARCHAR(30) NOT NULL,
 sleep_schedule VARCHAR(50) DEFAULT 'Night Owl',
 study_habits VARCHAR(50) DEFAULT 'Quiet Library'
) ENGINE=InnoDB;
CREATE TABLE rooms (
 room_id INTEGER PRIMARY KEY AUTO_INCREMENT,
 room_number VARCHAR(20) NOT NULL,
 capacity INTEGER NOT NULL DEFAULT 2,
 occupied INTEGER NOT NULL DEFAULT 0,
 status VARCHAR(20) NOT NULL DEFAULT 'available'
) ENGINE=InnoDB;
CREATE TABLE room_requests (
 request_id INTEGER PRIMARY KEY AUTO_INCREMENT,
 user_id INTEGER NOT NULL,
 request_type VARCHAR(30) NOT NULL,
 reason TEXT NOT NULL,
 preferred_floor_1 INTEGER,
 preferred_floor_2 INTEGER,
 preferred_floor_3 INTEGER,
 target_user_id INTEGER NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
-- Demo passwords are intentionally compatible with the existing login implementation.
-- These accounts are for local testing only. Existing users are not modified.
INSERT INTO users(name,password,role) VALUES
('demo_student','demo123','student'),
('demo_student2','demo123','student'),
('demo_authority','demo123','authority'),
('demo_staff','demo123','maintenance'),
('demo_staff2','demo123','maintenance'),
('demo_warden','demo123','warden');
INSERT INTO rooms(room_number,capacity,occupied) VALUES('201',2,0),('202',2,0);
