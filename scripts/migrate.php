<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/../config/Database.php';
try {
 $db=(new Database())->getConnection();
 $db->query('SELECT user_id,name,role FROM users LIMIT 1');
 $sql=file_get_contents(__DIR__.'/../database/007_008.sql');
 if ($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite') {
  $sql=str_replace(['INTEGER PRIMARY KEY AUTO_INCREMENT',' ENGINE=InnoDB'],['INTEGER PRIMARY KEY AUTOINCREMENT',''],$sql);
 }
 $db->exec($sql);
 echo "Features 7 and 8 tables are ready. Existing records preserved.\n";
} catch(Throwable $e) { fwrite(STDERR,"Migration failed: ".$e->getMessage()."\n"); exit(1); }
