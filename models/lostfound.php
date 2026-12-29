<?php
require_once __DIR__ . '/../services/hostel_feature_support.php';

class LostFound {
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    private function access(array $actor): void {
        if (!in_array($actor['role'], ['student', 'authority', 'warden'], true)) throw new InvalidArgumentException('Access denied.');
    }
    private function student(array $actor): void {
        if ($actor['role'] !== 'student') throw new InvalidArgumentException('Only students can report or claim items.');
    }
    private function authority(array $actor): void {
        if ($actor['role'] !== 'authority') throw new InvalidArgumentException('Only authority can verify ownership and record returns.');
    }
    private function pastDate($date): string {
        $date = validDate($date);
        if ($date > date('Y-m-d')) throw new InvalidArgumentException('Choose today or an earlier date.');
        return $date;
    }

    public function reportLost(array $input, array $actor): int {
        $this->student($actor);
        $title = requiredText($input['title'] ?? '', 'Generic item title', 150);
        $description = requiredText($input['description'] ?? '', 'Private description', 4000);
        $lostOn = $this->pastDate($input['lost_on'] ?? '');
        executeSql($this->db, 'INSERT INTO hostel_lost_reports(reporter_id,title,private_description,lost_on,created_at) VALUES(?,?,?,?,?)',
            [$actor['user_id'], $title, $description, $lostOn, date('Y-m-d H:i:s')]);
        return (int)$this->db->lastInsertId();
    }

    // Public board intentionally never selects the description or reporter identity.
    public function publicLost(array $actor): array {
        $this->access($actor);
        return queryRows($this->db, "SELECT id,title,lost_on,status FROM hostel_lost_reports WHERE status='open' ORDER BY id DESC");
    }

    public function privateLost(array $actor): array {
        $this->access($actor);
        if ($actor['role'] === 'student') {
            return queryRows($this->db, 'SELECT id,title,lost_on,status,private_description FROM hostel_lost_reports WHERE reporter_id=? ORDER BY id DESC', [$actor['user_id']]);
        }
        if ($actor['role'] === 'authority') {
            return queryRows($this->db, 'SELECT r.*,u.name AS reporter_name FROM hostel_lost_reports r
                LEFT JOIN users u ON u.user_id=r.reporter_id ORDER BY r.id DESC');
        }
        return [];
    }

    public function closeLost($id, array $actor): void {
        if (!in_array($actor['role'], ['authority', 'student'], true)) throw new InvalidArgumentException('Access denied.');
        $sql = "UPDATE hostel_lost_reports SET status='recovered',closed_at=? WHERE id=? AND status='open'";
        $args = [date('Y-m-d H:i:s'), positiveId($id)];
        if ($actor['role'] === 'student') { $sql .= ' AND reporter_id=?'; $args[] = $actor['user_id']; }
        if (executeSql($this->db, $sql, $args)->rowCount() !== 1) throw new InvalidArgumentException('Report not found, already closed or access denied.');
    }

    public function reportFound(array $input, array $actor, array $image): int {
        $this->student($actor);
        $title = requiredText($input['title'] ?? '', 'Item title', 150);
        $location = requiredText($input['recovery_location'] ?? '', 'Recovery location', 120);
        $foundOn = $this->pastDate($input['found_on'] ?? '');
        $details = requiredText($input['private_details'] ?? '', 'Private identifying details', 4000);
        $q1 = requiredText($input['question_one'] ?? '', 'First ownership question', 250);
        $q2 = requiredText($input['question_two'] ?? '', 'Second ownership question', 250);
        if (strcasecmp($q1, $q2) === 0) throw new InvalidArgumentException('Enter two different ownership questions.');
        return atomic($this->db, function () use ($title, $location, $foundOn, $details, $q1, $q2, $actor, $image) {
            executeSql($this->db, 'INSERT INTO hostel_found_items(finder_id,title,recovery_location,found_on,private_details,question_one,question_two,created_at)
                VALUES(?,?,?,?,?,?,?,?)', [$actor['user_id'], $title, $location, $foundOn, $details, $q1, $q2, date('Y-m-d H:i:s')]);
            $id = (int)$this->db->lastInsertId();
            hostelStoreImage($this->db, 'INSERT INTO hostel_found_photos(item_id,mime,image_data) VALUES(?,?,?)', [$id], $image);
            return $id;
        });
    }

    public function listing(array $actor): array {
        $this->access($actor);
        // Keep the board useful for tracking ownership but never expose private details or answers.
        if ($actor['role'] === 'authority') {
            return queryRows($this->db, "SELECT f.id,f.title,f.recovery_location,f.found_on,f.status,
                (SELECT COUNT(*) FROM hostel_item_claims c WHERE c.item_id=f.id AND c.status='pending') AS pending_claims
                FROM hostel_found_items f ORDER BY pending_claims DESC,f.id DESC");
        }
        return queryRows($this->db, 'SELECT id,title,recovery_location,found_on,status FROM hostel_found_items ORDER BY id DESC');
    }

    public function item($id, array $actor, bool $lock = false): array {
        $this->access($actor);
        $record = queryRows($this->db, 'SELECT id,finder_id,title,recovery_location,found_on,question_one,question_two,status,created_at,returned_at
            FROM hostel_found_items WHERE id=?' . ($lock ? lockSuffix($this->db) : ''), [positiveId($id)])[0] ?? null;
        if (!$record) throw new InvalidArgumentException('Item not found.');
        // Finder ID is used only internally; it is never printed to unrelated viewers.
        if ($actor['role'] === 'authority' || (int)$record['finder_id'] === (int)$actor['user_id']) {
            $private = queryRows($this->db, 'SELECT f.private_details,u.name AS finder_name FROM hostel_found_items f
                LEFT JOIN users u ON u.user_id=f.finder_id WHERE f.id=?', [$id])[0];
            $record = array_merge($record, $private);
        }
        return $record;
    }

    public function photo($id, array $actor): array {
        $this->item($id, $actor);
        $photo = queryRows($this->db, 'SELECT mime,image_data FROM hostel_found_photos WHERE item_id=?', [$id])[0] ?? null;
        if (!$photo) throw new InvalidArgumentException('Photo not found.');
        return $photo;
    }

    public function claims($id, array $actor): array {
        $this->item($id, $actor);
        if ($actor['role'] === 'authority') {
            return queryRows($this->db, 'SELECT c.*,u.name AS claimant_name FROM hostel_item_claims c
                LEFT JOIN users u ON u.user_id=c.claimant_id WHERE item_id=? ORDER BY c.id', [$id]);
        }
        if ($actor['role'] === 'student') {
            return queryRows($this->db, 'SELECT id,status,answer_one,answer_two,review_note,created_at,reviewed_at
                FROM hostel_item_claims WHERE item_id=? AND claimant_id=?', [$id, $actor['user_id']]);
        }
        return [];
    }

    public function myClaims(array $actor): array {
        if ($actor['role'] !== 'student') return [];
        return queryRows($this->db, 'SELECT c.item_id,c.status,c.created_at,f.title,f.status AS item_status
            FROM hostel_item_claims c JOIN hostel_found_items f ON f.id=c.item_id
            WHERE c.claimant_id=? ORDER BY c.id DESC', [$actor['user_id']]);
    }

    public function claim($id, array $input, array $actor): int {
        $this->student($actor);
        $a1 = requiredText($input['answer_one'] ?? '', 'First answer', 2000);
        $a2 = requiredText($input['answer_two'] ?? '', 'Second answer', 2000);
        return atomic($this->db, function () use ($id, $actor, $a1, $a2) {
            $item = $this->item($id, $actor, true);
            if ($item['status'] !== 'open') throw new InvalidArgumentException('This item is no longer accepting claims.');
            if ((int)$item['finder_id'] === (int)$actor['user_id']) throw new InvalidArgumentException('You cannot claim an item you posted.');
            if (queryRows($this->db, 'SELECT id FROM hostel_item_claims WHERE item_id=? AND claimant_id=?', [$id, $actor['user_id']])) {
                throw new InvalidArgumentException('You have already submitted a claim for this item.');
            }
            executeSql($this->db, 'INSERT INTO hostel_item_claims(item_id,claimant_id,answer_one,answer_two,created_at) VALUES(?,?,?,?,?)',
                [$id, $actor['user_id'], $a1, $a2, date('Y-m-d H:i:s')]);
            return (int)$this->db->lastInsertId();
        });
    }

    public function review($id, $claimId, array $input, array $actor): void {
        $this->authority($actor);
        $claimId = positiveId($claimId);
        $decision = $input['decision'] ?? '';
        if (!in_array($decision, ['approved', 'rejected'], true)) throw new InvalidArgumentException('Choose approve or reject.');
        $note = requiredText($input['review_note'] ?? '', 'Verification note', 2000);
        atomic($this->db, function () use ($id, $claimId, $decision, $note, $actor) {
            // Lock the parent first for all claim submission/verification/return operations.
            $item = $this->item($id, $actor, true);
            if ($item['status'] !== 'open') throw new InvalidArgumentException('An owner has already been approved or the item returned.');
            $claim = queryRows($this->db, 'SELECT id,status FROM hostel_item_claims WHERE id=? AND item_id=?' . lockSuffix($this->db), [$claimId, $id])[0] ?? null;
            if (!$claim || $claim['status'] !== 'pending') throw new InvalidArgumentException('Claim not found or already reviewed.');
            $now = date('Y-m-d H:i:s');
            executeSql($this->db, 'UPDATE hostel_item_claims SET status=?,review_note=?,reviewed_at=?,reviewed_by=? WHERE id=?',
                [$decision, $note, $now, $actor['user_id'], $claimId]);
            if ($decision === 'approved') {
                executeSql($this->db, "UPDATE hostel_found_items SET status='claimed' WHERE id=?", [$id]);
                executeSql($this->db, "UPDATE hostel_item_claims SET status='rejected',review_note=?,reviewed_at=?,reviewed_by=? WHERE item_id=? AND status='pending'",
                    ['Another claim was verified for this item.', $now, $actor['user_id'], $id]);
            }
        });
    }

    public function markReturned($id, array $actor): void {
        $this->authority($actor);
        atomic($this->db, function () use ($id, $actor) {
            $item = $this->item($id, $actor, true);
            if ($item['status'] !== 'claimed' || !queryRows($this->db, "SELECT id FROM hostel_item_claims WHERE item_id=? AND status='approved'", [$id])) {
                throw new InvalidArgumentException('Verify an ownership claim before recording a return.');
            }
            executeSql($this->db, "UPDATE hostel_found_items SET status='returned',returned_at=? WHERE id=?", [date('Y-m-d H:i:s'), $id]);
        });
    }
}
