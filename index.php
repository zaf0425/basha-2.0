<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
ini_set('log_errors', '1');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/controllers/authcontroller.php';
require_once __DIR__ . '/controllers/roomcontroller.php';
require_once __DIR__ . '/controllers/roommatecontroller.php';
require_once __DIR__ . '/controllers/roomswapcontroller.php';
require_once __DIR__ . '/controllers/billingcontroller.php';
require_once __DIR__ . '/controllers/maintenancecontroller.php';
require_once __DIR__ . '/controllers/laundrycontroller.php';
require_once __DIR__ . '/controllers/messcontroller.php';
require_once __DIR__ . '/controllers/weeklymenucontroller.php';
require_once __DIR__ . '/controllers/curfewcontroller.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'login';

switch ($action) {
    case 'lost_found':
    case 'lost_found_action':
    case 'lost_found_photo':
        require_once __DIR__ . '/controllers/lostfoundcontroller.php';
        (new LostFoundController())->handle($action);
        break;

    case 'notices':
    case 'notice_action':
    case 'notice_audiences':
        require_once __DIR__ . '/controllers/noticecontroller.php';
        (new NoticeController())->handle($action);
        break;

    case 'staff_tasks':
    case 'staff_tasks_action':
    case 'staff_task_proof':
        require_once __DIR__ . '/controllers/stafftaskcontroller.php';
        (new StaffTaskController())->handle($action);
        break;

    case 'billing':
    case 'billing_action':
        (new billingcontroller())->handle($action);
        break;

    case 'maintenance':
    case 'maintenance_action':
    case 'maintenance_status':
        (new maintenancecontroller())->handle($action);
        break;

    case 'laundry':
        (new laundrycontroller())->handle();
        break;
        
    case 'curfew':
    case 'curfew_record':
        (new curfewcontroller())->handle($action);
        break;

    
    case 'leave_outpass':
    case 'leave_create':
    case 'leave_warden_review':
    case 'leave_authority_review':
        require_once __DIR__ . '/controllers/leaveoutpasscontroller.php';
        (new leaveoutpasscontroller())->handle($action);
        break;

    case 'login':
        $auth = new authcontroller();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth->processlogin();
        } else {
            $auth->showlogin();
        }
        break;

    case 'signup':
        $auth = new authcontroller();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth->processSignup();
        } else {
            $auth->showSignup();
        }
        break;

    case 'new_student_request':
        $auth = new authcontroller();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth->submitNewStudentRequest();
        } else {
            $auth->showNewStudentRequest();
        }
        break;

    case 'logout':
        $auth = new authcontroller();
        $auth->logout();
        break;

    case 'home':
        $auth = new authcontroller();
        $auth->showhome();
        break;

    case 'notifications':
        $auth = new authcontroller();
        $auth->shownotifications();
        break;

    case 'room_request':
        $room = new roomcontroller();
        $room->index();
        break;

    case 'submit_room_request':
        $room = new roomcontroller();
        $room->handleRequest();
        break;

    case 'authority_dashboard':
        $room = new roomcontroller();
        $room->authorityDashboard();
        break;

    case 'update_request_status':
        $room = new roomcontroller();
        $room->updateStatus();
        break;
    
    case 'depart_student':
        (new roomcontroller())->departStudent();
        break;

    case 'assign_student_room':
        (new roomcontroller())->assignStudent();
        break;

    // Roommate Finder, Pair Matching & Warden Room Allocation
    case 'roommate_finder':
        (new roommatecontroller())->index();
        break;

    case 'save_roommate_prefs':
        (new roommatecontroller())->savePreferences();
        break;

    case 'send_pair_request':
        (new roommatecontroller())->sendPairRequest();
        break;

    case 'respond_pair_request':
        (new roommatecontroller())->respondPairRequest();
        break;

    case 'warden_roommate_review':
        (new roommatecontroller())->wardenReview();
        break;

    case 'warden_allocate_room':
        (new roommatecontroller())->wardenAllocateRoom();
        break;

    // Room Swap & Warden Reallocation
    case 'room_swap':
        (new roomswapcontroller())->index();
        break;

    case 'submit_room_swap':
        (new roomswapcontroller())->submitSwap();
        break;

    case 'respond_room_swap':
        (new roomswapcontroller())->respondSwap();
        break;

    case 'warden_room_swap':
        (new roomswapcontroller())->wardenReview();
        break;

    case 'warden_decide_swap':
        (new roomswapcontroller())->wardenDecide();
        break;

    // Daily Meal Opt-In/Out, Guest Meals & Kitchen Headcount
    case 'meal_opt_in':
        (new messcontroller())->studentMealPage();
        break;

    case 'guest_meals':
        (new messcontroller())->guestMealPage();
        break;

    case 'save_meal_pref':
        (new messcontroller())->saveMealPreference();
        break;

    case 'book_guest_meal':
        (new messcontroller())->bookGuestMeal();
        break;

    case 'remove_guest_meal':
        (new messcontroller())->removeGuestMeal();
        break;

    case 'kitchen_headcount':
        (new messcontroller())->kitchenHeadcount();
        break;

    // Weekly Mess Menu Planning & Nutrition
    case 'weekly_menu':
        (new weeklymenucontroller())->index();
        break;

    case 'save_menu_item':
        (new weeklymenucontroller())->save();
        break;

    case 'delete_menu_item':
        (new weeklymenucontroller())->delete();
        break;

    case 'shuffle_menu':
        (new weeklymenucontroller())->shuffle();
        break;

    default:
        $auth = new authcontroller();
        $auth->showlogin();
        break;
    
}
?>