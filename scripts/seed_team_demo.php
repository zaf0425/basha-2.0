<?php
// Local coursework fixture only. Refuses non-local or nonempty databases.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../config/Database.php';
try {
    $local = __DIR__ . '/../config/local.php';
    if (is_file($local)) require_once $local;
    $dsn = getenv('DB_DSN') ?: 'mysql:host=' . (getenv('DB_HOST') ?: 'localhost') . ';dbname=' . (getenv('DB_NAME') ?: 'hostel_db');
    if (!preg_match('/^mysql:host=(localhost|127\.0\.0\.1)(?:;|$)/i', $dsn)) {
        throw new RuntimeException('Only a local MySQL demo database is allowed.');
    }
    $db = (new Database())->getConnection();
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'hostel_team_demo') {
        throw new RuntimeException('Select the NEW hostel_team_demo database in config/local.php.');
    }
    // Never insert synthetic accounts into anyone's existing database.
    foreach (['users','rooms','roommate_preferences','roommate_pair_requests','laundry_machines','weekly_menu_items','hostel_notice_audience'] as $table) {
        if ($db->query('SELECT 1 FROM ' . $table . ' LIMIT 1')->fetchColumn()) {
            throw new RuntimeException('Demo tables are not empty. No records were inserted.');
        }
    }
    $password = 'Demo-' . bin2hex(random_bytes(8)) . '!';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $db->beginTransaction();
    $ins = $db->prepare('INSERT INTO users(name,email,role,room_number,gender,password) VALUES(?,?,?,?,?,?)');
    $users = [
        ['demo_student','student','2A','male'],
        ['demo_student2','student','3A','female'],
        ['demo_student3','student','2A','male'],
        ['demo_authority','authority',null,null],
        ['demo_warden','warden',null,null],
        ['demo_warden2','warden',null,null],
        ['demo_staff','maintenance',null,null],
        ['demo_staff2','maintenance',null,null],
        ['demo_kitchen','kitchen',null,null],
    ];
    $ids = [];
    foreach ($users as [$name,$role,$room,$gender]) {
        $ins->execute([$name,$name . '@example.invalid',$role,$room,$gender,$hash]);
        $ids[$name] = (int)$db->lastInsertId();
    }
    $floorUpdate = $db->prepare('UPDATE users SET floor_number=? WHERE user_id=?');
    foreach (['demo_student'=>'2','demo_student2'=>'3','demo_student3'=>'2','demo_warden'=>'2','demo_warden2'=>'3'] as $name=>$floor) $floorUpdate->execute([$floor,$ids[$name]]);
    $roomInsert = $db->prepare('INSERT INTO rooms(room_number,capacity,occupied,status) VALUES(?,2,?,?)');
    for ($floor=1;$floor<=5;$floor++) foreach (['A','B','C','D','E'] as $letter) {
        $room = $floor . $letter;
        $count = $room === '2A' ? 2 : ($room === '3A' ? 1 : 0);
        $roomInsert->execute([$room,$count,$count === 2 ? 'full' : 'available']);
    }
    $pair = $db->prepare("INSERT INTO roommate_pair_requests(sender_id,receiver_id,status,room_allocated,allocated_room,warden_status) VALUES(?,?,'Accepted',1,'2A','Approved')");
    $pair->execute([$ids['demo_student'],$ids['demo_student3']]);
    $pref = $db->prepare('INSERT INTO roommate_preferences(user_id,sleep_schedule,preferred_floor,study_environment,guest_frequency,extra_notes) VALUES(?,?,?,?,?,?)');
    foreach (['demo_student','demo_student3'] as $name) $pref->execute([$ids[$name],'Sleep early',2,'Quiet working environment','Almost never','Synthetic fixture']);
    $pref->execute([$ids['demo_student2'],'Stay up late',3,'Music playing','Moderately','Synthetic fixture']);
    $profile = $db->prepare('INSERT INTO hostel_notice_audience(user_id,block_code,study_year,warden_floor) VALUES(?,?,?,?)');
    foreach ([['demo_student','A',2,null],['demo_student2','B',2,null],['demo_student3','A',3,null],['demo_warden','A',null,2],['demo_warden2','B',null,3]] as [$name,$block,$year,$floor]) $profile->execute([$ids[$name],$block,$year,$floor]);
    $db->exec("INSERT INTO laundry_machines(machine_name,type,status) VALUES ('Washer 1','washer','available'),('Washer 2','washer','available'),('Dryer 1','dryer','available'),('Dryer 2','dryer','available')");
    $menu = $db->prepare('INSERT INTO weekly_menu_items(week_number,day_of_week,meal_type,food_name,tags) VALUES(?,?,?,?,?)');
    for ($week=1;$week<=4;$week++) {
        $menu->execute([$week,'Monday','Breakfast','Demo breakfast','Vegetarian']);
        $menu->execute([$week,'Monday','Lunch','Demo lunch','Vegetarian']);
    }
    $db->commit();
    echo "Synthetic demo data created. No real accounts or records imported.\n";
    echo 'Demo users: ' . implode(', ', array_keys($ids)) . PHP_EOL;
    echo 'Local demo password (do not share): ' . $password . PHP_EOL;
    echo "For local testing ONLY. Existing authentication must be hardened before online hosting.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    // Keep database credentials and data out of error output.
    fwrite(STDERR, ($e instanceof PDOException ? 'Demo database operation failed. Check the selected local database and schema.' : $e->getMessage()) . PHP_EOL);
    exit(1);
}
