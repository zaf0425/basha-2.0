<?php
require_once __DIR__ . '/../services/hostel_feature_support.php';

class Notice {
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    public static function roomFloor($room): ?int {
        // Existing room allocation uses a floor-number prefix (1A–5E, also 101 etc.).
        return preg_match('/^([1-5])/', trim((string)$room), $m) ? (int)$m[1] : null;
    }

    private function block($value): ?string {
        if (!is_string($value)) throw new InvalidArgumentException('Invalid block.');
        $value = strtoupper(trim($value));
        if ($value === '') return null;
        if (!preg_match('/^[A-Z0-9][A-Z0-9 _-]{0,29}$/D', $value)) {
            throw new InvalidArgumentException('Block must contain only letters, numbers, spaces, hyphens or underscores (maximum 30 characters).');
        }
        return $value;
    }

    private function number($value, int $max, string $name): ?int {
        if ($value === '' || $value === null) return null;
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
        if ($number === false) throw new InvalidArgumentException('Choose a valid ' . $name . '.');
        return $number;
    }

    public function scope(array $actor): array {
        $profile = queryRows($this->db, 'SELECT block_code,study_year,warden_floor FROM hostel_notice_audience WHERE user_id=?',
            [$actor['user_id']])[0] ?? [];
        $floor = null;
        if ($actor['role'] === 'student') {
            $room = queryRows($this->db, 'SELECT room_number FROM users WHERE user_id=?', [$actor['user_id']])[0]['room_number'] ?? null;
            $floor = self::roomFloor($room);
        } elseif ($actor['role'] === 'warden' && isset($profile['warden_floor'])) {
            $floor = (int)$profile['warden_floor'];
        }
        return [
            'block' => $profile['block_code'] ?? null,
            'floor' => $floor,
            'year' => isset($profile['study_year']) ? (int)$profile['study_year'] : null
        ];
    }

    public function profiles(array $actor): array {
        if ($actor['role'] !== 'authority') throw new InvalidArgumentException('Only authority can manage notice audiences.');
        return queryRows($this->db, "SELECT u.user_id,u.name,u.role,u.room_number,p.block_code,p.study_year,p.warden_floor
            FROM users u LEFT JOIN hostel_notice_audience p ON p.user_id=u.user_id
            WHERE u.role IN ('student','warden') ORDER BY u.role,u.name,u.user_id");
    }

    public function saveProfile(array $input, array $actor): void {
        if ($actor['role'] !== 'authority') throw new InvalidArgumentException('Only authority can manage notice audiences.');
        $id = positiveId($input['user_id'] ?? 0);
        $block = $this->block($input['block_code'] ?? '');
        atomic($this->db, function () use ($id, $block, $input) {
            // Serialize profile writes for this account without modifying the user record.
            $user = queryRows($this->db, 'SELECT user_id,role FROM users WHERE user_id=?' . lockSuffix($this->db), [$id])[0] ?? null;
            if (!$user || !in_array($user['role'], ['student', 'warden'], true)) throw new InvalidArgumentException('Select a student or warden.');
            $year = $user['role'] === 'student' ? $this->number($input['study_year'] ?? '', 6, 'study year') : null;
            $floor = $user['role'] === 'warden' ? $this->number($input['warden_floor'] ?? '', 5, 'floor') : null;
            if (queryRows($this->db, 'SELECT user_id FROM hostel_notice_audience WHERE user_id=?', [$id])) {
                executeSql($this->db, 'UPDATE hostel_notice_audience SET block_code=?,study_year=?,warden_floor=? WHERE user_id=?', [$block, $year, $floor, $id]);
            } else {
                executeSql($this->db, 'INSERT INTO hostel_notice_audience(user_id,block_code,study_year,warden_floor) VALUES(?,?,?,?)', [$id, $block, $year, $floor]);
            }
        });
    }

    public function publish(array $input, array $actor): int {
        if (!in_array($actor['role'], ['authority', 'warden'], true)) throw new InvalidArgumentException('Only authority or wardens can publish notices.');
        $title = requiredText($input['title'] ?? '', 'Title', 150);
        $body = requiredText($input['body'] ?? '', 'Announcement', 5000);
        if ($actor['role'] === 'warden') {
            // Ignore all audience fields from the request for wardens.
            $scope = $this->scope($actor);
            if ($scope['floor'] === null) throw new InvalidArgumentException('Ask authority to configure your assigned floor first.');
            $block = $scope['block']; $floor = $scope['floor']; $year = null;
        } else {
            $block = $this->block($input['target_block'] ?? '');
            $floor = $this->number($input['target_floor'] ?? '', 5, 'floor');
            $year = $this->number($input['target_year'] ?? '', 6, 'study year');
        }
        executeSql($this->db, 'INSERT INTO hostel_notices(author_id,title,body,target_block,target_floor,target_year,created_at)
            VALUES(?,?,?,?,?,?,?)', [$actor['user_id'], $title, $body, $block, $floor, $year, date('Y-m-d H:i:s')]);
        return (int)$this->db->lastInsertId();
    }

    public function listing(array $actor): array {
        // SQL filters audiences before returning a notice or its body.
        $where = 'n.archived_at IS NULL'; $args = [];
        if ($actor['role'] === 'student') {
            $scope = $this->scope($actor);
            $where .= ' AND (n.target_block IS NULL OR n.target_block=?) AND (n.target_floor IS NULL OR n.target_floor=?) AND (n.target_year IS NULL OR n.target_year=?)';
            $args = [$scope['block'], $scope['floor'], $scope['year']];
        } elseif ($actor['role'] === 'warden') {
            $scope = $this->scope($actor);
            $where .= ' AND (n.author_id=? OR ((n.target_block IS NULL OR n.target_block=?) AND (n.target_floor IS NULL OR n.target_floor=?) AND n.target_year IS NULL))';
            $args = [$actor['user_id'], $scope['block'], $scope['floor']];
        } elseif (in_array($actor['role'], ['kitchen', 'maintenance'], true)) {
            $where .= ' AND n.target_block IS NULL AND n.target_floor IS NULL AND n.target_year IS NULL';
        } elseif ($actor['role'] !== 'authority') {
            throw new InvalidArgumentException('Access denied.');
        }
        return queryRows($this->db, 'SELECT n.*,u.name AS author_name FROM hostel_notices n LEFT JOIN users u ON u.user_id=n.author_id
            WHERE ' . $where . ' ORDER BY n.created_at DESC,n.id DESC', $args);
    }

    public function archive($id, array $actor): void {
        if (!in_array($actor['role'], ['authority', 'warden'], true)) throw new InvalidArgumentException('Access denied.');
        $sql = 'UPDATE hostel_notices SET archived_at=? WHERE id=? AND archived_at IS NULL';
        $args = [date('Y-m-d H:i:s'), positiveId($id)];
        if ($actor['role'] === 'warden') { $sql .= ' AND author_id=?'; $args[] = $actor['user_id']; }
        if (executeSql($this->db, $sql, $args)->rowCount() !== 1) throw new InvalidArgumentException('Notice not found or access denied.');
    }

    public static function audienceLabel(array $notice): string {
        $parts = [];
        if ($notice['target_block'] !== null) $parts[] = 'Block ' . $notice['target_block'];
        if ($notice['target_floor'] !== null) $parts[] = 'Floor ' . $notice['target_floor'];
        if ($notice['target_year'] !== null) $parts[] = 'Year ' . $notice['target_year'];
        return $parts ? implode(' · ', $parts) : 'Everyone';
    }
}
