<?php
require_once __DIR__ . '/../models/roommate.php';

class roommatecontroller {
    private $model;

    public function __construct() {
        $this->model = new RoommateModel();
    }

    private function requireStudent() {
        if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role'] ?? '') !== 'student') {
            header("Location: index.php?action=login");
            exit();
        }
        return (int)$_SESSION['user_id'];
    }

    private function requireWarden() {
        $role = strtolower($_SESSION['role'] ?? '');
        if (!isset($_SESSION['user_id']) || !in_array($role, ['warden', 'authority'], true)) {
            header("Location: index.php?action=login");
            exit();
        }
        return (int)$_SESSION['user_id'];
    }

    public function index() {
        $userId = $this->requireStudent();
        $myPref = $this->model->getUserPreference($userId);
        $matches = $this->model->findCompatibleRoommates($userId);
        $notifications = $this->model->getUserNotifications($userId);

        require __DIR__ . '/../views/room/roommate_finder.php';
    }

    public function savePreferences() {
        $userId = $this->requireStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sleep  = $_POST['sleep_schedule'] ?? 'Sleep early';
            $floor  = (int)($_POST['preferred_floor'] ?? 1);
            $study  = $_POST['study_environment'] ?? 'Quiet working environment';
            $guests = $_POST['guest_frequency'] ?? 'Almost never';
            $extra  = $_POST['extra_notes'] ?? '';

            $this->model->saveUserPreference($userId, $sleep, $floor, $study, $guests, $extra);
            $_SESSION['roommate_flash'] = '✓ Lifestyle preferences saved! Showing compatible roommates below.';
        }
        header("Location: index.php?action=roommate_finder");
        exit();
    }

    public function sendPairRequest() {
        $userId = $this->requireStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['receiver_id'])) {
            $receiverId = (int)$_POST['receiver_id'];
            if ($this->model->sendPairRequest($userId, $receiverId)) {
                $_SESSION['roommate_flash'] = '✓ Pair request sent! Once accepted, the Warden will review and allocate your room.';
            }
        }
        header("Location: index.php?action=roommate_finder");
        exit();
    }

    public function respondPairRequest() {
        $userId = $this->requireStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['pair_id'])) {
            $pairId = (int)$_POST['pair_id'];
            $decision = $_POST['decision'] ?? 'Rejected';
            $this->model->respondPairRequest($pairId, $userId, $decision);
            $_SESSION['roommate_flash'] = ($decision === 'Accepted')
                ? '✓ Pair request accepted! Sent to the Warden for double-room allocation.'
                : 'Pair request declined.';
        }
        header("Location: index.php?action=roommate_finder");
        exit();
    }

    public function wardenReview() {
        $this->requireWarden();
        $pairs = $this->model->getAllMatchedPairsForWarden();
        $roomInventory = $this->model->getRoomInventory();

        require __DIR__ . '/../views/room/warden_roommate_review.php';
    }

    public function wardenAllocateRoom() {
        $this->requireWarden();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['pair_id'])) {
            $pairId = (int)$_POST['pair_id'];
            $decision = $_POST['decision'] ?? 'Approved';

            if ($decision === 'Approved') {
                $roomCode = $_POST['allocated_room'] ?? '';
                if ($this->model->wardenApprovePair($pairId, $roomCode)) {
                    $_SESSION['warden_roommate_flash'] = "✓ Roommate pair approved and allocated to Room {$roomCode}! Both students have been notified.";
                } else {
                    $_SESSION['warden_roommate_flash'] = "⚠ Room {$roomCode} is already occupied or invalid. Please select another available room.";
                }
            } else {
                $this->model->wardenRejectPair($pairId);
                $_SESSION['warden_roommate_flash'] = "Roommate pair request rejected.";
            }
        }
        header("Location: index.php?action=warden_roommate_review");
        exit();
    }
}