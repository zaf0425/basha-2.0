<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/room.php';

class roomcontroller {
    
    // Renders the room allocation, swap & matching view for Students (Features 1, 2, 3)
    public function index() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        
        if (!isset($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit();
        }

        $database = new database();
        $db = $database->getConnection();
        $roomModel = new room($db);

        $userId = $_SESSION['user_id'];
        
        $userQuery = "SELECT sleep_schedule, study_environment AS study_habits FROM roommate_preferences WHERE user_id = :uid";
        $stmt = $db->prepare($userQuery);
        $stmt->bindParam(':uid', $userId);
        $stmt->execute();
        $userPref = $stmt->fetch(PDO::FETCH_ASSOC);

        // No questionnaire yet means no reliable lifestyle match.
        $matches = $userPref
            ? $roomModel->findMatches($userId, $userPref['sleep_schedule'], $userPref['study_habits'])
            : [];
        $myRequests = $roomModel->getStudentRequests($userId);

        require_once 'views/templates/header.php';
        require_once 'views/student/room_request.php';
        require_once 'views/templates/footer.php';
    }

    // Handles room allocation/swap form submissions for Students
    public function handleRequest() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
            $database = new database();
            $db = $database->getConnection();
            $roomModel = new room($db);

            $userId = $_SESSION['user_id'];
            $type = $_POST['request_type'] ?? 'allocation';
            $reason = $_POST['reason'] ?? '';
            $f1 = $_POST['floor1'] ?? 1;
            $f2 = $_POST['floor2'] ?? 2;
            $f3 = $_POST['floor3'] ?? 3;

            $roomModel->createRoomRequest($userId, $type, $reason, $f1, $f2, $f3);
            header('Location: index.php?action=room_request&status=success');
            exit();
        }
    }

    // Displays Occupancy Dashboard for ALL logged-in users
    // (Room assignment: Authority & Warden; Departing students: Authority ONLY)
    public function authorityDashboard() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        
        if (!isset($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit();
        }

        $role = $_SESSION['role'] ?? '';
        $canManage = in_array($role, ['authority', 'warden'], true);
        $canDepart = ($role === 'authority');

        $database = new database();
        $db = $database->getConnection();
        $roomModel = new room($db);

        $occupancySummary = $roomModel->getOccupancySummary();
        $rooms = $roomModel->getAllRoomsWithOccupants();
        $unassignedStudents = $canManage ? $roomModel->getUnassignedStudents() : [];
        $requests = $canManage ? $roomModel->getAllRequests() : [];

        require_once 'views/templates/header.php';
        require_once 'views/admin/dashboard.php';
        require_once 'views/templates/footer.php';
    }

    // Processes Approve / Reject actions from the Authority/Warden Dashboard
    public function updateStatus() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $role = $_SESSION['role'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($role, ['authority', 'warden'], true)) {
            $requestId = $_POST['request_id'] ?? null;
            $status = $_POST['status'] ?? null;

            if ($requestId && in_array($status, ['approved', 'rejected'], true)) {
                $database = new database();
                $db = $database->getConnection();
                $roomModel = new room($db);
                $roomModel->updateRequestStatus($requestId, $status);
            }
            header('Location: index.php?action=authority_dashboard&updated=1');
            exit();
        }

        header('Location: index.php?action=home');
        exit();
    }

    // Handles Student Departure / Check-Out (Authority ONLY)
    public function departStudent() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $role = $_SESSION['role'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $role !== 'authority') {
            header('Location: index.php?action=home');
            exit();
        }

        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            $database = new database();
            $db = $database->getConnection();
            $roomModel = new room($db);
            $roomModel->departStudent($userId);
        }

        header('Location: index.php?action=authority_dashboard&msg=departed');
        exit();
    }

    // Handles Assigning an Unassigned Student to an Available Room (Authority & Warden ONLY)
    public function assignStudent() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $role = $_SESSION['role'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($role, ['authority', 'warden'], true)) {
            header('Location: index.php?action=home');
            exit();
        }

        $userId = (int)($_POST['user_id'] ?? 0);
        $roomNumber = trim($_POST['room_number'] ?? '');

        $database = new database();
        $db = $database->getConnection();
        $roomModel = new room($db);

        $ok = ($userId > 0 && $roomNumber !== '') ? $roomModel->assignStudentToRoom($userId, $roomNumber) : false;
        header('Location: index.php?action=authority_dashboard&msg=' . ($ok ? 'assigned' : 'room_full'));
        exit();
    }
}
?>