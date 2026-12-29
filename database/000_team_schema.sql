-- Structure-only baseline from the supplied team database.
-- Import ONLY into a newly created empty database. No user records or passwords.
-- Removed the legacy fixed password default and existing AUTO_INCREMENT counters.

CREATE TABLE `daily_meal_preferences` (
  `pref_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `meal_date` date NOT NULL,
  `breakfast` tinyint(1) NOT NULL DEFAULT 1,
  `lunch` tinyint(1) NOT NULL DEFAULT 1,
  `snack` tinyint(1) NOT NULL DEFAULT 1,
  `dinner` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `guest_meal_bookings` (
  `guest_booking_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `meal_date` date NOT NULL,
  `guest_name` varchar(100) NOT NULL,
  `breakfast` tinyint(1) NOT NULL DEFAULT 0,
  `lunch` tinyint(1) NOT NULL DEFAULT 0,
  `snack` tinyint(1) NOT NULL DEFAULT 0,
  `dinner` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `laundry_bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `machine_id` int(11) NOT NULL,
  `slot_date` date NOT NULL,
  `time_slot` varchar(50) NOT NULL,
  `status` enum('booked','completed','cancelled') DEFAULT 'booked',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `laundry_machines` (
  `id` int(11) NOT NULL,
  `machine_name` varchar(50) NOT NULL,
  `type` enum('washer','dryer') NOT NULL,
  `status` enum('available','in_use','maintenance') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `roommate_pairs` (
  `pair_id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `partner_id` int(11) NOT NULL,
  `requester_status` enum('accepted','pending','rejected') DEFAULT 'accepted',
  `partner_status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `status` enum('pending','paired','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `roommate_pair_requests` (
  `pair_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `status` enum('Pending','Accepted','Rejected') NOT NULL DEFAULT 'Pending',
  `room_allocated` tinyint(1) NOT NULL DEFAULT 0,
  `allocated_room` varchar(10) DEFAULT NULL,
  `warden_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `roommate_preferences` (
  `pref_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `sleep_schedule` enum('Stay up late','Sleep early') NOT NULL,
  `preferred_floor` tinyint(4) NOT NULL,
  `study_environment` enum('Quiet working environment','Music playing') NOT NULL,
  `guest_frequency` enum('Almost never','Moderately','Quite often') NOT NULL,
  `extra_notes` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `rooms` (
  `room_id` int(11) NOT NULL,
  `room_number` varchar(10) NOT NULL,
  `capacity` int(11) DEFAULT 2,
  `occupied` int(11) DEFAULT 0,
  `status` enum('available','full') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `room_requests` (
  `request_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `request_type` varchar(50) NOT NULL,
  `target_user_id` int(11) DEFAULT NULL,
  `preferred_floor_1` int(11) DEFAULT NULL,
  `preferred_floor_2` int(11) DEFAULT NULL,
  `preferred_floor_3` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `room_swap_requests` (
  `swap_id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `roommate_id` int(11) DEFAULT NULL,
  `current_room` varchar(10) NOT NULL,
  `preferred_floor` tinyint(4) NOT NULL,
  `preferred_room` varchar(10) NOT NULL,
  `complaint` text NOT NULL,
  `roommate_status` enum('Not Required','Pending','Agreed','Declined') NOT NULL DEFAULT 'Not Required',
  `warden_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `final_allocated_room` varchar(10) DEFAULT NULL,
  `warden_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('student','authority','kitchen','maintenance','warden') NOT NULL DEFAULT 'student',
  `room_number` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `gender` enum('male','female') DEFAULT 'male',
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `weekly_menu_items` (
  `menu_item_id` int(11) NOT NULL,
  `week_number` int(11) NOT NULL DEFAULT 1,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `meal_type` enum('Breakfast','Lunch','Snacks','Dinner') NOT NULL,
  `food_name` varchar(150) NOT NULL,
  `calories` int(11) DEFAULT 0,
  `protein_g` decimal(5,1) DEFAULT 0.0,
  `tags` varchar(255) DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `daily_meal_preferences`
  ADD PRIMARY KEY (`pref_id`),
  ADD UNIQUE KEY `unique_student_date` (`user_id`,`meal_date`);

ALTER TABLE `guest_meal_bookings`
  ADD PRIMARY KEY (`guest_booking_id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `laundry_bookings`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `laundry_machines`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `roommate_pairs`
  ADD PRIMARY KEY (`pair_id`),
  ADD KEY `requester_id` (`requester_id`),
  ADD KEY `partner_id` (`partner_id`);

ALTER TABLE `roommate_pair_requests`
  ADD PRIMARY KEY (`pair_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

ALTER TABLE `roommate_preferences`
  ADD PRIMARY KEY (`pref_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

ALTER TABLE `rooms`
  ADD PRIMARY KEY (`room_id`),
  ADD UNIQUE KEY `room_number` (`room_number`);

ALTER TABLE `room_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `room_swap_requests`
  ADD PRIMARY KEY (`swap_id`),
  ADD KEY `fk_swap_requester` (`requester_id`),
  ADD KEY `fk_swap_roommate` (`roommate_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `weekly_menu_items`
  ADD PRIMARY KEY (`menu_item_id`),
  ADD KEY `idx_week_day` (`week_number`,`day_of_week`);

ALTER TABLE `daily_meal_preferences`
  MODIFY `pref_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `guest_meal_bookings`
  MODIFY `guest_booking_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `laundry_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `laundry_machines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `roommate_pairs`
  MODIFY `pair_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `roommate_pair_requests`
  MODIFY `pair_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `roommate_preferences`
  MODIFY `pref_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `rooms`
  MODIFY `room_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `room_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `room_swap_requests`
  MODIFY `swap_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `weekly_menu_items`
  MODIFY `menu_item_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `daily_meal_preferences`
  ADD CONSTRAINT `daily_meal_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `guest_meal_bookings`
  ADD CONSTRAINT `guest_meal_bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `roommate_pairs`
  ADD CONSTRAINT `roommate_pairs_ibfk_1` FOREIGN KEY (`requester_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `roommate_pairs_ibfk_2` FOREIGN KEY (`partner_id`) REFERENCES `users` (`user_id`);

ALTER TABLE `roommate_pair_requests`
  ADD CONSTRAINT `roommate_pair_requests_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `roommate_pair_requests_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `roommate_preferences`
  ADD CONSTRAINT `roommate_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `room_requests`
  ADD CONSTRAINT `room_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

ALTER TABLE `room_swap_requests`
  ADD CONSTRAINT `fk_swap_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_swap_roommate` FOREIGN KEY (`roommate_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
