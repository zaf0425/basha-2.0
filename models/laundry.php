<?php
class Laundry {
    private $conn;

    public function __construct($db) {
        $this->conn =$db;
        $this->ensureCleanFourMachines();$this->syncMachineStatuses();
    }

    // Keep strictly 2 Washers and 2 Dryers (removes accidental duplicate seed rows)
    private function ensureCleanFourMachines() {
        $stmt =$this->conn->query("SELECT id, machine_name, type, status FROM laundry_machines ORDER BY id ASC");
        $rows =$stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($rows) > 4) {$seen = [];
            foreach ($rows as$r) {
                $key = strtolower(trim($r['machine_name']));
                if (isset($seen[$key])) {$keepId = $seen[$key];
                    $dupId = (int)$r['id'];
                    $upd =$this->conn->prepare("UPDATE laundry_bookings SET machine_id = ? WHERE machine_id = ?");
                    $upd->execute([$keepId,$dupId]);
                    $del =$this->conn->prepare("DELETE FROM laundry_machines WHERE id = ?");
                    $del->execute([$dupId]);
                } else {
                    $seen[$key] = (int)$r['id'];
                }
            }
        }
    }

    // Sync machine status with active bookings (unless under maintenance)
    public function syncMachineStatuses() {
        $machines =$this->conn->query("SELECT id, status FROM laundry_machines")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($machines as$m) {
            $id = (int)$m['id'];
            $currentStatus = strtolower(trim($m['status'] ?? 'available'));

            // Keep maintenance locked until warden sets it back to available
            if ($currentStatus === 'maintenance') {
                continue;
            }

            $chk =$this->conn->prepare("SELECT COUNT(*) FROM laundry_bookings WHERE machine_id = ? AND status = 'booked'");
            $chk->execute([$id]);
            $activeCount = (int)$chk->fetchColumn();

            $targetStatus = ($activeCount > 0) ? 'in_use' : 'available';
            if ($currentStatus !==$targetStatus) {
                $upd =$this->conn->prepare("UPDATE laundry_machines SET status = ? WHERE id = ?");
                $upd->execute([$targetStatus,$id]);
            }
        }
    }

    // Get all 4 machines (2 Washers, 2 Dryers)
    public function getAllMachines() {
        $this->syncMachineStatuses();$query = "SELECT * FROM laundry_machines ORDER BY id ASC LIMIT 4";
        $stmt =$this->conn->prepare($query);$stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Student reserves a washing or drying slot
    public function bookSlot($user_id,$machine_id, $slot_date,$time_slot) {
        $machine_id = (int)$machine_id;

        // Check machine availability first
        $mStmt =$this->conn->prepare("SELECT machine_name, status FROM laundry_machines WHERE id = ?");
        $mStmt->execute([$machine_id]);
        $machine =$mStmt->fetch(PDO::FETCH_ASSOC);

        if (!$machine) {
            return ["success" => false, "message" => "Selected machine does not exist."];
        }

        $mStatus = strtolower(trim($machine['status']));
        if ($mStatus === 'maintenance') {
            return ["success" => false, "message" => "{$machine['machine_name']} is currently under Maintenance and cannot be booked."];
        }
        if ($mStatus === 'in_use') {
            return ["success" => false, "message" => "{$machine['machine_name']} is currently In Use! Please choose an Available machine."];
        }

        // Check if slot is already booked to avoid conflict
        $checkQuery = "SELECT id FROM laundry_bookings WHERE machine_id = ? AND slot_date = ? AND time_slot = ? AND status = 'booked'";
        $stmt = $this->conn->prepare($checkQuery);
        $stmt->execute([$machine_id, $slot_date,$time_slot]);
        
        if ($stmt->rowCount() > 0) {
            return ["success" => false, "message" => "This slot is already booked for this machine! Choose another time or machine."];
        }

        // Insert new booking and immediately mark machine as 'in_use'
        $insertQuery = "INSERT INTO laundry_bookings (user_id, machine_id, slot_date, time_slot, status) VALUES (?, ?, ?, ?, 'booked')";
        $stmt = $this->conn->prepare($insertQuery);
        if ($stmt->execute([$user_id,$machine_id, $slot_date,$time_slot])) {
            $upd =$this->conn->prepare("UPDATE laundry_machines SET status = 'in_use' WHERE id = ?");
            $upd->execute([$machine_id]);
            return ["success" => true, "message" => "Laundry slot reserved! {$machine['machine_name']} is now marked as In Use."];
        }
        
        return ["success" => false, "message" => "Failed to book slot. Please try again."];
    }

    // Get bookings for a specific student
    public function getUserBookings($user_id) {$query = "SELECT b.*, m.machine_name, m.type 
                  FROM laundry_bookings b 
                  JOIN laundry_machines m ON b.machine_id = m.id 
                  WHERE b.user_id = ? 
                  ORDER BY b.slot_date DESC, b.id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get ALL student bookings for Warden tracking
    public function getAllBookings() {
        $query = "SELECT b.*, m.machine_name, m.type, u.name AS student_name
                  FROM laundry_bookings b
                  JOIN laundry_machines m ON b.machine_id = m.id
                  JOIN users u ON b.user_id = u.user_id
                  ORDER BY b.slot_date DESC, b.time_slot ASC, b.id DESC";
        $stmt =$this->conn->prepare($query);$stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Warden removes a student's booking and frees the machine if no active bookings remain
    public function removeBooking($booking_id) {
        $booking_id = (int)$booking_id;

        $find =$this->conn->prepare("SELECT machine_id FROM laundry_bookings WHERE id = ?");
        $find->execute([$booking_id]);
        $row =$find->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return ["success" => false, "message" => "Booking not found."];
        }

        $machine_id = (int)$row['machine_id'];
        $del =$this->conn->prepare("DELETE FROM laundry_bookings WHERE id = ?");
        if ($del->execute([$booking_id])) {$this->syncMachineStatuses();
            return ["success" => true, "message" => "Student laundry booking (#$booking_id) removed and machine availability updated."];
        }
        return ["success" => false, "message" => "Failed to remove booking."];
    }

    // Warden updates machine status: ONLY 'available' <-> 'maintenance', and NEVER if 'in_use'
    public function updateMachineStatus($machine_id,$newStatus) {
        $machine_id = (int)$machine_id;
        $newStatus = strtolower(trim($newStatus));

        // Normalize status values to match MySQL ENUM ('available', 'in_use', 'maintenance')
        if (!in_array($newStatus, ['available', 'maintenance'], true)) {
            return ["success" => false, "message" => "Invalid status selection. Warden can only set Available or Maintenance."];
        }

        $stmt =$this->conn->prepare("SELECT machine_name, status FROM laundry_machines WHERE id = ?");
        $stmt->execute([$machine_id]);
        $machine =$stmt->fetch(PDO::FETCH_ASSOC);

        if (!$machine) {
            return ["success" => false, "message" => "Machine not found."];
        }

        $currentStatus = strtolower(trim($machine['status']));

        // Block setting an IN USE machine to Maintenance
        if ($currentStatus === 'in_use') {
            return [
                "success" => false,
                "message" => "Cannot put {$machine['machine_name']} into Maintenance while it is IN USE! Remove the active student booking first."
            ];
        }

        $upd =$this->conn->prepare("UPDATE laundry_machines SET status = ? WHERE id = ?");
        if ($upd->execute([$newStatus,$machine_id])) {
            $label = ($newStatus === 'maintenance') ? 'Maintenance' : 'Available';
            return ["success" => true, "message" => "{$machine['machine_name']} status updated to$label."];
        }
        return ["success" => false, "message" => "Failed to update machine status."];
    }
}
?>