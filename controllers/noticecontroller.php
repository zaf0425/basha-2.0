<?php
require_once __DIR__ . '/../models/notice.php';

class NoticeController {
    public function handle($action): void {
        $db = (new Database())->getConnection();
        $actor = featureUser($db, ['student', 'warden', 'authority', 'maintenance', 'kitchen']);
        $model = new Notice($db);
        if ($action === 'notice_action') {
            requirePost();
            $destination = 'notices';
            try {
                switch ($_POST['operation'] ?? '') {
                    case 'publish':
                        $model->publish($_POST, $actor);
                        flash('success', 'Notice published.');
                        break;
                    case 'archive':
                        $model->archive(positiveId($_POST['id'] ?? 0), $actor);
                        flash('success', 'Notice archived.');
                        break;
                    case 'profile':
                        $destination = 'notice_audiences';
                        $model->saveProfile($_POST, $actor);
                        flash('success', 'Notice audience profile updated.');
                        break;
                    default: throw new InvalidArgumentException('Unknown action.');
                }
            } catch (Throwable $e) { hostelSaveError($e); }
            redirectFeature($destination);
        }
        try {
            if ($action === 'notice_audiences') {
                $profiles = $model->profiles($actor);
                renderFeature('notices/audiences', compact('actor', 'profiles'));
            } else {
                $scope = $model->scope($actor);
                $notices = $model->listing($actor);
                renderFeature('notices/index', compact('actor', 'scope', 'notices'));
            }
        } catch (Throwable $e) { hostelRenderError($e); }
    }
}
