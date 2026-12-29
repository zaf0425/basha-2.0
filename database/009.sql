-- Feature 9: independent scheduled staff tasks; no existing table is altered.
CREATE TABLE IF NOT EXISTS hostel_staff_tasks (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 title VARCHAR(150) NOT NULL,
 category VARCHAR(30) NOT NULL,
 location VARCHAR(120) NOT NULL,
 description TEXT NOT NULL,
 starts_at VARCHAR(19) NOT NULL,
 ends_at VARCHAR(19) NOT NULL,
 assigned_to INTEGER NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 created_by INTEGER NOT NULL,
 created_at VARCHAR(19) NOT NULL,
 updated_at VARCHAR(19) NOT NULL,
 version INTEGER NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS hostel_staff_task_events (
 id INTEGER PRIMARY KEY AUTO_INCREMENT,
 task_id INTEGER NOT NULL,
 actor_id INTEGER NOT NULL,
 status VARCHAR(20) NOT NULL,
 note TEXT NOT NULL,
 created_at VARCHAR(19) NOT NULL,
 FOREIGN KEY(task_id) REFERENCES hostel_staff_tasks(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS hostel_staff_task_proofs (
 task_id INTEGER PRIMARY KEY,
 submitted_by INTEGER NOT NULL,
 note TEXT NOT NULL,
 created_at VARCHAR(19) NOT NULL,
 mime VARCHAR(30) NOT NULL,
 image_data LONGBLOB NOT NULL,
 FOREIGN KEY(task_id) REFERENCES hostel_staff_tasks(id)
) ENGINE=InnoDB;
