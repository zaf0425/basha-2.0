<?php
require_once __DIR__ . '/../config/Database.php';

class weeklymenu {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Fetch all menu items for a specific rotation week (1–4)
    public function getWeeklyMenu($weekNumber) {
        $stmt = $this->db->prepare("
            SELECT * FROM weekly_menu_items
            WHERE week_number = :week
            ORDER BY FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
                     FIELD(meal_type, 'Breakfast','Lunch','Snacks','Dinner'),
                     menu_item_id ASC
        ");
        $stmt->execute([':week' => $weekNumber]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Add a new food item with nutrition & allergy/dietary tags
    public function addMenuItem($weekNumber, $dayOfWeek, $mealType, $foodName, $calories, $proteinG, $tags) {
        $stmt = $this->db->prepare("
            INSERT INTO weekly_menu_items (week_number, day_of_week, meal_type, food_name, calories, protein_g, tags)
            VALUES (:week, :day, :meal, :name, :cal, :pro, :tags)
        ");
        return $stmt->execute([
            ':week' => $weekNumber,
            ':day'  => $dayOfWeek,
            ':meal' => $mealType,
            ':name' => $foodName,
            ':cal'  => $calories,
            ':pro'  => $proteinG,
            ':tags' => $tags
        ]);
    }

    // Update an existing food item
    public function updateMenuItem($id, $dayOfWeek, $mealType, $foodName, $calories, $proteinG, $tags) {
        $stmt = $this->db->prepare("
            UPDATE weekly_menu_items
            SET day_of_week = :day,
                meal_type = :meal,
                food_name = :name,
                calories = :cal,
                protein_g = :pro,
                tags = :tags
            WHERE menu_item_id = :id
        ");
        return $stmt->execute([
            ':id'   => $id,
            ':day'  => $dayOfWeek,
            ':meal' => $mealType,
            ':name' => $foodName,
            ':cal'  => $calories,
            ':pro'  => $proteinG,
            ':tags' => $tags
        ]);
    }

    // Delete a food item
    public function deleteMenuItem($id) {
        $stmt = $this->db->prepare("DELETE FROM weekly_menu_items WHERE menu_item_id = :id");
        return $stmt->execute([':id' => $id]);
    }

    // Shuffle meals across days for a given week
    public function shuffleWeeklyMenu($weekNumber) {
        $items = $this->getWeeklyMenu($weekNumber);
        if (empty($items)) return false;

        $mealTypes = ['Breakfast', 'Lunch', 'Snacks', 'Dinner'];

        foreach ($mealTypes as $meal) {
            $slotItems = array_values(array_filter($items, fn($i) => $i['meal_type'] === $meal));
            if (count($slotItems) < 2) continue;

            $assignedDays = array_column($slotItems, 'day_of_week');
            shuffle($assignedDays);

            $updateStmt = $this->db->prepare("
                UPDATE weekly_menu_items SET day_of_week = :day WHERE menu_item_id = :id
            ");
            foreach ($slotItems as $idx => $item) {
                $updateStmt->execute([
                    ':day' => $assignedDays[$idx],
                    ':id'  => $item['menu_item_id']
                ]);
            }
        }
        return true;
    }
}