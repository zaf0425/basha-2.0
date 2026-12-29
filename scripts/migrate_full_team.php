<?php
// Additive migration for all currently merged modules. CLI only.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../config/Database.php';
try {
    $db = (new Database())->getConnection();
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        throw new RuntimeException('This migration requires MySQL/MariaDB.');
    }
    // Fail before changing tables when the original schema is missing.
    $db->query('SELECT user_id,name,email,password,role,room_number,gender FROM users LIMIT 0');
    $db->query('SELECT room_id,room_number,capacity,occupied,status FROM rooms LIMIT 0');
    $db->query('SELECT user_id,sleep_schedule,study_environment FROM roommate_preferences LIMIT 0');
    $db->query('SELECT sender_id,receiver_id,allocated_room,warden_status FROM roommate_pair_requests LIMIT 0');
    foreach (['007_008.sql','009.sql','016.sql','017.sql','curfew_setup.sql','leave_outpass_setup.sql'] as $name) {
        $sql = file_get_contents(__DIR__ . '/../database/' . $name);
        if ($sql === false) throw new RuntimeException('Missing migration ' . $name);
        // Curfew's existing SQL includes MariaDB-specific ADD COLUMN IF NOT EXISTS.
        // Use portable column existence checks instead; preserve any existing values.
        if ($name === 'curfew_setup.sql') $sql = preg_split('/^ALTER TABLE users /mi',$sql,2)[0];
        if (in_array($name,['curfew_setup.sql','leave_outpass_setup.sql'],true)) {
            $sql = preg_replace('/^\);/m', ') ENGINE=InnoDB;', $sql);
        }
        $db->exec($sql);
        echo $name . " ready.\n";
    }
    $columns = $db->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['floor_number'=>'VARCHAR(20) NULL','emergency_contact_name'=>'VARCHAR(100) NULL','emergency_contact_email'=>'VARCHAR(150) NULL'] as $column=>$definition) {
        if (!in_array($column,$columns,true)) $db->exec("ALTER TABLE users ADD COLUMN `$column` $definition");
    }
    echo "All current feature tables and curfew columns are ready. No rows deleted or replaced.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed. Check the selected development database and schema. ' . ($e instanceof PDOException ? 'SQLSTATE ' . $e->getCode() : $e->getMessage()) . PHP_EOL);
    exit(1);
}
