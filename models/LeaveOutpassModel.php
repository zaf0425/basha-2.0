<?php
require_once __DIR__ . '/../config/Database.php';

class LeaveOutpassModel {
    private $db;
    private $tablesCache = [];
    private $userColumnsCache = [];

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    private function hasTable($table) {
        if (empty($this->tablesCache)) {
            $stmt = $this->db->query("SHOW TABLES");
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $tbl) {
                $this->tablesCache[strtolower((string)$tbl)] = true;
            }
        }
        return isset($this->tablesCache[strtolower((string)$table)]);
    }

    private function hasUserColumn($column) {
        if (!$this->hasTable('users')) {
            return false;
        }
        if (empty($this->userColumnsCache)) {
            $stmt = $this->db->query("SHOW COLUMNS FROM users");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
                $this->userColumnsCache[$col['Field']] = true;
            }
        }
        return isset($this->userColumnsCache[$column]);
    }

    public function createRequest($studentId, $type, $fromDt, $toDt, $reason, $documentPath = null) {
        if (!$this->hasTable('leave_outpass_requests')) {
            throw new RuntimeException("leave_outpass_requests table is missing. Run database/leave_outpass_setup.sql first.");
        }

        $stmt = $this->db->prepare(
            "INSERT INTO leave_outpass_requests
             (student_id, request_type, from_datetime, to_datetime, reason, document_path, overall_status)
             VALUES (:student_id, :request_type, :from_datetime, :to_datetime, :reason, :document_path, 'pending_warden')"
        );
        $stmt->execute([
            'student_id'    => (int)$studentId,
            'request_type'  => $type === 'leave' ? 'leave' : 'outpass',
            'from_datetime' => $fromDt,
            'to_datetime'   => $toDt,
            'reason'        => $reason,
            'document_path' => $documentPath,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function getRequestsForUser($userId, $role) {
        if (!$this->hasTable('leave_outpass_requests')) {
            return [];
        }

        $hasRoom = $this->hasUserColumn('room_number');
        $roomSql = $hasRoom ? 'u.room_number' : 'NULL AS room_number';

        $sql = "SELECT r.*, u.name AS student_name, {$roomSql}
                FROM leave_outpass_requests r
                JOIN users u ON u.user_id = r.student_id";
        $params = [];

        if ($role === 'student') {
            $sql .= " WHERE r.student_id = :student_id";
            $params['student_id'] = (int)$userId;
        }

        $sql .= " ORDER BY r.request_id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function wardenReview($requestId, $wardenId, $decision, $remark = '') {
        if (!$this->hasTable('leave_outpass_requests')) {
            throw new RuntimeException("leave_outpass_requests table is missing.");
        }

        $isApproved = ($decision === 'approved');
        $overall = $isApproved ? 'pending_authority' : 'rejected';

        $stmt = $this->db->prepare(
            "UPDATE leave_outpass_requests
             SET warden_status = :decision,
                 warden_id = :warden_id,
                 warden_remark = :remark,
                 warden_action_at = NOW(),
                 overall_status = :overall
             WHERE request_id = :id AND overall_status = 'pending_warden'"
        );
        $stmt->execute([
            'decision'  => $isApproved ? 'approved' : 'rejected',
            'warden_id' => (int)$wardenId,
            'remark'    => $remark,
            'overall'   => $overall,
            'id'        => (int)$requestId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function authorityReview($requestId, $authorityId, $decision, $remark = '') {
        if (!$this->hasTable('leave_outpass_requests')) {
            throw new RuntimeException("leave_outpass_requests table is missing.");
        }

        $isApproved = ($decision === 'approved');
        $overall = $isApproved ? 'approved' : 'rejected';

        $stmt = $this->db->prepare(
            "UPDATE leave_outpass_requests
             SET authority_status = :decision,
                 authority_id = :authority_id,
                 authority_remark = :remark,
                 authority_action_at = NOW(),
                 overall_status = :overall
             WHERE request_id = :id AND overall_status = 'pending_authority'"
        );
        $stmt->execute([
            'decision'     => $isApproved ? 'approved' : 'rejected',
            'authority_id' => (int)$authorityId,
            'remark'       => $remark,
            'overall'      => $overall,
            'id'           => (int)$requestId,
        ]);
        return $stmt->rowCount() > 0;
    }
}