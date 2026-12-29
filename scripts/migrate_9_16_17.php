<?php
// Run after the existing migration. Only creates new feature tables.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../config/Database.php';
try {
    $db = (new Database())->getConnection();
    $db->query('SELECT user_id, name, role FROM users LIMIT 1');
    foreach (['009.sql', '016.sql', '017.sql'] as $filename) {
        $sql = file_get_contents(__DIR__ . '/../database/' . $filename);
        if ($sql === false) throw new RuntimeException('Missing migration ' . $filename);
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $sql = str_replace(['INTEGER PRIMARY KEY AUTO_INCREMENT', ' ENGINE=InnoDB'], ['INTEGER PRIMARY KEY AUTOINCREMENT', ''], $sql);
        }
        $db->exec($sql);
        echo "$filename ready.\n";
    }
    echo "New feature tables are ready. Existing records preserved.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
