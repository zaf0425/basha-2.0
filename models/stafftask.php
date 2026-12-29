<?php
require_once __DIR__ . '/../services/hostel_feature_support.php';

class StaffTask {
    const CATEGORIES = ['cleaning', 'electrical', 'plumbing', 'furniture', 'other'];
    const STATUSES = ['pending', 'assigned', 'in_progress', 'resolved'];
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    private function manager(array $actor): void {
        if ($actor['role'] !== 'authority') throw new InvalidArgumentException('Only authority can schedule and assign tasks.');
    }

    private function access(array $actor, array $task): void {
        if (in_array($actor['role'], ['authority', 'warden'], true)) return;
        if ($actor['role'] === 'maintenance' && (int)$task['assigned_to'] === (int)$actor['user_id']) return;
        throw new InvalidArgumentException('Task not found or access denied.');
    }

    public function listing(array $actor, string $status = ''): array {
        $where = []; $args = [];
        if ($actor['role'] === 'maintenance') {
            $where[] = 't.assigned_to=?'; $args[] = $actor['user_id'];
        } elseif (!in_array($actor['role'], ['authority', 'warden'], true)) {
            throw new InvalidArgumentException('Access denied.');
        }
        if ($status !== '') {
            if (!in_array($status, self::STATUSES, true)) throw new InvalidArgumentException('Invalid task status.');
            $where[] = 't.status=?'; $args[] = $status;
        }
        return queryRows($this->db, 'SELECT t.*, u.name AS staff_name FROM hostel_staff_tasks t
            LEFT JOIN users u ON u.user_id=t.assigned_to' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
            " ORDER BY CASE WHEN t.status='resolved' THEN 1 ELSE 0 END, t.starts_at, t.id", $args);
    }

    public function get($id, array $actor, bool $lock = false): array {
        $t = queryRows($this->db, 'SELECT t.*, u.name AS staff_name, c.name AS creator_name
            FROM hostel_staff_tasks t LEFT JOIN users u ON u.user_id=t.assigned_to
            LEFT JOIN users c ON c.user_id=t.created_by WHERE t.id=?' . ($lock ? lockSuffix($this->db) : ''), [positiveId($id)])[0] ?? null;
        if (!$t) throw new InvalidArgumentException('Task not found or access denied.');
        $this->access($actor, $t);
        return $t;
    }

    public function history($id, array $actor): array {
        $this->get($id, $actor);
        return queryRows($this->db, 'SELECT e.*,u.name AS actor_name FROM hostel_staff_task_events e
            LEFT JOIN users u ON u.user_id=e.actor_id WHERE e.task_id=? ORDER BY e.id', [$id]);
    }

    private function event($id, array $actor, string $status, string $note): void {
        executeSql($this->db, 'INSERT INTO hostel_staff_task_events(task_id,actor_id,status,note,created_at) VALUES(?,?,?,?,?)',
            [$id, $actor['user_id'], $status, $note, date('Y-m-d H:i:s')]);
    }

    public function staff(): array {
        return queryRows($this->db, "SELECT user_id,name FROM users WHERE role='maintenance' ORDER BY name");
    }

    private function schedule(array $input): array {
        $start = hostelDateTime($input['starts_at'] ?? '');
        $end = hostelDateTime($input['ends_at'] ?? '');
        if ($end <= $start) throw new InvalidArgumentException('End time must be after start time.');
        $staff = ($input['assigned_to'] ?? '') === '' ? null : positiveId($input['assigned_to']);
        if ($staff !== null) userWithRole($this->db, $staff, ['maintenance']);
        return [$start, $end, $staff, $staff === null ? 'pending' : 'assigned'];
    }

    public function create(array $input, array $actor): int {
        $this->manager($actor);
        $title = requiredText($input['title'] ?? '', 'Title', 150);
        $category = $input['category'] ?? '';
        if (!in_array($category, self::CATEGORIES, true)) throw new InvalidArgumentException('Choose a valid task category.');
        $location = requiredText($input['location'] ?? '', 'Location', 120);
        $description = requiredText($input['description'] ?? '', 'Task instructions', 4000);
        [$start, $end, $staff, $status] = $this->schedule($input);
        return atomic($this->db, function () use ($title, $category, $location, $description, $start, $end, $staff, $status, $actor) {
            $now = date('Y-m-d H:i:s');
            executeSql($this->db, 'INSERT INTO hostel_staff_tasks(title,category,location,description,starts_at,ends_at,assigned_to,status,created_by,created_at,updated_at)
                VALUES(?,?,?,?,?,?,?,?,?,?,?)', [$title, $category, $location, $description, $start, $end, $staff, $status, $actor['user_id'], $now, $now]);
            $id = (int)$this->db->lastInsertId();
            $this->event($id, $actor, $status, 'Task scheduled for ' . $start . ' – ' . $end . ($staff === null ? ' (unassigned).' : ' (staff #' . $staff . ').'));
            return $id;
        });
    }

    private function assertVersion(array $task, array $input): void {
        if (positiveId($input['version'] ?? 0) !== (int)$task['version']) {
            throw new InvalidArgumentException('The task has changed. Reload before saving.');
        }
    }

    public function reschedule($id, array $input, array $actor): void {
        $this->manager($actor);
        [$start, $end, $staff, $status] = $this->schedule($input);
        $note = requiredText($input['note'] ?? '', 'Reason for change', 1000);
        atomic($this->db, function () use ($id, $input, $actor, $start, $end, $staff, $status, $note) {
            $t = $this->get($id, $actor, true);
            $this->assertVersion($t, $input);
            if (!in_array($t['status'], ['pending', 'assigned'], true)) throw new InvalidArgumentException('Only pending or assigned tasks can be rescheduled.');
            executeSql($this->db, 'UPDATE hostel_staff_tasks SET starts_at=?,ends_at=?,assigned_to=?,status=?,version=version+1,updated_at=? WHERE id=?',
                [$start, $end, $staff, $status, date('Y-m-d H:i:s'), $id]);
            $this->event($id, $actor, $status, 'Schedule: ' . $start . ' – ' . $end . '; ' . ($staff === null ? 'unassigned' : 'staff #' . $staff) . '. ' . $note);
        });
    }

    public function progress($id, array $input, array $actor, ?array $image = null): void {
        if ($actor['role'] !== 'maintenance') throw new InvalidArgumentException('Only the assigned staff member can update progress.');
        $status = $input['status'] ?? '';
        $note = requiredText($input['note'] ?? '', 'Progress or completion note', 2000);
        if (!in_array($status, ['in_progress', 'resolved'], true)) throw new InvalidArgumentException('Invalid progress status.');
        if ($status === 'resolved' && $image === null) throw new InvalidArgumentException('A completion photo is required.');
        atomic($this->db, function () use ($id, $input, $actor, $status, $note, $image) {
            $t = $this->get($id, $actor, true);
            $this->assertVersion($t, $input);
            if (!(($t['status'] === 'assigned' && $status === 'in_progress') ||
                ($t['status'] === 'in_progress' && in_array($status, ['in_progress', 'resolved'], true)))) {
                throw new InvalidArgumentException('Start assigned work before resolving it.');
            }
            if ($status === 'resolved') {
                hostelStoreImage($this->db, 'INSERT INTO hostel_staff_task_proofs(task_id,submitted_by,note,created_at,mime,image_data) VALUES(?,?,?,?,?,?)',
                    [(int)$id, (int)$actor['user_id'], $note, date('Y-m-d H:i:s')], $image);
            }
            executeSql($this->db, 'UPDATE hostel_staff_tasks SET status=?,version=version+1,updated_at=? WHERE id=?',
                [$status, date('Y-m-d H:i:s'), $id]);
            $this->event($id, $actor, $status, $note);
        });
    }

    public function proof($id, array $actor): array {
        $task = $this->get($id, $actor);
        if ($task['status'] !== 'resolved') throw new InvalidArgumentException('No completion proof found.');
        $proof = queryRows($this->db, 'SELECT mime,image_data FROM hostel_staff_task_proofs WHERE task_id=?', [$id])[0] ?? null;
        if (!$proof) throw new InvalidArgumentException('No completion proof found.');
        return $proof;
    }
}
