<?php
if (!class_exists('Database')) {
    require_once __DIR__ . '/../config/Database.php';
}

class RoommateModel {
    private $pdo;

    public function __construct() {
        $database = new Database();
        $this->pdo = $database->getConnection();
    }

    public function getUserPreference($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM roommate_preferences WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function saveUserPreference($userId, $sleep, $floor, $study, $guests, $extra) {
        $stmt = $this->pdo->prepare("
            INSERT INTO roommate_preferences (user_id, sleep_schedule, preferred_floor, study_environment, guest_frequency, extra_notes)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                sleep_schedule = VALUES(sleep_schedule),
                preferred_floor = VALUES(preferred_floor),
                study_environment = VALUES(study_environment),
                guest_frequency = VALUES(guest_frequency),
                extra_notes = VALUES(extra_notes)
        ");
        return $stmt->execute([$userId, $sleep, (int)$floor, $study, $guests, trim($extra)]);
    }

    public function findCompatibleRoommates($userId) {
        $myPref = $this->getUserPreference($userId);
        if (!$myPref) {
            return [];
        }

        $stmt = $this->pdo->prepare("
            SELECT rp.*, u.name AS full_name, u.name AS username, u.email
            FROM roommate_preferences rp
            INNER JOIN users u ON rp.user_id = u.user_id
            WHERE rp.user_id != ? AND LOWER(u.role) = 'student'
        ");
        $stmt->execute([$userId]);
        $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $matches = [];
        foreach ($candidates as $cand) {
            $score = 0;
            $matchedLabels = [];

            if ($cand['sleep_schedule'] === $myPref['sleep_schedule']) {
                $score++;
                $matchedLabels[] = $cand['sleep_schedule'];
            }
            if ((int)$cand['preferred_floor'] === (int)$myPref['preferred_floor']) {
                $score++;
                $matchedLabels[] = 'Floor ' . $cand['preferred_floor'];
            }
            if ($cand['study_environment'] === $myPref['study_environment']) {
                $score++;
                $matchedLabels[] = $cand['study_environment'];
            }
            if ($cand['guest_frequency'] === $myPref['guest_frequency']) {
                $score++;
                $matchedLabels[] = 'Guests: ' . $cand['guest_frequency'];
            }

            if ($score >= 2) {
                $cand['match_score'] = $score;
                $cand['matched_labels'] = $matchedLabels;
                $cand['pair_relation'] = $this->getPairRelation($userId, $cand['user_id']);
                $matches[] = $cand;
            }
        }

        usort($matches, function ($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

        return $matches;
    }

    public function getPairRelation($userA, $userB) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM roommate_pair_requests
            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY pair_id DESC LIMIT 1
        ");
        $stmt->execute([$userA, $userB, $userB, $userA]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function sendPairRequest($senderId, $receiverId) {
        if ($senderId === $receiverId) return false;

        $existing = $this->getPairRelation($senderId, $receiverId);
        if ($existing && in_array($existing['status'], ['Pending', 'Accepted'])) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO roommate_pair_requests (sender_id, receiver_id, status, warden_status)
            VALUES (?, ?, 'Pending', 'Pending')
        ");
        return $stmt->execute([$senderId, $receiverId]);
    }

    public function respondPairRequest($pairId, $receiverId, $decision) {
        if (!in_array($decision, ['Accepted', 'Rejected'])) return false;

        $stmt = $this->pdo->prepare("
            UPDATE roommate_pair_requests
            SET status = ?
            WHERE pair_id = ? AND receiver_id = ? AND status = 'Pending'
        ");
        return $stmt->execute([$decision, $pairId, $receiverId]);
    }

    public function getUserNotifications($userId) {
        $stmt = $this->pdo->prepare("
            SELECT r.*,
                   s.name AS sender_name, s.name AS sender_username,
                   rec.name AS receiver_name, rec.name AS receiver_username
            FROM roommate_pair_requests r
            INNER JOIN users s ON r.sender_id = s.user_id
            INNER JOIN users rec ON r.receiver_id = rec.user_id
            WHERE r.sender_id = ? OR r.receiver_id = ?
            ORDER BY r.updated_at DESC
        ");
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Build the 5-floor x 5-room inventory (1A-1E through 5A-5E)
     * and mark which rooms are already occupied by Warden-approved pairs.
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
     * Fetch all mutually accepted student pairs with both students' questionnaire answers
     * so the Warden can review compatibility and allocate a room (e.g., 1A).
     */
    public function getAllMatchedPairsForWarden() {
        $stmt = $this->pdo->query("
            SELECT r.*,
                   s.name AS sender_name, s.email AS sender_email,
                   rec.name AS receiver_name, rec.email AS receiver_email,
                   sp.sleep_schedule AS s_sleep, sp.preferred_floor AS s_floor,
                   sp.study_environment AS s_study, sp.guest_frequency AS s_guests, sp.extra_notes AS s_extra,
                   rp.sleep_schedule AS r_sleep, rp.preferred_floor AS r_floor,
                   rp.study_environment AS r_study, rp.guest_frequency AS r_guests, rp.extra_notes AS r_extra
            FROM roommate_pair_requests r
            INNER JOIN users s ON r.sender_id = s.user_id
            INNER JOIN users rec ON r.receiver_id = rec.user_id
            LEFT JOIN roommate_preferences sp ON r.sender_id = sp.user_id
            LEFT JOIN roommate_preferences rp ON r.receiver_id = rp.user_id
            WHERE r.status = 'Accepted'
            ORDER BY FIELD(r.warden_status, 'Pending', 'Approved', 'Rejected'), r.updated_at DESC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $score = 0;
            $matched = [];
            if ($row['s_sleep'] && $row['s_sleep'] === $row['r_sleep']) {
                $score++;
                $matched[] = $row['s_sleep'];
            }
            if ($row['s_floor'] && (int)$row['s_floor'] === (int)$row['r_floor']) {
                $score++;
                $matched[] = 'Floor ' . $row['s_floor'];
            }
            if ($row['s_study'] && $row['s_study'] === $row['r_study']) {
                $score++;
                $matched[] = $row['s_study'];
            }
            if ($row['s_guests'] && $row['s_guests'] === $row['r_guests']) {
                $score++;
                $matched[] = 'Guests: ' . $row['s_guests'];
            }
            $row['match_score'] = $score;
            $row['matched_labels'] = $matched;
        }

        return $rows;
    }

    public function wardenApprovePair($pairId, $roomCode) {
        $roomCode = strtoupper(trim($roomCode));
        if (!preg_match('/^[1-5][A-E]$/', $roomCode)) {
            return false;
        }

        $check = $this->pdo->prepare("
            SELECT COUNT(*) FROM roommate_pair_requests
            WHERE warden_status = 'Approved' AND allocated_room = ? AND pair_id != ?
        ");
        $check->execute([$roomCode, $pairId]);
        if ((int)$check->fetchColumn() > 0) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            UPDATE roommate_pair_requests
            SET warden_status = 'Approved', room_allocated = 1, allocated_room = ?
            WHERE pair_id = ? AND status = 'Accepted'
        ");
        return $stmt->execute([$roomCode, $pairId]);
    }

    public function wardenRejectPair($pairId) {
        $stmt = $this->pdo->prepare("
            UPDATE roommate_pair_requests
            SET warden_status = 'Rejected', room_allocated = 0, allocated_room = NULL
            WHERE pair_id = ?
        ");
        return $stmt->execute([$pairId]);
    }
}