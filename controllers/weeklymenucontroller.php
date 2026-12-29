<?php
require_once __DIR__ . '/../models/weeklymenu.php';

class weeklymenucontroller {
    private $menuModel;

    public function __construct() {
        $this->menuModel = new weeklymenu();
    }

    private function resolveWeekNumber() {
        if (isset($_GET['week']) && in_array((int)$_GET['week'], [1, 2, 3, 4])) {
            return (int)$_GET['week'];
        }
        return ((int)date('W') % 4) + 1;
    }

    private function isKitchenStaff() {
        $role = $_SESSION['role'] ?? '';
        return in_array($role, ['kitchen_staff', 'kitchen']);
    }

    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?action=login");
            exit;
        }

        $weekNumber = $this->resolveWeekNumber();
        $rawItems = $this->menuModel->getWeeklyMenu($weekNumber);

        $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
        $meals = ['Breakfast','Lunch','Snacks','Dinner'];
        $menuGrid = [];
        foreach ($days as $d) {
            foreach ($meals as $m) {
                $menuGrid[$d][$m] = [];
            }
        }
        foreach ($rawItems as $row) {
            $menuGrid[$row['day_of_week']][$row['meal_type']][] = $row;
        }

        $canEdit = $this->isKitchenStaff();
        require __DIR__ . '/../views/mess/weekly_menu.php';
    }

    public function save() {
        if (!$this->isKitchenStaff()) {
            http_response_code(403);
            die("Access Denied: Only Kitchen Staff can edit the weekly menu.");
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $weekNumber = (int)($_POST['week_number'] ?? 1);
            $dayOfWeek  = $_POST['day_of_week'] ?? 'Monday';
            $mealType   = $_POST['meal_type'] ?? 'Breakfast';
            $foodName   = trim($_POST['food_name'] ?? '');
            $calories   = (int)($_POST['calories'] ?? 0);
            $proteinG   = (float)($_POST['protein_g'] ?? 0);
            $tagsArray  = $_POST['tags'] ?? [];
            $tagsString = implode(',', array_map('trim', $tagsArray));
            $editId     = !empty($_POST['menu_item_id']) ? (int)$_POST['menu_item_id'] : null;

            if ($foodName !== '') {
                if ($editId) {
                    $this->menuModel->updateMenuItem($editId, $dayOfWeek, $mealType, $foodName, $calories, $proteinG, $tagsString);
                } else {
                    $this->menuModel->addMenuItem($weekNumber, $dayOfWeek, $mealType, $foodName, $calories, $proteinG, $tagsString);
                }
            }
            header("Location: index.php?action=weekly_menu&week={$weekNumber}");
            exit;
        }
    }

    public function delete() {
        if (!$this->isKitchenStaff()) {
            http_response_code(403);
            die("Access Denied: Only Kitchen Staff can delete menu items.");
        }

        $id = (int)($_POST['menu_item_id'] ?? 0);
        $weekNumber = (int)($_POST['week_number'] ?? 1);
        if ($id > 0) {
            $this->menuModel->deleteMenuItem($id);
        }
        header("Location: index.php?action=weekly_menu&week={$weekNumber}");
        exit;
    }

    public function shuffle() {
        if (!$this->isKitchenStaff()) {
            http_response_code(403);
            die("Access Denied: Only Kitchen Staff can shuffle the weekly menu.");
        }

        $weekNumber = (int)($_POST['week_number'] ?? 1);
        $this->menuModel->shuffleWeeklyMenu($weekNumber);
        header("Location: index.php?action=weekly_menu&week={$weekNumber}");
        exit;
    }
}