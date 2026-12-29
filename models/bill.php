<?php
require_once __DIR__.'/../services/feature_support.php';
class bill {
 private $db;
 public function __construct(PDO $db) { $this->db=$db; }
 public function get($id,$lock=false) {
  $b=queryRows($this->db,'SELECT b.*,u.name AS student_name FROM billing_invoices b JOIN users u ON u.user_id=b.student_id WHERE b.id=?'.($lock?lockSuffix($this->db):''),[positiveId($id)])[0]??null;
  if(!$b) throw new InvalidArgumentException('Invoice not found.');
  $b['penalties']=queryRows($this->db,'SELECT * FROM billing_penalties WHERE invoice_id=? ORDER BY period_index',[$id]);
  $b['payments']=queryRows($this->db,'SELECT * FROM billing_payments WHERE invoice_id=? ORDER BY id DESC',[$id]);
  $b['extensions']=queryRows($this->db,'SELECT * FROM billing_extensions WHERE invoice_id=? ORDER BY id DESC',[$id]);
  $b['total_cents']=(int)$b['rent_cents']+(int)$b['utilities_cents']+(int)$b['meals_cents']+(int)$b['violation_cents']+array_sum(array_column($b['penalties'],'amount_cents'));
  $b['paid_cents']=0;
  foreach($b['payments'] as $p) if($p['status']==='verified') $b['paid_cents']+=(int)$p['amount_cents'];
  $b['balance_cents']=$b['total_cents']-$b['paid_cents'];
  $b['status']=$b['balance_cents']===0?'paid':($b['due_date']<date('Y-m-d')?'overdue':($b['paid_cents']>0?'part_paid':'unpaid'));
  return $b;
 }
 public function accessible($id,array $actor) {
  $b=$this->get($id);
  if($actor['role']!=='authority' && ($actor['role']!=='student'||(int)$b['student_id']!==(int)$actor['user_id'])) throw new InvalidArgumentException('Invoice not found or access denied.');
  return $b;
 }
 public function listing(array $actor) {
  $sql='SELECT id FROM billing_invoices'; $args=[];
  if($actor['role']==='student') { $sql.=' WHERE student_id=?';$args[]=$actor['user_id']; }
  elseif($actor['role']!=='authority') throw new InvalidArgumentException('Access denied.');
  return array_map(fn($x)=>$this->get($x['id']),queryRows($this->db,$sql.' ORDER BY id DESC LIMIT 200',$args));
 }
 public function enqueue($id,$key,$to,$subject,$body) {
  executeSql($this->db,'INSERT INTO app_mail_outbox(event_key,invoice_id,recipient,subject,body,created_at) VALUES(?,?,?,?,?,?)',[$key,$id,$to,$subject,$body,date('Y-m-d H:i:s')]);
 }
 public function create(array $input,array $actor) {
  if($actor['role']!=='authority') throw new InvalidArgumentException('Only authority can create invoices.');
  $student=userWithRole($this->db,$input['student_id']??0,['student']);
  $period=requiredText($input['period']??'','Billing month',7);
  if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$period)) throw new InvalidArgumentException('Select a valid billing month.');
  $due=validDate($input['due_date']??'');
  if($due<$period.'-01') throw new InvalidArgumentException('Due date cannot precede the billing month.');
  $email=requiredText($input['email']??'','Student email',254);
  if(strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter the student’s valid email address.');
  $values=[];foreach(['rent','utilities','meals','violation','weekly_fine'] as $k) $values[]=amountCents($input[$k]??'0');
  if(array_sum(array_slice($values,0,4))===0) throw new InvalidArgumentException('At least one bill charge must be greater than zero.');
  $notes=requiredText($input['notes']??'','Charge explanation and meal source',2000);
  return atomic($this->db,function()use($student,$period,$due,$email,$values,$notes,$actor){
   if(queryRows($this->db,'SELECT id FROM billing_invoices WHERE student_id=? AND period=?',[$student['user_id'],$period])) throw new InvalidArgumentException('This student already has an invoice for that month.');
   executeSql($this->db,'INSERT INTO billing_invoices(student_id,period,due_date,email,rent_cents,utilities_cents,meals_cents,violation_cents,weekly_fine_cents,notes,created_by,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',array_merge([$student['user_id'],$period,$due,$email],$values,[$notes,$actor['user_id'],date('Y-m-d H:i:s')]));
   $id=(int)$this->db->lastInsertId(); $total=array_sum(array_slice($values,0,4));
   $this->enqueue($id,'invoice:'.$id,$email,'Hostel invoice #'.$id.' due '.$due,'Hello '.$student['name'].",\nYour hostel invoice for ".$period.' totals BDT '.money($total).'. Please pay by '.$due." (Asia/Dhaka).\nRent: ".money($values[0]).'; Utilities: '.money($values[1]).'; Meals: '.money($values[2]).'; Violations: '.money($values[3])."\nWeekly overdue fine: BDT ".money($values[4]).".\nDetails: ".$notes);
   return $id;
  });
 }
 // Must be called inside the same locked transaction as financial updates.
 private function accrueLocked($id,$today) {
  $b=$this->get($id,true);
  if($b['balance_cents']<=0 || (int)$b['weekly_fine_cents']===0 || $today<=$b['due_date']) return 0;
  $due=new DateTimeImmutable($b['due_date']); $end=new DateTimeImmutable($today);
  $days=(int)$due->diff($end)->format('%a'); $intervals=(int)floor(($days-1)/7)+1; $added=0;
  $existing=array_column($b['penalties'],'period_index');
  for($i=1;$i<=$intervals;$i++) {
   if(in_array($i,$existing)) continue;
   $assessment=$due->modify('+'.(1+7*($i-1)).' days')->format('Y-m-d');
   $covered=false;
   foreach($b['extensions'] as $e) if($e['status']==='approved' && $assessment<=$e['requested_until'] && $assessment>=substr($e['created_at'],0,10)) $covered=true;
   if($covered) continue;
   executeSql($this->db,'INSERT INTO billing_penalties(invoice_id,period_index,assessed_date,amount_cents,created_at) VALUES(?,?,?,?,?)',[$id,$i,$assessment,$b['weekly_fine_cents'],date('Y-m-d H:i:s')]);
   $this->enqueue($id,'penalty:'.$id.':'.$i,$b['email'],'Overdue penalty for hostel invoice #'.$id,'An overdue penalty of BDT '.money($b['weekly_fine_cents']).' was assessed for '.$assessment.'. Your original due date was '.$b['due_date'].'. Review the current balance in My Bills & Payments. Contact authority through Request extension if you need assistance.');
   $added++;
  }
  return $added;
 }
 public function assess($today=null) {
  $today=validDate($today??date('Y-m-d'));$count=0;
  foreach(queryRows($this->db,'SELECT id FROM billing_invoices WHERE due_date<?',[$today]) as $r) $count+=atomic($this->db,fn()=>$this->accrueLocked($r['id'],$today));
  return $count;
 }
 public function submitPayment($id,array $input,array $actor) {
  $this->accessible($id,$actor);
  if($actor['role']!=='student') throw new InvalidArgumentException('Students submit payment references; authority verifies them.');
  $amount=amountCents($input['amount']??'');
  $reference=requiredText($input['reference']??'','Transaction reference',120);
  $method=$input['method']??'';
  if(!in_array($method,['bank','bkash','nagad','cash'],true)) throw new InvalidArgumentException('Choose a valid payment method.');
  return atomic($this->db,function()use($id,$actor,$amount,$reference,$method){
   $this->accrueLocked($id,date('Y-m-d')); $b=$this->get($id,true);
   if($amount<=0||$amount>$b['balance_cents']) throw new InvalidArgumentException('Payment must be positive and cannot exceed the outstanding balance.');
   $pending=0;foreach($b['payments'] as $p) if($p['status']==='pending') $pending+=(int)$p['amount_cents'];
   if($pending+$amount>$b['balance_cents']) throw new InvalidArgumentException('Pending payment claims already cover this amount. Wait for authority review.');
   if(queryRows($this->db,'SELECT id FROM billing_payments WHERE reference=?',[$reference])) throw new InvalidArgumentException('That transaction reference has already been submitted.');
   executeSql($this->db,'INSERT INTO billing_payments(invoice_id,amount_cents,method,reference,submitted_by,created_at) VALUES(?,?,?,?,?,?)',[$id,$amount,$method,$reference,$actor['user_id'],date('Y-m-d H:i:s')]);
  });
 }
 public function reviewPayment($id,$paymentId,$decision,$note,array $actor) {
  if($actor['role']!=='authority') throw new InvalidArgumentException('Only authority can verify payments.');
  if(!in_array($decision,['verified','rejected'],true)) throw new InvalidArgumentException('Invalid decision.');
  $note=requiredText($note,'Verification note',1000);
  atomic($this->db,function()use($id,$paymentId,$decision,$note,$actor){
   $this->accrueLocked($id,date('Y-m-d'));$b=$this->get($id,true);
   $p=queryRows($this->db,'SELECT * FROM billing_payments WHERE id=? AND invoice_id=?'.lockSuffix($this->db),[positiveId($paymentId),$id])[0]??null;
   if(!$p||$p['status']!=='pending') throw new InvalidArgumentException('Payment is missing or has already been reviewed.');
   if($decision==='verified' && (int)$p['amount_cents']>$b['balance_cents']) throw new InvalidArgumentException('Payment exceeds the current outstanding balance.');
   executeSql($this->db,'UPDATE billing_payments SET status=?,reviewed_by=?,review_note=?,reviewed_at=? WHERE id=?',[$decision,$actor['user_id'],$note,date('Y-m-d H:i:s'),$paymentId]);
   $this->enqueue($id,'payment:'.$paymentId,$b['email'],'Payment '.$decision.' for invoice #'.$id,'Your payment reference '.$p['reference'].' for BDT '.money($p['amount_cents']).' was '.$decision.'. Authority note: '.$note);
  });
 }
 public function requestExtension($id,$until,$reason,array $actor) {
  $this->accessible($id,$actor);
  if($actor['role']!=='student') throw new InvalidArgumentException('Only the resident may request an extension.');
  $until=validDate($until);$reason=requiredText($reason,'Reason',2000);
  atomic($this->db,function()use($id,$until,$reason){
   $b=$this->get($id,true);
   if($b['balance_cents']<=0) throw new InvalidArgumentException('This invoice is already settled.');
   if($until<date('Y-m-d')||$until<=$b['due_date']) throw new InvalidArgumentException('Requested date must be after the due date and not in the past.');
   foreach($b['extensions'] as $e) if($e['status']==='pending') throw new InvalidArgumentException('An extension request is already awaiting review.');
   executeSql($this->db,'INSERT INTO billing_extensions(invoice_id,reason,requested_until,created_at) VALUES(?,?,?,?)',[$id,$reason,$until,date('Y-m-d H:i:s')]);
  });
 }
 public function reviewExtension($id,$extensionId,$decision,$note,array $actor) {
  if($actor['role']!=='authority'||!in_array($decision,['approved','rejected'],true)) throw new InvalidArgumentException('Invalid authority decision.');
  $note=requiredText($note,'Decision note',1000);
  atomic($this->db,function()use($id,$extensionId,$decision,$note,$actor){
   $b=$this->get($id,true);
   $e=queryRows($this->db,'SELECT * FROM billing_extensions WHERE id=? AND invoice_id=?',[positiveId($extensionId),$id])[0]??null;
   if(!$e||$e['status']!=='pending') throw new InvalidArgumentException('Request already reviewed or not found.');
   if($decision==='approved'&&$e['requested_until']<date('Y-m-d')) throw new InvalidArgumentException('The requested extension date has passed. Ask for a new request.');
   executeSql($this->db,'UPDATE billing_extensions SET status=?,review_note=?,reviewed_by=?,reviewed_at=? WHERE id=?',[$decision,$note,$actor['user_id'],date('Y-m-d H:i:s'),$extensionId]);
   $this->enqueue($id,'extension:'.$extensionId,$b['email'],'Extension '.$decision.' for invoice #'.$id,'Your extension request through '.$e['requested_until'].' is '.$decision.'. '.$note.'. Previously assessed fines remain payable.');
  });
 }
}
