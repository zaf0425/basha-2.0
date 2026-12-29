<?php
require_once __DIR__ . '/../models/roomswap.php';

class roomswapcontroller {
    private $model;

    public function __construct() {
        $this->model = new RoomSwapModel();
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
        $roomInfo = $this->model->getStudentCurrentRoomInfo($userId);
        $roomInventory = $this->model->getRoomInventory();
        $swapHistory = $this->model->getStudentSwapHistory($userId);

        require __DIR__ . '/../views/room/room_swap.php';
    }

    public function submitSwap() {
        $userId = $this->requireStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $floor     = (int)($_POST['preferred_floor'] ?? 1);
            $room      = $_POST['preferred_room'] ?? '';
            $complaint = $_POST['complaint'] ?? '';

            if (trim($complaint) === '') {
                $_SESSION['room_swap_flash'] = ['ok' => false, 'msg' => 'Please describe why you want to swap your current room.'];
            } else {
                $_SESSION['room_swap_flash'] = $this->model->createSwapRequest($userId, $floor, $room, $complaint);
            }
        }
        header("Location: index.php?action=room_swap");
        exit();
    }

    public function respondSwap() {
        $userId = $this->requireStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['swap_id'])) {
            $swapId   = (int)$_POST['swap_id'];
            $decision = $_POST['decision'] ?? 'Declined';

            if ($this->model->respondAsRoommate($swapId, $userId, $decision)) {
                $_SESSION['room_swap_flash'] = ($decision === 'Agreed')
                    ? ['ok' => true, 'msg' => '✓ You agreed to the room swap! The request has now been sent to the Warden for review.']
                    : ['ok' => false, 'msg' => 'You declined the room swap request.'];
            }
        }
        header("Location: index.php?action=room_swap");
        exit();
    }

    public function wardenReview() {
        $this->requireWarden();
        $swaps = $this->model->getWardenSwapRequests();
        $roomInventory = $this->model->getRoomInventory();

        require __DIR__ . '/../views/room/warden_room_swap.php';
    }

    public function wardenDecide() {
        $this->requireWarden();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['swap_id'])) {
            $swapId   = (int)$_POST['swap_id'];
            $decision = $_POST['decision'] ?? 'Rejected';
            $note     = $_POST['warden_note'] ?? '';

            if ($decision === 'Approved') {
                $targetRoom = $_POST['target_room'] ?? '';
                $_SESSION['warden_swap_flash'] = $this->model->wardenApproveSwap($swapId, $targetRoom, $note);
            } else {
                $this->model->wardenRejectSwap($swapId, $note);
                $_SESSION['warden_swap_flash'] = ['ok' => false, 'msg' => 'Room swap request rejected.'];
            }
        }
        header("Location: index.php?action=warden_room_swap");
        exit();
    }
}