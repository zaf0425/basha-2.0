<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/laundry.php';

class laundrycontroller {

    public function handle() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $user_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
        $role = $_SESSION['role'] ?? 'student';
        
        if (!$user_id) {
            header("Location: index.php?action=login");
            exit();
        }

        $database = new Database();
        $db = $database->getConnection();
        $laundry = new Laundry($db);

        $message = "";
        $success = false;

        // Warden / Authority Actions: Remove student booking or update machine status
        if (in_array($role, ['warden', 'authority'], true)) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_booking'])) {
                $booking_id = (int)($_POST['booking_id'] ?? 0);
                $result = $laundry->removeBooking($booking_id);
                $message = $result['message'];
                $success = $result['success'];
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_machine_status'])) {
                $machine_id = (int)($_POST['machine_id'] ?? 0);
                $status = $_POST['status'] ?? 'Available';
                $result = $laundry->updateMachineStatus($machine_id, $status);
                $message = $result['message'];
                $success = $result['success'];
            }

            $machines = $laundry->getAllMachines();
            $all_bookings = $laundry->getAllBookings();

            include __DIR__ . '/../views/warden/laundry.php';
            return;
        }

        // Student Action: Book laundry slot
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_slot'])) {
            $machine_id = $_POST['machine_id'];
            $slot_date = $_POST['slot_date'];
            $time_slot = $_POST['time_slot'];

            $result = $laundry->bookSlot($user_id, $machine_id, $slot_date, $time_slot);
            $message = $result['message'];
            $success = $result['success'];
        }

        $machines = $laundry->getAllMachines();
        $user_bookings = $laundry->getUserBookings($user_id);

        include __DIR__ . '/../views/student/laundry.php';
    }
}
?>