<?php
require_once __DIR__ . '/../models/CurfewModel.php';

class curfewcontroller {
    private CurfewModel $model;

    public function __construct() {
        $this->model = new CurfewModel();
    }

    public function handle(string $action = 'curfew'): void {
        if (empty($_SESSION['user_id'])) {
            header('Location: ?action=login');
            exit;
        }

        $role = $_SESSION['role'] ?? 'student';
        if (!in_array($role, ['warden', 'authority'], true)) {
            http_response_code(403);
            exit('Access denied.');
        }
        $wardenId = (int) $_SESSION['user_id'];
        $date = $_GET['date'] ?? date('Y-m-d');
        $floor = $_GET['floor'] ?? ($_SESSION['floor_number'] ?? null);
        $message = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'curfew_record') {
            if (!in_array($role, ['warden', 'admin', 'authority'], true)) {
                http_response_code(403);
                $error = 'শুধুমাত্র Floor Warden এন্ট্রি লগ করতে পারবেন।';
            } else {
                try {
                    $studentId = (int) ($_POST['student_id'] ?? 0);
                    $deadline  = $_POST['curfew_deadline'] ?? '22:30:00';
                    $returnAt  = $_POST['return_time'] ?? date('Y-m-d H:i:s');
                    $notes     = trim($_POST['notes'] ?? '');

                    $res = $this->model->recordReturn($studentId, $wardenId, $date, $deadline, $returnAt, $notes ?: null);
                    if ($res['status'] === 'late') {
                        $message = "Late flagged ({$res['late_minutes']} min). Penalty BDT {$res['penalty']}. " . ($res['penalty_applied'] ? 'Added to invoice.' : 'Pending authority review (no open invoice).') . ' ' . ($res['alert_queued'] ? 'Emergency alert queued.' : 'Emergency alert not queued.');
                    } else {
                        $message = "Student marked as On Time.";
                    }
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            }
        }

        $students = $this->model->getStudentsByFloor($floor ?: null);
        $logs     = $this->model->getLogsByDate($date, $floor ?: null);

        require __DIR__ . '/../views/curfew/index.php';
    }
}