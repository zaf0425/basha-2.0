<?php
require_once __DIR__.'/feature_support.php';
class MailQueue {
 private $db;
 public function __construct(PDO $db) { $this->db=$db; }
 public function run() {
  $transport=getenv('MAIL_TRANSPORT')?:'preview';
  if(!in_array($transport,['preview','mail'],true)) throw new RuntimeException('MAIL_TRANSPORT must be preview or mail.');
  $from=getenv('MAIL_FROM')?:'hostel@example.com';
  if(!filter_var($from,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('MAIL_FROM must be a valid address.');
  $done=0;$failed=0;
  // Real sending is deliberately CLI-only. Opening the web app never emails anybody.
  foreach(queryRows($this->db,"SELECT id FROM app_mail_outbox WHERE status IN ('queued','failed') AND attempts < 5 ORDER BY id LIMIT 100") as $row) {
   atomic($this->db,function()use($row,$transport,$from,&$done,&$failed){
    $m=queryRows($this->db,'SELECT * FROM app_mail_outbox WHERE id=?'.lockSuffix($this->db),[$row['id']])[0];
    if(!in_array($m['status'],['queued','failed'],true)||$m['attempts']>=5)return;
    try {
     if(!filter_var($m['recipient'],FILTER_VALIDATE_EMAIL)||strpbrk($m['subject'],"\r\n")!==false) throw new RuntimeException('Invalid email headers.');
     if($transport==='preview') {
      $dir=getenv('MAIL_PREVIEW_DIR')?:__DIR__.'/../storage/mail';if(!is_dir($dir))mkdir($dir,0700,true);
      $message='From: '.$from."\r\nTo: ".$m['recipient']."\r\nSubject: ".$m['subject']."\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n".$m['body'];
      if(file_put_contents($dir.'/'.$m['id'].'.eml',$message)===false) throw new RuntimeException('Could not write mail preview.');
      $status='preview';
     } else {
      if($from==='hostel@example.com') throw new RuntimeException('Configure a real MAIL_FROM address before enabling delivery.');
      if(!mail($m['recipient'],$m['subject'],$m['body'],'From: '.$from."\r\nContent-Type: text/plain; charset=UTF-8")) throw new RuntimeException('PHP mail transport refused the message. Check SMTP/sendmail configuration.');
      $status='sent';
     }
     executeSql($this->db,'UPDATE app_mail_outbox SET status=?,attempts=attempts+1,last_error=NULL,sent_at=? WHERE id=?',[$status,$status==='sent'?date('Y-m-d H:i:s'):null,$m['id']]);$done++;
    } catch(Throwable $e) {
     executeSql($this->db,"UPDATE app_mail_outbox SET status='failed',attempts=attempts+1,last_error=? WHERE id=?",[$e->getMessage(),$m['id']]);$failed++;
    }
   });
  }
  return ['processed'=>$done,'failed'=>$failed,'transport'=>$transport];
 }
}
