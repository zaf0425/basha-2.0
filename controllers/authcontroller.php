<?php
require_once __DIR__ . '/../config/Database.php';
require_once 'models/user.php';
require_once 'models/room.php';
require_once 'models/mess.php';
require_once 'models/roommate.php';
require_once 'models/roomswap.php';

class authcontroller {
    
    // Renders the login page
    public function showlogin() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        require_once 'views/auth/login.php';
    }

    // Processes form submission from login.php
    public function processlogin() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $database = new database();
        $db = $database->getConnection();
        $userModel = new user($db);

        // 1. Check via existing user model authenticate() (handles plain-text / legacy accounts)
        $userData = $userModel->authenticate($username, $password);

        // 2. Also verify hashed passwords (handles newly signed-up students using password_hash)
        if (!$userData && $username !== '' && $password !== '') {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = :u1 OR name = :u2 LIMIT 1");
            $stmt->execute([':u1' => $username, ':u2' => $username]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row && (password_verify($password, $row['password']) || $password === $row['password'])) {
                $userData = $row;
            }
        }

        if ($userData) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userData['user_id'];
            $_SESSION['username'] = $userData['name'];
            $_SESSION['role'] = $userData['role'];

            // Redirect straight to Home Page (unassigned students are auto-routed to new_student_request)
            header('Location: index.php?action=home');
            exit();
        } else {
            header('Location: index.php?action=login&error=invalid');
            exit();
        }
    }

    // Shows the New Student Sign-Up page
    public function showSignup() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        require_once 'views/auth/signup.php';
    }

    // Handles New Student Sign-Up submission
    public function processSignup() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $name     = trim($_POST['name'] ?? '');
        $gender   = trim($_POST['gender'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || $gender === '' || $email === '' || $password === '') {
            header('Location: index.php?action=signup&error=empty');
            exit();
        }

        $database = new database();
        $db = $database->getConnection();

        // Check if email already exists
        $check = $db->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
        $check->execute([':email' => $email]);
        if ($check->fetch()) {
            header('Location: index.php?action=signup&error=exists');
            exit();
        }
        
        $insert = $db->prepare("
            INSERT INTO users (name, gender, email, password, role, room_number)
            VALUES (:name, :gender, :email, :password, 'student', NULL)
        ");
        $insert->execute([
            ':name'     => $name,
            ':gender'   => $gender,
            ':email'    => $email,
            ':password' => $password,
        ]);

        // Log them in immediately and send to the restricted New Student Onboarding page
        session_regenerate_id(true);
        $_SESSION['user_id']  = $db->lastInsertId();
        $_SESSION['username'] = $name;
        $_SESSION['role']     = 'student';

        header('Location: index.php?action=new_student_request');
        exit();
    }

    // Shows the restricted Occupancy + Room Request page for unassigned new students
    public function showNewStudentRequest() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
            header('Location: index.php?action=login');
            exit();
        }

        $database = new database();
        $db = $database->getConnection();
        $roomModel = new room($db);

        $occupancySummary = $roomModel->getOccupancySummary();
        $myRequests = $roomModel->getStudentRequests($_SESSION['user_id']);

        require_once 'views/templates/header.php';
        require_once 'views/student/new_student_request.php';
        require_once 'views/templates/footer.php';
    }

    // Saves the new student's 3 preferred floors + additional notes into `room_requests`
    public function submitNewStudentRequest() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
            header('Location: index.php?action=login');
            exit();
        }

        $f1     = (int)($_POST['floor1'] ?? 1);
        $f2     = (int)($_POST['floor2'] ?? 2);
        $f3     = (int)($_POST['floor3'] ?? 3);
        $reason = trim($_POST['reason'] ?? '');

        $database = new database();
        $db = $database->getConnection();
        $roomModel = new room($db);

        $roomModel->createRoomRequest($_SESSION['user_id'], 'new_allocation', $reason, $f1, $f2, $f3);
        header('Location: index.php?action=new_student_request&status=submitted');
        exit();
    }

    // Collects all student notifications for badge count & dedicated Notifications page
    private function getStudentNotifications($db, $userId) {
        $notifications = [];

        $roomModel = new room($db);
        $allReqs = $roomModel->getStudentRequests($userId);
        foreach ($allReqs as $r) {
            if ($r['status'] !== 'pending') {
                $notifications[] = $r;
            }
        }

        // Roommate Finder Warden-approved room allocation notification
        $roommateModel = new RoommateModel();
        $pairNotifs = $roommateModel->getUserNotifications($userId);
        foreach ($pairNotifs as $pn) {
            if (($pn['warden_status'] ?? '') === 'Approved' && !empty($pn['allocated_room'])) {
                $partner = ((int)$pn['sender_id'] === (int)$userId)
                    ? ($pn['receiver_name'] ?: $pn['receiver_username'])
                    : ($pn['sender_name'] ?: $pn['sender_username']);
                $notifications[] = [
                    'request_type' => 'mate Allocation (Room ' . $pn['allocated_room'] . ')',
                    'request_id'   => $pn['pair_id'],
                    'status'       => 'approved',
                    'reason'       => 'You have been allocated to room ' . $pn['allocated_room'] . ' with ' . $partner,
                    'action_link'  => 'index.php?action=roommate_finder'
                ];
            }
        }

        // Room Swap co-approval & Warden decision notifications
        $swapModel = new RoomSwapModel();
        $swapNotifs = $swapModel->getStudentSwapHistory($userId);
        foreach ($swapNotifs as $sn) {
            if ((int)$sn['roommate_id'] === (int)$userId && $sn['roommate_status'] === 'Pending') {
                $notifications[] = [
                    'request_type' => ' Swap Co-Approval Needed',
                    'request_id'   => $sn['swap_id'],
                    'status'       => 'approved',
                    'reason'       => $sn['requester_name'] . ' requested a swap from Room ' . $sn['current_room'] . ' to Room ' . $sn['preferred_room'] . ' — open Room Swap to agree or decline',
                    'action_link'  => 'index.php?action=room_swap'
                ];
            } elseif ($sn['warden_status'] === 'Approved') {
                $notifications[] = [
                    'request_type' => ' Swap (Moved to Room ' . $sn['final_allocated_room'] . ')',
                    'request_id'   => $sn['swap_id'],
                    'status'       => 'approved',
                    'reason'       => 'Warden approved your swap from Room ' . $sn['current_room'] . ' to Room ' . $sn['final_allocated_room'],
                    'action_link'  => 'index.php?action=room_swap'
                ];
            } elseif ($sn['warden_status'] === 'Rejected') {
                $notifications[] = [
                    'request_type' => ' Swap',
                    'request_id'   => $sn['swap_id'],
                    'status'       => 'rejected',
                    'reason'       => $sn['warden_note'] ?: 'Your room swap request to Room ' . $sn['preferred_room'] . ' was rejected',
                    'action_link'  => 'index.php?action=room_swap'
                ];
            }
        }

        return $notifications;
    }

    // Dedicated Notifications Page for Students
    public function shownotifications() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
            header('Location: index.php?action=login');
            exit();
        }

        $database = new database();
        $db = $database->getConnection();

        $notifications = $this->getStudentNotifications($db, $_SESSION['user_id']);
        $_SESSION['student_notif_count'] = count($notifications);

        require_once 'views/student/notifications.php';
    }

    // Renders the role-specific Home Page view
    public function showhome() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!isset($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit();
        }

        date_default_timezone_set('Asia/Dhaka');
        $role = $_SESSION['role'] ?? 'student';
        $isCutoffPassed = ((int)date('H') >= 22);
        $tomorrowDate = date('Y-m-d', strtotime('+1 day'));
        $tomorrowFormatted = date('D, M j', strtotime('+1 day'));

        $database = new database();
        $db = $database->getConnection();

        // Restrict newly signed-up students with no room yet to the Onboarding / Occupancy page
        if ($role === 'student') {
            $rmCheck = $db->prepare("SELECT room_number FROM users WHERE user_id = :uid LIMIT 1");
            $rmCheck->execute([':uid' => $_SESSION['user_id']]);
            $myRoom = $rmCheck->fetchColumn();
            if ($myRoom === false || $myRoom === null || trim($myRoom) === '') {
                header('Location: index.php?action=new_student_request');
                exit();
            }
        }

        $studentMealSummary = null;
        $studentGuestCount = 0;
        $kitchenHeadcount = null;

        // Fetch live occupancy summary for ALL logged-in users (read-only for non-authority/warden)
        $roomModel = new room($db);
        $occupancySummary = $roomModel->getOccupancySummary();

        // Fetch notification count for top navbar badge & tomorrow's meal status for students
        if ($role === 'student') {
            $notifications = $this->getStudentNotifications($db, $_SESSION['user_id']);
            $_SESSION['student_notif_count'] = count($notifications);

            $messModel = new mess($db);
            $studentMealSummary = $messModel->getStudentMealPref($_SESSION['user_id'], $tomorrowDate);
            $studentGuests = $messModel->getStudentGuestBookings($_SESSION['user_id'], $tomorrowDate);
            $studentGuestCount = count($studentGuests);
        }

        // Fetch live / finalized meal headcount for Kitchen Staff & Authority
        if (in_array($role, ['kitchen', 'authority'], true)) {
            $messModel = new mess($db);
            $kitchenHeadcount = $messModel->getKitchenHeadcount($tomorrowDate);
        }

        // Dedicated Bento Cards configuration for each user role
        $dashboards = [
            'student' => [
                'layout' => 'bento-4',
                'cards' => [
                    [
                        'title' => 'Room & Living',
                        'pos' => 'pos-1',
                        'style' => 'icons-multi',
                        'items' => [
                            ['label' => 'Roommate Finder', 'icon' => 'fa-user-group', 'link' => 'index.php?action=roommate_finder'],
                            ['label' => 'Room Swap', 'icon' => 'fa-right-left', 'link' => 'index.php?action=room_swap'],
                            ['label' => 'Laundry Booking', 'icon' => 'fa-shirt', 'link' => 'index.php?action=laundry'],
                        ]
                    ],
                    [
                        'title' => 'Support & Community',
                        'pos' => 'pos-2',
                        'style' => 'icons-stack',
                        'items' => [
                            ['label' => 'Leave Application', 'icon' => 'fa-person-walking-arrow-right', 'link' => 'index.php?action=leave_outpass'],
                            ['label' => 'Visitor Pass Request', 'icon' => 'fa-id-badge', 'link' => '#'],
                            ['label' => 'Maintenance Tickets', 'icon' => 'fa-screwdriver-wrench', 'link' => 'index.php?action=maintenance'],
                            ['label' => 'Notice Board', 'icon' => 'fa-bullhorn', 'link' => 'index.php?action=notices'],
                            ['label' => 'Lost & Found', 'icon' => 'fa-magnifying-glass', 'link' => 'index.php?action=lost_found'],
                        ]
                    ],
                    [
                        'title' => 'Billing & Clearance',
                        'pos' => 'pos-3',
                        'style' => 'icons-stack',
                        'items' => [
                            ['label' => 'My Bills & Payments', 'icon' => 'fa-file-invoice-dollar', 'link' => 'index.php?action=billing'],
                            ['label' => 'Hostel Checkout', 'icon' => 'fa-door-open', 'link' => '#'],
                        ]
                    ],
                    [
                        'title' => 'Mess & Dining',
                        'pos' => 'pos-4',
                        'style' => 'icons-multi',
                        'items' => [
                            ['label' => 'Weekly Menu & Nutrition', 'icon' => 'fa-utensils', 'link' => 'index.php?action=weekly_menu'],
                            ['label' => 'Daily Meal Opt-In/Out', 'icon' => 'fa-calendar-check', 'link' => 'index.php?action=meal_opt_in'],
                            ['label' => 'Guest Meal Booking', 'icon' => 'fa-plate-wheat', 'link' => 'index.php?action=guest_meals'],
                            ['label' => 'Per-Meal Cost & Feedback', 'icon' => 'fa-comment-dots', 'link' => '#'],
                        ]
                    ],
                ]
            ],
            'warden' => [
                'layout' => 'bento-3',
                'cards' => [
                    [
                        'title' => 'Manage',
                        'pos' => 'pos-1',
                        'style' => 'icons-multi',
                        'items' => [
                            ['label' => 'Roommate Pairs & Room Allocation', 'icon' => 'fa-user-group', 'link' => 'index.php?action=warden_roommate_review'],
                            ['label' => 'Room Swap Complaints & Requests', 'icon' => 'fa-right-left', 'link' => 'index.php?action=warden_room_swap'],
                            ['label' => 'Laundry Tracker & Bookings', 'icon' => 'fa-shirt', 'link' => 'index.php?action=laundry'],
                            ['label' => 'Gate Pass & Curfew Tracking', 'icon' => 'fa-id-card', 'link' => 'index.php?action=curfew'],
                            ['label' => 'Late Return & Penalty Alerts', 'icon' => 'fa-bell', 'link' => 'index.php?action=curfew'],
                            ['label' => 'Leave Application', 'icon' => 'fa-person-walking-arrow-right', 'link' => 'index.php?action=leave_outpass'],
                            ['label' => 'Visitor Approval & Logs', 'icon' => 'fa-users', 'link' => '#'],
                            ['label' => 'Departure Clearance Check', 'icon' => 'fa-clipboard-check', 'link' => '#'],
                        ]
                    ],
                    [
                        'title' => 'View',
                        'pos' => 'pos-2',
                        'style' => 'icons-stack',
                        'items' => [
                            ['label' => 'Floor Occupancy & Student Directory', 'icon' => 'fa-building-user', 'link' => 'index.php?action=authority_dashboard'],
                            ['label' => 'Maintenance Status', 'icon' => 'fa-toolbox', 'link' => 'index.php?action=maintenance'],
                            ['label' => 'Staff Task Schedule', 'icon' => 'fa-calendar-check', 'link' => 'index.php?action=staff_tasks'],
                            ['label' => 'Lost & Found', 'icon' => 'fa-magnifying-glass', 'link' => 'index.php?action=lost_found'],
                        ]
                    ],
                    [
                        'title' => 'Publish',
                        'pos' => 'pos-3',
                        'style' => 'icons-multi',
                        'items' => [
                            ['label' => 'Floor Notices', 'icon' => 'fa-note-sticky', 'link' => 'index.php?action=notices#publish'],
                            ['label' => 'Notices', 'icon' => 'fa-bullhorn', 'link' => 'index.php?action=notices'],
                        ]
                    ],
                ]
            ],
            'authority' => [
                'layout' => 'bento-4',
                'cards' => [
                    [
                        'title' => 'Manage',
                        'pos' => 'pos-1',
                        'style' => 'icons-multi',
                        'items' => [
                            ['label' => 'Room Requests & Allocation', 'icon' => 'fa-bed', 'link' => 'index.php?action=authority_dashboard'],
                            ['label' => "Resident's Leave (Final Approval)", 'icon' => 'fa-person-walking-arrow-right', 'link' => 'index.php?action=leave_outpass'],
                            ['label' => 'Maintenance Tickets & Assignment', 'icon' => 'fa-calendar-days', 'link' => 'index.php?action=maintenance'],
                            ['label' => 'Staff Task Scheduling', 'icon' => 'fa-calendar-check', 'link' => 'index.php?action=staff_tasks'],
                            ['label' => 'Inventory & Amenities', 'icon' => 'fa-boxes-stacked', 'link' => '#'],
                            ['label' => 'Lost & Found Claims', 'icon' => 'fa-magnifying-glass', 'link' => 'index.php?action=lost_found'],
                            ['label' => 'Mess Operations & Waste', 'icon' => 'fa-utensils', 'link' => 'index.php?action=kitchen_headcount'],
                        ]
                    ],
                    [
                        'title' => 'View',
                        'pos' => 'pos-2',
                        'style' => 'icons-stack',
                        'items' => [
                            ['label' => 'Hostel Occupancy Dashboard', 'icon' => 'fa-building-circle-check', 'link' => 'index.php?action=authority_dashboard'],
                            ['label' => 'Rent & Cost Summary', 'icon' => 'fa-file-invoice-dollar', 'link' => 'index.php?action=billing'],
                            ['label' => 'Clearance & Monthly Reports', 'icon' => 'fa-chart-pie', 'link' => '#'],
                        ]
                    ],
                    [
                        'title' => 'Publish',
                        'pos' => 'pos-3',
                        'style' => 'icons-stack',
                        'items' => [
                            ['label' => 'Global Notice Board', 'icon' => 'fa-bullhorn', 'link' => 'index.php?action=notices'],
                            ['label' => 'Food Menu', 'icon' => 'fa-bowl-food', 'link' => 'index.php?action=weekly_menu'],
                        ]
                    ],
                    [
                        'title' => 'Collect',
                        'pos' => 'pos-4',
                        'style' => 'icons-multi',
                        'items' => [
                            ['label' => 'Rent & Meal Billing', 'icon' => 'fa-house-chimney-user', 'link' => 'index.php?action=billing'],
                            ['label' => 'Charges & Violation Fines', 'icon' => 'fa-hand-holding-dollar', 'link' => 'index.php?action=billing'],
                            ['label' => 'Feedback & Trend Analysis', 'icon' => 'fa-comments', 'link' => '#'],
                        ]
                    ],
                ]
            ],
            'kitchen' => [
                'layout' => 'bento-2',
                'cards' => [
                    [
                        'title' => 'Manage',
                        'pos' => 'pos-1',
                        'style' => 'icons-multi',
                        'items' => [
                            ['label' => 'Daily Meal Headcount', 'icon' => 'fa-users-viewfinder', 'link' => 'index.php?action=kitchen_headcount'],
                            ['label' => 'Log Food Waste', 'icon' => 'fa-trash-can', 'link' => '#'],
                            ['label' => 'Update Grocery Stock', 'icon' => 'fa-carrot', 'link' => '#'],
                        ]
                    ],
                    [
                        'title' => 'View',
                        'pos' => 'pos-2',
                        'style' => 'icons-stack',
                        'items' => [
                            ['label' => "Today's Food Menu", 'icon' => 'fa-utensils', 'link' => 'index.php?action=weekly_menu'],
                            ['label' => 'Notice Board', 'icon' => 'fa-bullhorn', 'link' => 'index.php?action=notices'],
                        ]
                    ],
                ]
            ],
            'maintenance' => [
                'layout' => 'bento-2',
                'cards' => [
                    [
                        'title' => 'Manage',
                        'pos' => 'pos-1',
                        'style' => 'icons-multi',
                        'items' => [
                            ['label' => 'My Assigned Tasks', 'icon' => 'fa-list-check', 'link' => 'index.php?action=maintenance'],
                            ['label' => 'Update Repair Status', 'icon' => 'fa-wrench', 'link' => 'index.php?action=maintenance'],
                            ['label' => 'Upload Completion Proof', 'icon' => 'fa-camera', 'link' => 'index.php?action=staff_tasks'],
                        ]
                    ],
                    [
                        'title' => 'View',
                        'pos' => 'pos-2',
                        'style' => 'icons-stack',
                        'items' => [
                            ['label' => 'Work Schedule', 'icon' => 'fa-calendar-check', 'link' => 'index.php?action=staff_tasks'],
                            ['label' => 'Notice Board', 'icon' => 'fa-bullhorn', 'link' => 'index.php?action=notices'],
                        ]
                    ],
                ]
            ],
        ];

        $currentDashboard = $dashboards[$role] ?? $dashboards['student'];

        require_once 'views/templates/header.php';
        ?>
        <div class="container">

            <!-- Occupancy Summary Banner (Visible to ALL roles; editable by Authority & Warden ONLY) -->
            <?php if ($occupancySummary): ?>
                <div style="padding: 18px 24px; margin-bottom: 22px; border-radius: 20px; background: #ffffff; border-left: 6px solid #0284c7; box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                        <strong style="font-size: 16px; color: #0f172a;">
                            <i class="fa-solid fa-building-circle-check" style="color: #0284c7;"></i>
                            HOSTEL OCCUPANCY OVERVIEW
                        </strong>
                        <a href="index.php?action=authority_dashboard" style="padding: 8px 14px; border-radius: 10px; background: #0284c7; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 700;">
                            <?php echo in_array($role, ['authority', 'warden'], true) ? 'Manage Occupancy →' : 'View Occupancy →'; ?>
                        </a>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; text-align: center;">
                        <div style="background: #f0f9ff; padding: 12px; border-radius: 12px;">
                            <div style="font-size: 12px; color: #4b5563; font-weight: 600;">Registered Students</div>
                            <div style="font-size: 24px; font-weight: 800; color: #0284c7;"><?php echo $occupancySummary['registered_students']; ?></div>
                        </div>
                        <div style="background: #f0fdf4; padding: 12px; border-radius: 12px;">
                            <div style="font-size: 12px; color: #4b5563; font-weight: 600;">Filled Rooms</div>
                            <div style="font-size: 24px; font-weight: 800; color: #16a34a;"><?php echo $occupancySummary['filled_rooms']; ?></div>
                        </div>
                        <div style="background: #fffbeb; padding: 12px; border-radius: 12px;">
                            <div style="font-size: 12px; color: #4b5563; font-weight: 600;">Vacant Rooms</div>
                            <div style="font-size: 24px; font-weight: 800; color: #d97706;"><?php echo $occupancySummary['vacant_rooms']; ?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Student Tomorrow's Meal Tracker Banner -->
            <?php if ($role === 'student'): ?>
                <?php
                $selectedMeals = [];
                if ($studentMealSummary) {
                    if ($studentMealSummary['breakfast']) $selectedMeals[] = 'Breakfast';
                    if ($studentMealSummary['lunch']) $selectedMeals[] = 'Lunch';
                    if ($studentMealSummary['snack']) $selectedMeals[] = 'Snack';
                    if ($studentMealSummary['dinner']) $selectedMeals[] = 'Dinner';
                }
                $mealText = !$studentMealSummary
                    ? 'Not yet submitted for tomorrow'
                    : (empty($selectedMeals) ? 'Opted Out (0 meals)' : implode(', ', $selectedMeals));
                ?>
                <div style="padding: 15px 22px; margin-bottom: 22px; border-radius: 16px; background: #ffffff; border-left: 6px solid #0284c7; box-shadow: 0 4px 12px rgba(0,0,0,0.06); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div style="font-size: 14px; color: #1f2937;">
                        <strong style="color: #0284c7;"><i class="fa-solid fa-utensils"></i> Tomorrow's Meals (<?php echo $tomorrowFormatted; ?>):</strong>
                        <span style="margin-left: 6px;"><?php echo $mealText; ?></span>
                        <?php if ($studentGuestCount > 0): ?>
                            <span style="margin-left: 10px; padding: 3px 10px; border-radius: 999px; background: #e0f2fe; color: #0369a1; font-weight: 600; font-size: 12px;">
                                +<?php echo $studentGuestCount; ?> Guest(s)
                            </span>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <a href="index.php?action=meal_opt_in" style="padding: 7px 14px; border-radius: 10px; background: #0284c7; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 600;">
                            <?php echo $isCutoffPassed ? 'My Meals (Locked)' : 'My Meals →'; ?>
                        </a>
                        <a href="index.php?action=guest_meals" style="padding: 7px 14px; border-radius: 10px; background: #0f172a; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 600;">
                            Guest Meals →
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Kitchen Staff Live & Post-10:00 PM Headcount Tracker Card -->
            <?php if ($role === 'kitchen' && $kitchenHeadcount): ?>
                <div style="padding: 18px 24px; margin-bottom: 22px; border-radius: 20px; background: #ffffff; border-left: 6px solid <?php echo $isCutoffPassed ? '#16a34a' : '#d97706'; ?>; box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                        <div>
                            <strong style="font-size: 16px; color: <?php echo $isCutoffPassed ? '#16a34a' : '#b45309'; ?>;">
                                <i class="fa-solid <?php echo $isCutoffPassed ? 'fa-bell' : 'fa-clock'; ?>"></i>
                                <?php echo $isCutoffPassed
                                    ? "FINALIZED HEADCOUNT FOR TOMORROW ($tomorrowFormatted) — 10:00 PM Cutoff Passed"
                                    : "LIVE MEAL TRACKER FOR TOMORROW ($tomorrowFormatted) — Updates until 10:00 PM"; ?>
                            </strong>
                            <p style="font-size: 13px; color: #4b5563; margin-top: 3px;">
                                Confirmed Students: <strong><?php echo $kitchenHeadcount['submitted_count']; ?> / <?php echo $kitchenHeadcount['total_students']; ?></strong>
                                &nbsp;|&nbsp; Expected Guests: <strong><?php echo $kitchenHeadcount['total_guests']; ?></strong>
                            </p>
                        </div>
                        <a href="index.php?action=kitchen_headcount" style="padding: 9px 16px; border-radius: 10px; background: #0284c7; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 700;">
                            Open Full Kitchen Sheet →
                        </a>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; text-align: center;">
                        <div style="background: #f0f9ff; padding: 12px; border-radius: 12px;">
                            <div style="font-size: 12px; color: #4b5563; font-weight: 600;">Breakfast</div>
                            <div style="font-size: 22px; font-weight: 700; color: #0284c7;"><?php echo $kitchenHeadcount['final_breakfast']; ?></div>
                        </div>
                        <div style="background: #f0f9ff; padding: 12px; border-radius: 12px;">
                            <div style="font-size: 12px; color: #4b5563; font-weight: 600;">Lunch</div>
                            <div style="font-size: 22px; font-weight: 700; color: #0284c7;"><?php echo $kitchenHeadcount['final_lunch']; ?></div>
                        </div>
                        <div style="background: #f0f9ff; padding: 12px; border-radius: 12px;">
                            <div style="font-size: 12px; color: #4b5563; font-weight: 600;">Snack</div>
                            <div style="font-size: 22px; font-weight: 700; color: #0284c7;"><?php echo $kitchenHeadcount['final_snack']; ?></div>
                        </div>
                        <div style="background: #f0f9ff; padding: 12px; border-radius: 12px;">
                            <div style="font-size: 12px; color: #4b5563; font-weight: 600;">Dinner</div>
                            <div style="font-size: 22px; font-weight: 700; color: #0284c7;"><?php echo $kitchenHeadcount['final_dinner']; ?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Role-Specific Bento Grid -->
            <div class="<?php echo $currentDashboard['layout']; ?>">
                <?php foreach ($currentDashboard['cards'] as $card): ?>
                    <div class="bento-card <?php echo $card['pos']; ?>">
                        <h2><?php echo htmlspecialchars($card['title']); ?></h2>
                        <div class="<?php echo $card['style']; ?>">
                            <?php foreach ($card['items'] as $item): ?>
                                <a href="<?php echo $item['link']; ?>" class="menu-item">
                                    <i class="fa-solid <?php echo $item['icon']; ?>"></i>
                                    <span><?php echo htmlspecialchars($item['label']); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
        <?php
        require_once 'views/templates/footer.php';
    }

    // Destroys session on logout
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        session_destroy();
        header('Location: index.php?action=login');
        exit();
    }
}
?>