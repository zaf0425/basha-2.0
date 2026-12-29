<?php
require_once __DIR__ . '/../config/Database.php';
require_once 'models/mess.php';

class messcontroller {

    // Helper: checks 10:00 PM cutoff in Dhaka timezone
    private function getCutoffStatus() {
        date_default_timezone_set('Asia/Dhaka');
        $currentHour = (int) date('H'); // 0 to 23 (22 = 10:00 PM)
        $isLocked = ($currentHour >= 22);
        $tomorrowDate = date('Y-m-d', strtotime('+1 day'));
        $tomorrowFormatted = date('l, M j, Y', strtotime('+1 day'));

        return [
            'is_locked' => $isLocked,
            'tomorrow_date' => $tomorrowDate,
            'tomorrow_formatted' => $tomorrowFormatted,
            'current_time' => date('h:i A')
        ];
    }

    // Student View 1: Daily Meal Opt-In/Out
    public function studentMealPage() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
            header('Location: index.php?action=login');
            exit();
        }

        $cutoff = $this->getCutoffStatus();
        $database = new database();
        $db = $database->getConnection();
        $messModel = new mess($db);

        $myPref = $messModel->getStudentMealPref($_SESSION['user_id'], $cutoff['tomorrow_date']);

        require_once 'views/mess/student_meals.php';
    }

    // Student View 2: Dedicated Guest Meal Booking Page
    public function guestMealPage() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
            header('Location: index.php?action=login');
            exit();
        }

        $cutoff = $this->getCutoffStatus();
        $database = new database();
        $db = $database->getConnection();
        $messModel = new mess($db);

        $myGuests = $messModel->getStudentGuestBookings($_SESSION['user_id'], $cutoff['tomorrow_date']);

        require_once 'views/mess/guest_meals.php';
    }

    // Student Action: Save Opt-In/Out Selection
    public function saveMealPreference() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
            header('Location: index.php?action=login');
            exit();
        }

        $cutoff = $this->getCutoffStatus();
        if ($cutoff['is_locked']) {
            header('Location: index.php?action=meal_opt_in&error=cutoff_passed');
            exit();
        }

        $breakfast = isset($_POST['breakfast']) ? 1 : 0;
        $lunch     = isset($_POST['lunch']) ? 1 : 0;
        $snack     = isset($_POST['snack']) ? 1 : 0;
        $dinner    = isset($_POST['dinner']) ? 1 : 0;

        $database = new database();
        $db = $database->getConnection();
        $messModel = new mess($db);

        $messModel->saveStudentMealPref(
            $_SESSION['user_id'],
            $cutoff['tomorrow_date'],
            $breakfast,
            $lunch,
            $snack,
            $dinner
        );

        header('Location: index.php?action=meal_opt_in&success=pref_saved');
        exit();
    }

    // Student Action: Book Guest Meal
    public function bookGuestMeal() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
            header('Location: index.php?action=login');
            exit();
        }

        $cutoff = $this->getCutoffStatus();
        if ($cutoff['is_locked']) {
            header('Location: index.php?action=guest_meals&error=cutoff_passed');
            exit();
        }

        $guestName = trim($_POST['guest_name'] ?? '');
        $breakfast = isset($_POST['g_breakfast']) ? 1 : 0;
        $lunch     = isset($_POST['g_lunch']) ? 1 : 0;
        $snack     = isset($_POST['g_snack']) ? 1 : 0;
        $dinner    = isset($_POST['g_dinner']) ? 1 : 0;

        if ($guestName === '' || ($breakfast + $lunch + $snack + $dinner) === 0) {
            header('Location: index.php?action=guest_meals&error=invalid_guest');
            exit();
        }

        $database = new database();
        $db = $database->getConnection();
        $messModel = new mess($db);

        $messModel->addGuestBooking(
            $_SESSION['user_id'],
            $cutoff['tomorrow_date'],
            $guestName,
            $breakfast,
            $lunch,
            $snack,
            $dinner
        );

        header('Location: index.php?action=guest_meals&success=guest_added');
        exit();
    }

    // Student Action: Cancel Guest Meal before 10:00 PM
    public function removeGuestMeal() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
            header('Location: index.php?action=login');
            exit();
        }

        $cutoff = $this->getCutoffStatus();
        if ($cutoff['is_locked']) {
            header('Location: index.php?action=guest_meals&error=cutoff_passed');
            exit();
        }

        $bookingId = (int) ($_GET['id'] ?? 0);
        if ($bookingId > 0) {
            $database = new database();
            $db = $database->getConnection();
            $messModel = new mess($db);
            $messModel->deleteGuestBooking($bookingId, $_SESSION['user_id']);
        }

        header('Location: index.php?action=guest_meals&success=guest_removed');
        exit();
    }

    // Kitchen & Authority View: Daily Meal Headcount & Post-10PM Notification
    public function kitchenHeadcount() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['kitchen', 'authority'], true)) {
            header('Location: index.php?action=login');
            exit();
        }

        $cutoff = $this->getCutoffStatus();
        $database = new database();
        $db = $database->getConnection();
        $messModel = new mess($db);

        $headcount   = $messModel->getKitchenHeadcount($cutoff['tomorrow_date']);
        $studentList = $messModel->getAllStudentMealSelections($cutoff['tomorrow_date']);
        $guestList   = $messModel->getAllGuestBookingsForDate($cutoff['tomorrow_date']);

        require_once 'views/mess/kitchen_headcount.php';
    }
}
?>