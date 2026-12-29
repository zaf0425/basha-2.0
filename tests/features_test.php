<?php
// Uses an isolated in-memory SQLite database unless TEST_DSN points at a disposable test DB.
require_once __DIR__.'/../models/bill.php';
require_once __DIR__.'/../models/maintenance.php';
require_once __DIR__.'/../services/mail_queue.php';
$db=new PDO(getenv('TEST_DSN')?:'sqlite::memory:',getenv('TEST_DB_USER')?:'',getenv('TEST_DB_PASSWORD')?:'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
if(queryRows($db,$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'SHOW TABLES':"SELECT name FROM sqlite_master WHERE type='table'"))throw new RuntimeException('Tests require an EMPTY disposable database. No existing tables will be changed.');
$db->exec('CREATE TABLE users(user_id INTEGER PRIMARY KEY,name VARCHAR(100),role VARCHAR(30))');
foreach([[1,'Alice','student'],[2,'Bob','student'],[3,'Manager','authority'],[4,'Technician','maintenance'],[5,'Other technician','maintenance'],[6,'Warden','warden']] as $u)executeSql($db,'INSERT INTO users VALUES(?,?,?)',$u);
$sql=file_get_contents(__DIR__.'/../database/007_008.sql');if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite')$sql=str_replace(['INTEGER PRIMARY KEY AUTO_INCREMENT',' ENGINE=InnoDB'],['INTEGER PRIMARY KEY AUTOINCREMENT',''],$sql);
$db->exec($sql);$db->exec($sql); // Migration is repeatable.
$student=userWithRole($db,1,['student']);$other=userWithRole($db,2,['student']);$admin=userWithRole($db,3,['authority']);$staff=userWithRole($db,4,['maintenance']);$staff2=userWithRole($db,5,['maintenance']);$warden=userWithRole($db,6,['warden']);
$count=0;
function check($ok,$message){global $count;if(!$ok)throw new RuntimeException('FAIL: '.$message);$count++;echo 'PASS '.$message.PHP_EOL;}
function rejects(callable $fn,$label){try{$fn();}catch(InvalidArgumentException $e){check(true,$label);return;}throw new RuntimeException('FAIL expected rejection: '.$label);}
check(amountCents('60.25')===6025,'decimal amounts are exact integer cents');
rejects(fn()=>amountCents('-1'),'negative money rejected');rejects(fn()=>amountCents('1.999'),'fractional paisa rejected');rejects(fn()=>validDate('2026-02-30'),'invalid calendar date rejected');
$b=new bill($db);$m=new maintenance($db);
$input=['student_id'=>1,'period'=>date('Y-m'),'due_date'=>date('Y-m-t'),'email'=>'alice@example.com','rent'=>'3000','utilities'=>'500','meals'=>'180','violation'=>'100','weekly_fine'=>'50','notes'=>'Meal register: 1 resident + 2 guests. Approved test charges.'];
$id=$b->create($input,$admin);check($b->get($id)['total_cents']===378000,'invoice sums rent utilities meals and violation charges');
check(count(queryRows($db,'SELECT * FROM app_mail_outbox'))===1,'invoice queues one deadline email');
rejects(fn()=>$b->create($input,$admin),'duplicate monthly invoice rejected');
rejects(fn()=>$b->create($input,$student),'student cannot issue invoice');
rejects(fn()=>$b->accessible($id,$other),'other student cannot read invoice');
rejects(fn()=>$b->submitPayment($id,['amount'=>'4000','method'=>'bank','reference'=>'OVER'],$student),'overpayment rejected');
$b->submitPayment($id,['amount'=>'1000','method'=>'bank','reference'=>'BANK-001'],$student);
check($b->get($id)['balance_cents']===378000,'pending payment does not reduce balance');
rejects(fn()=>$b->submitPayment($id,['amount'=>'1000','method'=>'bank','reference'=>'BANK-001'],$student),'duplicate payment reference rejected');
$pid=$b->get($id)['payments'][0]['id'];rejects(fn()=>$b->reviewPayment($id,$pid,'verified','No',$student),'student cannot verify own payment');
$b->reviewPayment($id,$pid,'verified','Bank statement checked',$admin);check($b->get($id)['balance_cents']===278000,'verified partial payment reduces balance');
rejects(fn()=>$b->reviewPayment($id,$pid,'verified','Repeated',$admin),'double verification rejected');
$b->submitPayment($id,['amount'=>'100','method'=>'cash','reference'=>'CASH-002'],$student);$pid=$b->get($id)['payments'][0]['id'];$b->reviewPayment($id,$pid,'rejected','No matching receipt',$admin);check($b->get($id)['balance_cents']===278000,'rejected payment does not reduce balance');
$b->submitPayment($id,['amount'=>'2780','method'=>'bkash','reference'=>'BK-003'],$student);$pid=$b->get($id)['payments'][0]['id'];$b->reviewPayment($id,$pid,'verified','Reference verified',$admin);check($b->get($id)['status']==='paid','full verified payment settles invoice');
$due=date('Y-m-t');$future=(new DateTimeImmutable($due))->modify('+30 days')->format('Y-m-d');$b->assess($future);check(count($b->get($id)['penalties'])===0,'paid invoice receives no late fines');
$input['student_id']=2;$id2=$b->create($input,$admin);
check($b->assess($due)===0,'no fine on due date');
$day1=(new DateTimeImmutable($due))->modify('+1 day')->format('Y-m-d');check($b->assess($day1)===1,'first fine on day after due date');check($b->assess($day1)===0,'retry does not duplicate first fine');
$day7=(new DateTimeImmutable($due))->modify('+7 days')->format('Y-m-d');check($b->assess($day7)===0,'no second fine before next weekly boundary');
$day8=(new DateTimeImmutable($due))->modify('+8 days')->format('Y-m-d');check($b->assess($day8)===1,'second fine at seven-day interval');check($b->get($id2)['total_cents']===388000,'late fine totals are itemized');
$b->requestExtension($id2,$future,'Family emergency',$other);$eid=$b->get($id2)['extensions'][0]['id'];rejects(fn()=>$b->requestExtension($id2,$future,'duplicate',$other),'duplicate pending extension rejected');
$b->reviewExtension($id2,$eid,'approved','Approved until requested date',$admin);check($b->assess($future)===0,'approved extension skips covered unposted intervals');check(count($b->get($id2)['penalties'])===2,'extension preserves existing fines');
$ticket=$m->create(['location'=>'Room 205','category'=>'plumbing','title'=>'Leaking tap','description'=>'Tap does not close.'],$student);
check($m->get($ticket,$student)['status']==='pending','complaint starts pending');rejects(fn()=>$m->get($ticket,$other),'other student cannot read complaint');rejects(fn()=>$m->get($ticket,$staff),'unassigned technician cannot read complaint');
rejects(fn()=>$m->create(['location'=>'A','category'=>'bad','title'=>'x','description'=>'y'],$student),'invalid category rejected');
$update=['version'=>1,'status'=>'assigned','priority'=>'high','assigned_to'=>4,'note'=>'Plumber assigned'];
rejects(fn()=>$m->update($ticket,$update,$student),'student cannot assign or prioritize');rejects(fn()=>$m->update($ticket,$update,$warden),'warden has read-only maintenance access');
$m->update($ticket,$update,$admin);$t=$m->get($ticket,$staff);check($t['status']==='assigned'&&$t['priority']==='high','authority prioritizes and assigns staff');
rejects(fn()=>$m->update($ticket,$update,$admin),'stale form version rejected');
rejects(fn()=>$m->update($ticket,['version'=>2,'status'=>'resolved','note'=>'Skipped start'],$staff),'cannot skip assigned to resolved');
rejects(fn()=>$m->update($ticket,['version'=>2,'status'=>'in_progress','note'=>'Wrong worker'],$staff2),'different technician cannot modify ticket');
$m->update($ticket,['version'=>2,'status'=>'in_progress','note'=>'Repair started'],$staff);check($m->get($ticket,$student)['status']==='in_progress','student sees staff progress');
rejects(fn()=>$m->update($ticket,['version'=>3,'status'=>'resolved','note'=>''],$staff),'resolution requires a note');
$m->update($ticket,['version'=>3,'status'=>'resolved','note'=>'Washer replaced and tested'],$staff);check($m->get($ticket,$student)['status']==='resolved','assigned technician resolves in-progress ticket');
check(count($m->get($ticket,$student)['events'])===4,'ticket retains full status history');
$m->update($ticket,['version'=>4,'status'=>'pending','priority'=>'urgent','assigned_to'=>'','note'=>'Leak returned, reopen'],$admin);check($m->get($ticket,$student)['assigned_to']===null,'reopening clears old assignment');
check(count($m->listing($other))===0,'student list isolates ownership');check(count($m->listing($staff))===0,'staff list excludes unassigned and reassigned tickets');
putenv('MAIL_TRANSPORT=preview');$previewDir=sys_get_temp_dir().'/hostel-test-mail-'.bin2hex(random_bytes(6));putenv('MAIL_PREVIEW_DIR='.$previewDir);$mail=(new MailQueue($db))->run();check($mail['failed']===0&&$mail['processed']>0,'mail queue generates previews without sending email');
check((new MailQueue($db))->run()['processed']===0,'mail queue does not process previews twice');
check(count(queryRows($db,"SELECT * FROM app_mail_outbox WHERE status='sent'"))===0,'preview never claims real email delivery');
echo "\n$count assertions passed on ".$db->getAttribute(PDO::ATTR_DRIVER_NAME).".\n";

foreach(glob($previewDir.'/*.eml') as $file)unlink($file);rmdir($previewDir);
