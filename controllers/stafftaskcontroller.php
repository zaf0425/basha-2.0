<?php
require_once __DIR__ . '/../models/stafftask.php';

class StaffTaskController {
    public function handle($action): void {
        $db = (new Database())->getConnection();
        $actor = featureUser($db, ['authority', 'warden', 'maintenance']);
        $model = new StaffTask($db);
        if ($action === 'staff_tasks_action') {
            requirePost();
            $id = null;
            try {
                $op = $_POST['operation'] ?? '';
                if ($op === 'create') {
                    $id = $model->create($_POST, $actor);
                    flash('success', 'Staff task scheduled.');
                } elseif ($op === 'reschedule') {
                    $id = positiveId($_POST['id'] ?? 0);
                    $model->reschedule($id, $_POST, $actor);
                    flash('success', 'Schedule and assignment updated.');
                } elseif ($op === 'progress') {
                    $id = positiveId($_POST['id'] ?? 0);
                    $image = ($_POST['status'] ?? '') === 'resolved' ? hostelUploadImage($_FILES, 'proof') : null;
                    $model->progress($id, $_POST, $actor, $image);
                    flash('success', 'Task progress saved.');
                } else throw new InvalidArgumentException('Unknown action.');
            } catch (Throwable $e) { hostelSaveError($e); }
            redirectFeature('staff_tasks', $id);
        }
        if ($action === 'staff_task_proof') {
            try { hostelSendImage($model->proof(positiveId($_GET['id'] ?? 0), $actor)); }
            catch (Throwable $e) { http_response_code(404); header('Cache-Control: no-store'); }
            return;
        }
        try {
            if (isset($_GET['id'])) {
                $task = $model->get(positiveId($_GET['id']), $actor);
                $history = $model->history($task['id'], $actor);
                $staff = $actor['role'] === 'authority' ? $model->staff() : [];
                renderFeature('tasks/detail', compact('actor', 'task', 'history', 'staff'));
            } else {
                $filter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
                $tasks = $model->listing($actor, $filter);
                $staff = $actor['role'] === 'authority' ? $model->staff() : [];
                renderFeature('admin/task_scheduling', compact('actor', 'tasks', 'staff', 'filter'));
            }
        } catch (Throwable $e) { hostelRenderError($e); }
    }
}
