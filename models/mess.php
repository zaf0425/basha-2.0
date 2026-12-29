<?php
class mess {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Fetch a student's saved meal preference for a specific date
    public function getStudentMealPref($user_id, $meal_date) {
        $stmt = $this->conn->prepare("SELECT * FROM daily_meal_preferences WHERE user_id = ? AND meal_date = ?");
        $stmt->execute([$user_id, $meal_date]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Save or update a student's daily meal opt-in/out
    public function saveStudentMealPref($user_id, $meal_date, $breakfast, $lunch, $snack, $dinner) {
        $sql = "INSERT INTO daily_meal_preferences (user_id, meal_date, breakfast, lunch, snack, dinner)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    breakfast = VALUES(breakfast),
                    lunch = VALUES(lunch),
                    snack = VALUES(snack),
                    dinner = VALUES(dinner)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$user_id, $meal_date, $breakfast, $lunch, $snack, $dinner]);
    }

    // Add a guest meal booking
    public function addGuestBooking($user_id, $meal_date, $guest_name, $breakfast, $lunch, $snack, $dinner) {
        $sql = "INSERT INTO guest_meal_bookings (user_id, meal_date, guest_name, breakfast, lunch, snack, dinner)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$user_id, $meal_date, $guest_name, $breakfast, $lunch, $snack, $dinner]);
    }

    // Fetch all guest bookings made by a student for a specific date
    public function getStudentGuestBookings($user_id, $meal_date) {
        $stmt = $this->conn->prepare("SELECT * FROM guest_meal_bookings WHERE user_id = ? AND meal_date = ? ORDER BY guest_booking_id DESC");
        $stmt->execute([$user_id, $meal_date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Delete a guest booking (allowed before 10:00 PM)
    public function deleteGuestBooking($booking_id, $user_id) {
        $stmt = $this->conn->prepare("DELETE FROM guest_meal_bookings WHERE guest_booking_id = ? AND user_id = ?");
        return $stmt->execute([$booking_id, $user_id]);
    }

    // Calculate total headcount (Students + Guests) for Kitchen Staff & Authority
    public function getKitchenHeadcount($meal_date) {
        $totalStudents = (int) $this->conn->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();

        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) AS submitted_count,
                COALESCE(SUM(breakfast), 0) AS stu_breakfast,
                COALESCE(SUM(lunch), 0) AS stu_lunch,
                COALESCE(SUM(snack), 0) AS stu_snack,
                COALESCE(SUM(dinner), 0) AS stu_dinner
            FROM daily_meal_preferences
            WHERE meal_date = ?
        ");
        $stmt->execute([$meal_date]);
        $stuStats = $stmt->fetch(PDO::FETCH_ASSOC);

        $gStmt = $this->conn->prepare("
            SELECT 
                COUNT(*) AS total_guests,
                COALESCE(SUM(breakfast), 0) AS guest_breakfast,
                COALESCE(SUM(lunch), 0) AS guest_lunch,
                COALESCE(SUM(snack), 0) AS guest_snack,
                COALESCE(SUM(dinner), 0) AS guest_dinner
            FROM guest_meal_bookings
            WHERE meal_date = ?
        ");
        $gStmt->execute([$meal_date]);
        $guestStats = $gStmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_students'   => $totalStudents,
            'submitted_count'  => (int) $stuStats['submitted_count'],
            'stu_breakfast'    => (int) $stuStats['stu_breakfast'],
            'stu_lunch'        => (int) $stuStats['stu_lunch'],
            'stu_snack'        => (int) $stuStats['stu_snack'],
            'stu_dinner'       => (int) $stuStats['stu_dinner'],
            'total_guests'     => (int) $guestStats['total_guests'],
            'guest_breakfast'  => (int) $guestStats['guest_breakfast'],
            'guest_lunch'      => (int) $guestStats['guest_lunch'],
            'guest_snack'      => (int) $guestStats['guest_snack'],
            'guest_dinner'     => (int) $guestStats['guest_dinner'],
            'final_breakfast'  => (int) $stuStats['stu_breakfast'] + (int) $guestStats['guest_breakfast'],
            'final_lunch'      => (int) $stuStats['stu_lunch'] + (int) $guestStats['guest_lunch'],
            'final_snack'      => (int) $stuStats['stu_snack'] + (int) $guestStats['guest_snack'],
            'final_dinner'     => (int) $stuStats['stu_dinner'] + (int) $guestStats['guest_dinner'],
        ];
    }

    // Detailed list of all students and their meal selections for a specific date
    public function getAllStudentMealSelections($meal_date) {
        $stmt = $this->conn->prepare("
            SELECT 
                u.user_id,
                u.name AS student_name,
                p.pref_id,
                p.breakfast,
                p.lunch,
                p.snack,
                p.dinner,
                p.updated_at
            FROM users u
            LEFT JOIN daily_meal_preferences p 
                ON u.user_id = p.user_id AND p.meal_date = ?
            WHERE u.role = 'student'
            ORDER BY (p.pref_id IS NULL) ASC, u.name ASC
        ");
        $stmt->execute([$meal_date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Detailed list of all guest bookings for Kitchen Staff
    public function getAllGuestBookingsForDate($meal_date) {
        $stmt = $this->conn->prepare("
            SELECT g.*, u.name AS student_name
            FROM guest_meal_bookings g
            JOIN users u ON g.user_id = u.user_id
            WHERE g.meal_date = ?
            ORDER BY g.guest_booking_id ASC
        ");
        $stmt->execute([$meal_date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>