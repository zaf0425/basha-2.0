<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/bill.php';

class CurfewModel {
    private PDO $db;
    private array $userColumnsCache = [];
    private array $tablesCache = [];

    public function __construct() {
        $this->db = (new Database())->getConnection();
    }

    private function hasTable(string $table): bool {
        if (empty($this->tablesCache)) {
            $stmt = $this->db->query("SHOW TABLES");
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $tbl) {
                $this->tablesCache[strtolower((string)$tbl)] = true;
            }
        }
        return isset($this->tablesCache[strtolower($table)]);
    }

    private function hasUserColumn(string $column): bool {
        if (!$this->hasTable('users')) {
            return false;
        }
        if (empty($this->userColumnsCache)) {
            $stmt = $this->db->query("SHOW COLUMNS FROM users");
            foreach ($stmt->fetchAll() as $col) {
                $this->userColumnsCache[$col['Field']] = true;
            }
        }
        return isset($this->userColumnsCache[$column]);
    }

    public function getStudentsByFloor(?string $floor = null): array {
        $hasFloor   = $this->hasUserColumn('floor_number');
        $hasEcName  = $this->hasUserColumn('emergency_contact_name');
        $hasEcEmail = $this->hasUserColumn('emergency_contact_email');
        $hasEmail   = $this->hasUserColumn('email');
        $hasRoom    = $this->hasUserColumn('room_number');

        $select = [
            'user_id',
            'name',
            $hasEmail ? 'email' : 'NULL AS email',
            $hasRoom ? 'room_number' : 'NULL AS room_number',
            $hasFloor ? 'floor_number' : 'NULL AS floor_number',
            $hasEcName ? 'emergency_contact_name' : 'NULL AS emergency_contact_name',
            $hasEcEmail ? 'emergency_contact_email' : 'NULL AS emergency_contact_email',
        ];

        $sql = "SELECT " . implode(', ', $select) . " FROM users WHERE role = 'student'";
        $params = [];

        if ($floor && $hasFloor) {
            $sql .= " AND floor_number = :floor";
            $params['floor'] = $floor;
        }

        $orderBy = [];
        if ($hasFloor) { $orderBy[] = 'floor_number'; }
        if ($hasRoom)  { $orderBy[] = 'room_number'; }
        $orderBy[] = 'name';
        $sql .= " ORDER BY " . implode(', ', $orderBy);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getLogsByDate(string $date, ?string $floor = null): array {
        if (!$this->hasTable('curfew_logs')) {
            return [];
        }

        $hasRoom    = $this->hasUserColumn('room_number');
        $hasEcEmail = $this->hasUserColumn('emergency_contact_email');

        $sql = "SELECT c.*, u.name AS student_name, "
             . ($hasRoom ? "u.room_number" : "NULL AS room_number") . ", "
             . ($hasEcEmail ? "u.emergency_contact_email" : "NULL AS emergency_contact_email") . "
                FROM curfew_logs c
                JOIN users u ON u.user_id = c.student_id
                WHERE c.curfew_date = :curfew_date";
        $params = ['curfew_date' => $date];

        if ($floor) {
            $sql .= " AND c.floor_number = :floor";
            $params['floor'] = $floor;
        }

        $sql .= $hasRoom
            ? " ORDER BY c.status DESC, u.room_number ASC"
            : " ORDER BY c.log_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function recordReturn(
        int $studentId,
        int $wardenId,
        string $date,
        string $deadline,
        string $returnTimeStr,
        ?string $notes = null
    ): array {
        if (!$this->hasTable('curfew_logs')) {
            throw new RuntimeException("curfew_logs table is missing. Run database/curfew_setup.sql first.");
        }

        validDate($date);
        $deadlineDt = new DateTime("{$date} {$deadline}");
        $returnDt   = new DateTime($returnTimeStr);

        $isLate = $returnDt > $deadlineDt;
        $lateMinutes = $isLate
            ? (int) floor(($returnDt->getTimestamp() - $deadlineDt->getTimestamp()) / 60)
            : 0;
        $status = $isLate ? 'late' : 'on_time';

        $penalty = 0.00;
        if ($isLate) {
            $blocks = (int) ceil($lateMinutes / 30);
            $penalty = 100.00 + (max(0, $blocks - 1) * 50.00);
        }

        $hasFloor   = $this->hasUserColumn('floor_number');
        $hasRoom    = $this->hasUserColumn('room_number');
        $hasEcName  = $this->hasUserColumn('emergency_contact_name');
        $hasEcEmail = $this->hasUserColumn('emergency_contact_email');

        $stuSql = "SELECT name, "
                . ($hasFloor ? "floor_number" : "NULL AS floor_number") . ", "
                . ($hasRoom ? "room_number" : "NULL AS room_number") . ", "
                . ($hasEcName ? "emergency_contact_name" : "NULL AS emergency_contact_name") . ", "
                . ($hasEcEmail ? "emergency_contact_email" : "NULL AS emergency_contact_email") . "
                   FROM users WHERE user_id = :id AND role = 'student'";
        $stuStmt = $this->db->prepare($stuSql);
        $stuStmt->execute(['id' => $studentId]);
        $student = $stuStmt->fetch();
        if (!$student) {
            throw new RuntimeException("Student not found.");
        }

        $this->db->beginTransaction();
        try {
            // Serialize new daily entries for the same student to prevent duplicate fines.
            $lock = $this->db->prepare("SELECT user_id FROM users WHERE user_id=? AND role='student' FOR UPDATE");
            $lock->execute([$studentId]);
            if (!$lock->fetchColumn()) throw new RuntimeException('Student not found.');
            $existing = $this->db->prepare('SELECT log_id FROM curfew_logs WHERE student_id=? AND curfew_date=? LIMIT 1 FOR UPDATE');
            $existing->execute([$studentId,$date]);
            if ($existing->fetchColumn()) throw new RuntimeException('A curfew entry already exists for this student on this date.');
            $stmt = $this->db->prepare(
                "INSERT INTO curfew_logs
                 (student_id, warden_id, floor_number, curfew_date, curfew_deadline, return_time, status, late_minutes, penalty_amount, notes)
                 VALUES (:student_id, :warden_id, :floor_number, :curfew_date, :deadline, :return_time, :status, :late_minutes, :penalty, :notes)"
            );
            $stmt->execute([
                'student_id'   => $studentId,
                'warden_id'    => $wardenId,
                'floor_number' => $student['floor_number'],
                'curfew_date'  => $date,
                'deadline'     => $deadline,
                'return_time'  => $returnDt->format('Y-m-d H:i:s'),
                'status'       => $status,
                'late_minutes' => $lateMinutes,
                'penalty'      => $penalty,
                'notes'        => $notes,
            ]);
            $logId = (int) $this->db->lastInsertId();

            $penaltyApplied = false;
            $alertQueued = false;
            if ($isLate && $penalty > 0) {
                // Existing bill totals are computed from integer cents. Never use the
                // weekly overdue-fine table for curfew charges.
                $invoice = $this->matchingInvoice($studentId, substr($date,0,7));
                if ($invoice !== null && $invoice['balance_cents'] > 0) {
                    $charge = $this->db->prepare('UPDATE billing_invoices SET violation_cents=violation_cents+? WHERE id=?');
                    $charge->execute([(int)round($penalty * 100), (int)$invoice['id']]);
                    $penaltyApplied = true;
                    $this->db->prepare("UPDATE curfew_logs SET penalty_applied=1 WHERE log_id=?")->execute([$logId]);
                }
                // The existing mail queue requires an invoice foreign key.
                // If no matching invoice exists, retain the log for manual follow-up.
                if ($invoice !== null && $this->hasTable('app_mail_outbox') &&
                    filter_var($student['emergency_contact_email'] ?? '', FILTER_VALIDATE_EMAIL)) {
                    $guardianName = $student['emergency_contact_name'] ?: 'Guardian';
                    $body = "Dear {$guardianName},\nStudent {$student['name']} returned late on {$date}. "
                          . "Late by {$lateMinutes} minutes. Penalty BDT " . number_format($penalty,2) . '. '
                          . ($penaltyApplied ? 'Posted to the monthly invoice.' : 'Pending authority review.');
                    (new bill($this->db))->enqueue((int)$invoice['id'], 'curfew:' . $logId,
                        $student['emergency_contact_email'], 'Hostel curfew alert', $body);
                    $alertQueued = true;
                    // Historical flag name; it means queued, not delivered.
                    $this->db->prepare("UPDATE curfew_logs SET alert_sent=1 WHERE log_id=?")->execute([$logId]);
                }
            }

            $this->db->commit();
            return [
                'log_id'       => $logId,
                'status'       => $status,
                'late_minutes' => $lateMinutes,
                'penalty'      => $penalty,
                'penalty_applied' => $penaltyApplied,
                'alert_queued' => $alertQueued,
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function matchingInvoice(int $studentId, string $period): ?array {
        if (!$this->hasTable('billing_invoices')) return null;
        $stmt = $this->db->prepare('SELECT id FROM billing_invoices WHERE student_id=? AND period=? FOR UPDATE');
        $stmt->execute([$studentId,$period]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (new bill($this->db))->get((int)$id,true);
    }
}
