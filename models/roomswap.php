<?php
if (!class_exists('Database')) {
    require_once __DIR__ . '/../config/Database.php';
}

class RoomSwapModel {
    private $pdo;

    public function __construct() {
        $database = new Database();
        $this->pdo = $database->getConnection();
    }

    /**
     * Find the student's current active room & roommate (if sharing a double room)
     * from Warden-approved roommate pair allocations.
     */
    public function getStudentCurrentRoomInfo($userId) {
        $stmt = $this->pdo->prepare("
            SELECT r.pair_id, r.allocated_room, r.sender_id, r.receiver_id,
                   s.name AS sender_name, rec.name AS receiver_name
            FROM roommate_pair_requests r
            INNER JOIN users s ON r.sender_id = s.user_id
            INNER JOIN users rec ON r.receiver_id = rec.user_id
            WHERE (r.sender_id = ? OR r.receiver_id = ?)
              AND r.warden_status = 'Approved'
              AND r.allocated_room IS NOT NULL
              AND r.allocated_room != ''
            ORDER BY r.updated_at DESC
            LIMIT 1
        ");
        $stmt->execute([$userId, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $isSender = ((int)$row['sender_id'] === (int)$userId);
        $roommateId = $isSender ? (int)$row['receiver_id'] : (int)$row['sender_id'];
        $roommateName = $isSender ? $row['receiver_name'] : $row['sender_name'];

        return [
            'pair_id'       => (int)$row['pair_id'],
            'current_room'  => $row['allocated_room'],
            'roommate_id'   => ($roommateId > 0 && $roommateId !== (int)$userId) ? $roommateId : null,
            'roommate_name' => $roommateName
        ];
    }

    /**
     * Build 5-floor x 5-room inventory (1A-5E) showing which rooms are currently occupied.
     */
    public function getRoomInventory() {
        $stmt = $this->pdo->query("
            SELECT allocated_room FROM roommate_pair_requests
            WHERE warden_status = 'Approved' AND allocated_room IS NOT NULL AND allocated_room != ''
        ");
        $occupied = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $letters = ['A', 'B', 'C', 'D', 'E'];
        $inventory = [];
        for ($floor = 1; $floor <= 5; $floor++) {
            foreach ($letters as $letter) {
                $code = $floor . $letter;
                $inventory[] = [
                    'room_code' => $code,
                    'floor'     => $floor,
                    'occupied'  => in_array($code, $occupied, true)
                ];
            }
        }
        return $inventory;
    }

    /**
     * Submit a new room swap request.
     * If the student shares the room with a roommate, roommate_status starts as 'Pending'.
     */
    public function createSwapRequest($requesterId, $preferredFloor, $preferredRoom, $complaint) {
        $roomInfo = $this->getStudentCurrentRoomInfo($requesterId);
        $currentRoom = $roomInfo ? $roomInfo['current_room'] : 'Unassigned';
        $roommateId  = $roomInfo ? $roomInfo['roommate_id'] : null;

        $preferredRoom = strtoupper(trim($preferredRoom));
        if (!preg_match('/^[1-5][A-E]$/', $preferredRoom)) {
            return ['ok' => false, 'msg' => 'Please select a valid room between 1A and 5E.'];
        }
        if ($preferredRoom === $currentRoom) {
            return ['ok' => false, 'msg' => 'Preferred room cannot be the same as your current room (' . $currentRoom . ').'];
        }

        // Prevent duplicate open swap requests for the same room
        $check = $this->pdo->prepare("
            SELECT COUNT(*) FROM room_swap_requests
            WHERE (requester_id = ? OR roommate_id = ?)
              AND warden_status = 'Pending'
              AND roommate_status IN ('Not Required', 'Pending', 'Agreed')
        ");
        $check->execute([$requesterId, $requesterId]);
        if ((int)$check->fetchColumn() > 0) {
            return ['ok' => false, 'msg' => 'You already have an active room swap request in progress.'];
        }

        $roommateStatus = $roommateId ? 'Pending' : 'Not Required';

        $stmt = $this->pdo->prepare("
            INSERT INTO room_swap_requests
                (requester_id, roommate_id, current_room, preferred_floor, preferred_room, complaint, roommate_status, warden_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
        ");
        $saved = $stmt->execute([
            $requesterId,
            $roommateId,
            $currentRoom,
            (int)$preferredFloor,
            $preferredRoom,
            trim($complaint),
            $roommateStatus
        ]);

        if (!$saved) {
            return ['ok' => false, 'msg' => 'Failed to submit room swap request.'];
        }

        $msg = $roommateId
            ? '✓ Swap request submitted! Waiting for your roommate (' . $roomInfo['roommate_name'] . ') to agree before Warden review.'
            : '✓ Swap request submitted directly to the Warden for review.';

        return ['ok' => true, 'msg' => $msg];
    }

    /**
     * Roommate agrees or declines the swap request initiated by their partner.
     */
    public function respondAsRoommate($swapId, $roommateId, $decision) {
        if (!in_array($decision, ['Agreed', 'Declined'], true)) {
            return false;
        }

        if ($decision === 'Declined') {
            $stmt = $this->pdo->prepare("
                UPDATE room_swap_requests
                SET roommate_status = 'Declined', warden_status = 'Rejected', warden_note = 'Declined by roommate'
                WHERE swap_id = ? AND roommate_id = ? AND roommate_status = 'Pending'
            ");
            return $stmt->execute([$swapId, $roommateId]);
        }

        $stmt = $this->pdo->prepare("
            UPDATE room_swap_requests
            SET roommate_status = 'Agreed'
            WHERE swap_id = ? AND roommate_id = ? AND roommate_status = 'Pending'
        ");
        return $stmt->execute([$swapId, $roommateId]);
    }

    /**
     * Fetch all swap requests involving this student (either as requester or as roommate).
     */
    public function getStudentSwapHistory($userId) {
        $stmt = $this->pdo->prepare("
            SELECT sw.*,
                   req.name AS requester_name,
                   rm.name AS roommate_name
            FROM room_swap_requests sw
            INNER JOIN users req ON sw.requester_id = req.user_id
            LEFT JOIN users rm ON sw.roommate_id = rm.user_id
            WHERE sw.requester_id = ? OR sw.roommate_id = ?
            ORDER BY sw.updated_at DESC
        ");
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch all swap requests ready for or already reviewed by the Warden
     * (only requests where roommate agreed OR no roommate was required).
     */
    public function getWardenSwapRequests() {
        $stmt = $this->pdo->query("
            SELECT sw.*,
                   req.name AS requester_name,
                   rm.name AS roommate_name
            FROM room_swap_requests sw
            INNER JOIN users req ON sw.requester_id = req.user_id
            LEFT JOIN users rm ON sw.roommate_id = rm.user_id
            WHERE sw.roommate_status IN ('Agreed', 'Not Required')
            ORDER BY FIELD(sw.warden_status, 'Pending', 'Approved', 'Rejected'), sw.updated_at DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Warden approves swap and moves the student (and roommate, if any) to the target room.
     */
    public function wardenApproveSwap($swapId, $targetRoom, $wardenNote = '') {
        $targetRoom = strtoupper(trim($targetRoom));
        if (!preg_match('/^[1-5][A-E]$/', $targetRoom)) {
            return ['ok' => false, 'msg' => 'Invalid room code. Choose between 1A and 5E.'];
        }

        $stmt = $this->pdo->prepare("SELECT * FROM room_swap_requests WHERE swap_id = ?");
        $stmt->execute([$swapId]);
        $swap = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$swap || $swap['warden_status'] !== 'Pending' || !in_array($swap['roommate_status'], ['Agreed', 'Not Required'], true)) {
            return ['ok' => false, 'msg' => 'This swap request is not ready for approval.'];
        }

        // Check if targetRoom is already occupied by another pair
        $occ = $this->pdo->prepare("
            SELECT COUNT(*) FROM roommate_pair_requests
            WHERE warden_status = 'Approved'
              AND allocated_room = ?
              AND sender_id NOT IN (?, ?)
              AND receiver_id NOT IN (?, ?)
        ");
        $rmId = $swap['roommate_id'] ?: 0;
        $occ->execute([$targetRoom, $swap['requester_id'], $rmId, $swap['requester_id'], $rmId]);
        if ((int)$occ->fetchColumn() > 0) {
            return ['ok' => false, 'msg' => "Room {$targetRoom} is currently occupied. Please choose an available room."];
        }

        $this->pdo->beginTransaction();
        try {
            // Update the student pair's allocated_room so their active room moves to $targetRoom
            $updPair = $this->pdo->prepare("
                UPDATE roommate_pair_requests
                SET allocated_room = ?
                WHERE (sender_id = ? OR receiver_id = ?)
                  AND warden_status = 'Approved'
            ");
            $updPair->execute([$targetRoom, $swap['requester_id'], $swap['requester_id']]);

            // Mark swap request Approved
            $updSwap = $this->pdo->prepare("
                UPDATE room_swap_requests
                SET warden_status = 'Approved',
                    final_allocated_room = ?,
                    warden_note = ?
                WHERE swap_id = ?
            ");
            $updSwap->execute([$targetRoom, trim($wardenNote), $swapId]);

            $this->pdo->commit();
            return ['ok' => true, 'msg' => "✓ Swap approved! Moved student(s) from Room {$swap['current_room']} to Room {$targetRoom}."];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['ok' => false, 'msg' => 'Database error while updating room allocation.'];
        }
    }

    /**
     * Warden rejects the swap request.
     */
    public function wardenRejectSwap($swapId, $wardenNote = '') {
        $stmt = $this->pdo->prepare("
            UPDATE room_swap_requests
            SET warden_status = 'Rejected', warden_note = ?
            WHERE swap_id = ? AND warden_status = 'Pending'
        ");
        return $stmt->execute([trim($wardenNote), $swapId]);
    }
}