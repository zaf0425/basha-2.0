<?php
require_once __DIR__ . '/../models/LeaveOutpassModel.php';

class leaveoutpasscontroller {
    private $model;

    public function __construct() {
        $this->model = new LeaveOutpassModel();
    }

    public function handle($action = 'leave_outpass') {
        if (empty($_SESSION['user_id'])) {
            header('Location: ?action=login');
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $role = isset($_SESSION['role']) ? $_SESSION['role'] : 'student';
        if (!in_array($role, ['student', 'warden', 'authority'], true)) {
            http_response_code(403);
            exit('Access denied.');
        }
        $message = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                if ($action === 'leave_create') {
                    if ($role !== 'student') throw new RuntimeException('Only students can submit leave requests.');
                    $type   = isset($_POST['request_type']) ? $_POST['request_type'] : 'outpass';
                    $fromDt = isset($_POST['from_datetime']) ? str_replace('T', ' ', $_POST['from_datetime']) : '';
                    $toDt   = isset($_POST['to_datetime']) ? str_replace('T', ' ', $_POST['to_datetime']) : '';
                    $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

                    if ($fromDt === '' || $toDt === '' || $reason === '') {
                        throw new RuntimeException('From date, To date, and valid reason are required.');
                    }

                    $docPath = $this->handleDocumentUpload();
                    $this->model->createRequest($userId, $type, $fromDt, $toDt, $reason, $docPath);
                    $message = 'Request submitted successfully and forwarded to Floor Warden.';
                } elseif ($action === 'leave_warden_review') {
                    if (!in_array($role, ['warden', 'admin'], true)) {
                        throw new RuntimeException('Only Floor Warden can perform Level-1 review.');
                    }
                    $reqId    = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
                    $decision = isset($_POST['decision']) ? $_POST['decision'] : 'rejected';
                    $remark   = isset($_POST['remark']) ? trim($_POST['remark']) : '';

                    $ok = $this->model->wardenReview($reqId, $userId, $decision, $remark);
                    $message = $ok
                        ? ($decision === 'approved' ? 'Level-1 approved and forwarded to Authority.' : 'Request rejected by Warden.')
                        : 'Request could not be updated (maybe already reviewed).';
                } elseif ($action === 'leave_authority_review') {
                    if (!in_array($role, ['authority', 'admin'], true)) {
                        throw new RuntimeException('Only Authority can perform final verification.');
                    }
                    $reqId    = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
                    $decision = isset($_POST['decision']) ? $_POST['decision'] : 'rejected';
                    $remark   = isset($_POST['remark']) ? trim($_POST['remark']) : '';

                    $ok = $this->model->authorityReview($reqId, $userId, $decision, $remark);
                    $message = $ok
                        ? ($decision === 'approved' ? 'Final approval granted!' : 'Request rejected by Authority.')
                        : 'Request could not be updated (maybe already reviewed).';
                }
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $requests = $this->model->getRequestsForUser($userId, $role);
        require __DIR__ . '/../views/leave_outpass/index.php';
    }

    private function handleDocumentUpload() {
        if (!isset($_FILES['document']) || $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Document upload failed.');
        }

        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        $originalName = $_FILES['document']['name'];
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            throw new RuntimeException('Only PDF, JPG, JPEG, or PNG documents are allowed.');
        }
        if ($_FILES['document']['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('Document size must be under 5MB.');
        }

        $uploadDir = __DIR__ . '/../uploads/leave_docs';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newName = 'doc_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $target = $uploadDir . '/' . $newName;
        if (!move_uploaded_file($_FILES['document']['tmp_name'], $target)) {
            throw new RuntimeException('Could not save uploaded document.');
        }

        return 'uploads/leave_docs/' . $newName;
    }
}