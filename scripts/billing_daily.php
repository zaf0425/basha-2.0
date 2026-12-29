<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../models/bill.php';
require_once __DIR__.'/../services/mail_queue.php';
try {
 $db=(new Database())->getConnection();
 $n=(new bill($db))->assess();
 $mail=(new MailQueue($db))->run();
 echo json_encode(['new_penalties'=>$n,'mail'=>$mail],JSON_PRETTY_PRINT).PHP_EOL;
 if($mail['failed'])exit(1);
} catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
