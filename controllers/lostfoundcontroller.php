<?php
require_once __DIR__ . '/../models/lostfound.php';

class LostFoundController {
    public function handle($action): void {
        $db = (new Database())->getConnection();
        $actor = featureUser($db, ['student', 'authority', 'warden']);
        $model = new LostFound($db);
        if ($action === 'lost_found_action') {
            requirePost();
            $id = null;
            try {
                switch ($_POST['operation'] ?? '') {
                    case 'lost':
                        $model->reportLost($_POST, $actor);
                        flash('success', 'Lost report submitted. Your description is private.');
                        break;
                    case 'close_lost':
                        $model->closeLost(positiveId($_POST['report_id'] ?? 0), $actor);
                        flash('success', 'Lost report marked recovered.');
                        break;
                    case 'found':
                        $id = $model->reportFound($_POST, $actor, hostelUploadImage($_FILES, 'photo'));
                        flash('success', 'Found item posted.');
                        break;
                    case 'claim':
                        $id = positiveId($_POST['id'] ?? 0);
                        $model->claim($id, $_POST, $actor);
                        flash('success', 'Ownership claim submitted for authority review.');
                        break;
                    case 'review':
                        $id = positiveId($_POST['id'] ?? 0);
                        $model->review($id, positiveId($_POST['claim_id'] ?? 0), $_POST, $actor);
                        flash('success', 'Claim verification recorded.');
                        break;
                    case 'returned':
                        $id = positiveId($_POST['id'] ?? 0);
                        $model->markReturned($id, $actor);
                        flash('success', 'Item marked returned.');
                        break;
                    default: throw new InvalidArgumentException('Unknown action.');
                }
            } catch (Throwable $e) { hostelSaveError($e); }
            redirectFeature('lost_found', $id);
        }
        if ($action === 'lost_found_photo') {
            try { hostelSendImage($model->photo(positiveId($_GET['id'] ?? 0), $actor)); }
            catch (Throwable $e) { http_response_code(404); header('Cache-Control: no-store'); }
            return;
        }
        try {
            if (isset($_GET['id'])) {
                $item = $model->item(positiveId($_GET['id']), $actor);
                $claims = $model->claims($item['id'], $actor);
                renderFeature('lostfound/detail', compact('actor', 'item', 'claims'));
            } else {
                $items = $model->listing($actor);
                $lost = $model->publicLost($actor);
                $privateLost = $model->privateLost($actor);
                $myClaims = $model->myClaims($actor);
                renderFeature('lostfound/index', compact('actor', 'items', 'lost', 'privateLost', 'myClaims'));
            }
        } catch (Throwable $e) { hostelRenderError($e); }
    }
}
