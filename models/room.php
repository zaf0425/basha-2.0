<?php
class room {
    private $conn;
    private $table = "rooms";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Existing method to fetch available rooms
    public function getAvailableRooms() {
        $query = "SELECT * FROM " . $this->table . " WHERE status = 'available'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Feature 1: Allocation by Gender & Preferred Floors
    public function allocateRoom($userId, $gender, $floor1, $floor2, $floor3) {
        $query = "SELECT room_id FROM " . $this->table . " 
                  WHERE capacity > occupied 
                  AND (room_number LIKE :f1 OR room_number LIKE :f2 OR room_number LIKE :f3) 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $f1 = $floor1 . "%";
        $f2 = $floor2 . "%";
        $f3 = $floor3 . "%";
        $stmt->bindParam(':f1', $f1);
        $stmt->bindParam(':f2', $f2);
        $stmt->bindParam(':f3', $f3);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Feature 2: Apply for Room Change / Swap
    public function createRoomRequest($userId, $type, $reason, $f1, $f2, $f3, $targetUserId = null) {
        $query = "INSERT INTO room_requests (user_id, request_type, reason, preferred_floor_1, preferred_floor_2, preferred_floor_3, target_user_id) 
                  VALUES (:user_id, :type, :reason, :f1, :f2, :f3, :target_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':reason', $reason);
        $stmt->bindParam(':f1', $f1);
        $stmt->bindParam(':f2', $f2);
        $stmt->bindParam(':f3', $f3);
        $stmt->bindParam(':target_id', $targetUserId);
        return $stmt->execute();
    }

    // Feature 3: Match Roommates based on Lifestyle Questionnaire
    public function findMatches($userId, $sleep, $study) {
        $query = "SELECT u.user_id, u.name, rp.sleep_schedule, rp.study_environment AS study_habits
                  FROM users u
                  INNER JOIN roommate_preferences rp ON rp.user_id = u.user_id
                  WHERE u.user_id != :user_id AND u.role = 'student'
                  AND (rp.sleep_schedule = :sleep OR rp.study_environment = :study)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':sleep', $sleep);
        $stmt->bindParam(':study', $study);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fetch all student requests for Authority Review Dashboard
    public function getAllRequests() {
        $query = "SELECT r.*, u.name as student_name 
                  FROM room_requests r 
                  JOIN users u ON r.user_id = u.user_id 
                  ORDER BY r.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Update request status (Approved / Rejected) by Authority
    public function updateRequestStatus($requestId, $status) {
        $query = "UPDATE room_requests SET status = :status WHERE request_id = :request_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':request_id', $requestId);
        return $stmt->execute();
    }

    // Fetch a student's requests to display status notifications
    public function getStudentRequests($userId) {
        $query = "SELECT * FROM room_requests WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --- OCCUPANCY DASHBOARD METHODS ---

    // Auto-syncs approved Roommate Allocations & Room Swaps into `users.room_number`
    // and updates every room's `occupied` count and `status`
    public function syncRoomCounts() {
        // 1. Sync approved Roommate Pairs -> users.room_number (only if currently empty)
        try {
            $this->conn->exec("
                UPDATE users u
                JOIN roommate_pair_requests rp
                  ON (u.user_id = rp.sender_id OR u.user_id = rp.receiver_id)
                SET u.room_number = rp.allocated_room
                WHERE rp.warden_status = 'Approved'
                  AND rp.allocated_room IS NOT NULL
                  AND rp.allocated_room != ''
                  AND (u.room_number IS NULL OR u.room_number = '')
            ");
        } catch (PDOException $e) {
            // Skip if table/columns differ
        }

        // 2. Sync approved Room Swaps -> users.room_number (updates to final_allocated_room)
        try {
            $this->conn->exec("
                UPDATE users u
                JOIN (
                    SELECT sr.requester_id AS uid, sr.final_allocated_room AS new_room
                    FROM room_swap_requests sr
                    WHERE sr.warden_status = 'Approved'
                      AND sr.final_allocated_room IS NOT NULL
                      AND sr.final_allocated_room != ''
                    UNION ALL
                    SELECT sr.roommate_id AS uid, sr.final_allocated_room AS new_room
                    FROM room_swap_requests sr
                    WHERE sr.warden_status = 'Approved'
                      AND sr.roommate_id IS NOT NULL
                      AND sr.final_allocated_room IS NOT NULL
                      AND sr.final_allocated_room != ''
                ) sw ON sw.uid = u.user_id
                SET u.room_number = sw.new_room
            ");
        } catch (PDOException $e) {
            // Skip if table/columns differ
        }

        // 3. Recalculate every room's `occupied` count and `status`
        $sql = "UPDATE rooms r
                LEFT JOIN (
                    SELECT room_number, COUNT(*) AS cnt
                    FROM users
                    WHERE role = 'student' AND room_number IS NOT NULL AND room_number != ''
                    GROUP BY room_number
                ) u ON u.room_number = r.room_number
                SET r.occupied = COALESCE(u.cnt, 0),
                    r.status = CASE
                        WHEN COALESCE(u.cnt, 0) >= r.capacity THEN 'full'
                        ELSE 'available'
                    END";
        $this->conn->exec($sql);
    }

    // Returns live counts for Homescreen & Occupancy Dashboard
    public function getOccupancySummary() {
        $this->syncRoomCounts();

        $studentStmt = $this->conn->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
        $registeredStudents = (int)$studentStmt->fetchColumn();

        $roomStmt = $this->conn->query("
            SELECT 
                COUNT(*) AS total_rooms,
                COALESCE(SUM(CASE WHEN occupied > 0 THEN 1 ELSE 0 END), 0) AS filled_rooms,
                COALESCE(SUM(CASE WHEN occupied = 0 THEN 1 ELSE 0 END), 0) AS vacant_rooms,
                COALESCE(SUM(CASE WHEN occupied >= capacity THEN 1 ELSE 0 END), 0) AS full_rooms,
                COALESCE(SUM(occupied), 0) AS occupied_beds,
                COALESCE(SUM(capacity), 0) AS total_beds
            FROM rooms
        ");
        $stats = $roomStmt->fetch(PDO::FETCH_ASSOC);

        return [
            'registered_students' => $registeredStudents,
            'total_rooms'         => (int)($stats['total_rooms'] ?? 0),
            'filled_rooms'        => (int)($stats['filled_rooms'] ?? 0),
            'vacant_rooms'        => (int)($stats['vacant_rooms'] ?? 0),
            'full_rooms'          => (int)($stats['full_rooms'] ?? 0),
            'occupied_beds'       => (int)($stats['occupied_beds'] ?? 0),
            'total_beds'          => (int)($stats['total_beds'] ?? 0),
        ];
    }

    // Lists all rooms along with their assigned students
    public function getAllRoomsWithOccupants() {
        $this->syncRoomCounts();

        $rooms = $this->conn->query("SELECT * FROM rooms ORDER BY room_number ASC")->fetchAll(PDO::FETCH_ASSOC);
        $students = $this->conn->query("
            SELECT user_id, name, email, gender, room_number
            FROM users
            WHERE role = 'student' AND room_number IS NOT NULL AND room_number != ''
            ORDER BY name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $byRoom = [];
        foreach ($students as $s) {
            $byRoom[$s['room_number']][] = $s;
        }

        foreach ($rooms as &$r) {
            $r['occupants'] = $byRoom[$r['room_number']] ?? [];
        }
        return $rooms;
    }

    // Lists registered students who do not currently have a room
    public function getUnassignedStudents() {
        $stmt = $this->conn->query("
            SELECT user_id, name, email, gender
            FROM users
            WHERE role = 'student' AND (room_number IS NULL OR room_number = '')
            ORDER BY name ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Assigns a student to a room (if capacity allows)
    public function assignStudentToRoom($userId, $roomNumber) {
        $roomStmt = $this->conn->prepare("SELECT room_id, capacity, occupied FROM rooms WHERE room_number = :rn LIMIT 1");
        $roomStmt->execute([':rn' => $roomNumber]);
        $room = $roomStmt->fetch(PDO::FETCH_ASSOC);

        if (!$room || (int)$room['occupied'] >= (int)$room['capacity']) {
            return false;
        }

        $updateUser = $this->conn->prepare("UPDATE users SET room_number = :rn WHERE user_id = :uid AND role = 'student'");
        $updateUser->execute([':rn' => $roomNumber, ':uid' => $userId]);

        $this->syncRoomCounts();
        return true;
    }

    // Departs/checks out a student from their room and updates room counts immediately
    public function departStudent($userId) {
        $updateUser = $this->conn->prepare("UPDATE users SET room_number = NULL WHERE user_id = :uid AND role = 'student'");
        $ok = $updateUser->execute([':uid' => $userId]);

        $this->syncRoomCounts();
        return $ok;
    }
}
?>