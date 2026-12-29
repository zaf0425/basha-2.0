<?php
require_once __DIR__.'/../services/feature_support.php';
class maintenance {
 private $db;
 const CATEGORIES=['electrical','plumbing','cleaning','furniture','internet','other'];
 const PRIORITIES=['low','normal','high','urgent'];
 const STATUSES=['pending','assigned','in_progress','resolved'];
 public function __construct(PDO $db){$this->db=$db;}
 public function get($id,array $actor,$lock=false){
  $t=queryRows($this->db,'SELECT t.*,u.name AS student_name,s.name AS staff_name FROM maintenance_tickets t JOIN users u ON u.user_id=t.student_id LEFT JOIN users s ON s.user_id=t.assigned_to WHERE t.id=?'.($lock?lockSuffix($this->db):''),[positiveId($id)])[0]??null;
  if(!$t)throw new InvalidArgumentException('Ticket not found.');
  $role=$actor['role'];
  if(!in_array($role,['authority','warden'],true) && !($role==='student'&&(int)$t['student_id']===(int)$actor['user_id']) && !($role==='maintenance'&&(int)$t['assigned_to']===(int)$actor['user_id']))throw new InvalidArgumentException('Ticket not found or access denied.');
  $t['events']=queryRows($this->db,'SELECT e.*,u.name AS actor_name FROM maintenance_events e JOIN users u ON u.user_id=e.actor_id WHERE ticket_id=? ORDER BY e.id',[$id]);
  return $t;
 }
 public function listing(array $actor,$status=''){
  $where=[];$args=[];
  if($actor['role']==='student'){$where[]='t.student_id=?';$args[]=$actor['user_id'];}
  elseif($actor['role']==='maintenance'){$where[]='t.assigned_to=?';$args[]=$actor['user_id'];}
  elseif(!in_array($actor['role'],['authority','warden'],true))throw new InvalidArgumentException('Access denied.');
  if($status!==''){
   if(!in_array($status,self::STATUSES,true))throw new InvalidArgumentException('Invalid status filter.');
   $where[]='t.status=?';$args[]=$status;
  }
  return queryRows($this->db,'SELECT t.*,u.name AS student_name,s.name AS staff_name FROM maintenance_tickets t JOIN users u ON u.user_id=t.student_id LEFT JOIN users s ON s.user_id=t.assigned_to'.($where?' WHERE '.implode(' AND ',$where):'')." ORDER BY CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END,t.id DESC LIMIT 200",$args);
 }
 private function event($id,$actor,$status,$note){
  executeSql($this->db,'INSERT INTO maintenance_events(ticket_id,actor_id,status,note,created_at) VALUES(?,?,?,?,?)',[$id,$actor,$status,$note,date('Y-m-d H:i:s')]);
 }
 public function create(array $input,array $actor){
  if($actor['role']!=='student')throw new InvalidArgumentException('Only students can submit complaints.');
  $location=requiredText($input['location']??'','Room or location',120);
  $title=requiredText($input['title']??'','Title',150);
  $description=requiredText($input['description']??'','Description',4000);
  $category=$input['category']??'';
  if(!in_array($category,self::CATEGORIES,true))throw new InvalidArgumentException('Choose a valid category.');
  return atomic($this->db,function()use($location,$title,$description,$category,$actor){
   $now=date('Y-m-d H:i:s');
   executeSql($this->db,'INSERT INTO maintenance_tickets(student_id,location,category,title,description,created_at,updated_at) VALUES(?,?,?,?,?,?,?)',[$actor['user_id'],$location,$category,$title,$description,$now,$now]);
   $id=(int)$this->db->lastInsertId();$this->event($id,$actor['user_id'],'pending','Complaint submitted.');return $id;
  });
 }
 public function update($id,array $input,array $actor){
  if(!in_array($actor['role'],['authority','maintenance'],true))throw new InvalidArgumentException('Only authority and assigned maintenance staff can update tickets.');
  $note=requiredText($input['note']??'','Progress or resolution note',2000);
  $status=$input['status']??'';
  if(!in_array($status,self::STATUSES,true))throw new InvalidArgumentException('Invalid status.');
  atomic($this->db,function()use($id,$input,$actor,$note,$status){
   $t=$this->get($id,$actor,true);
   if((int)($input['version']??0)!==(int)$t['version'])throw new InvalidArgumentException('Someone updated this ticket. Reload before making changes.');
   $priority=$t['priority'];$assigned=$t['assigned_to'];
   if($actor['role']==='authority'){
    $priority=$input['priority']??'';
    if(!in_array($priority,self::PRIORITIES,true))throw new InvalidArgumentException('Invalid priority.');
    $assigned=($input['assigned_to']??'')===''?null:positiveId($input['assigned_to']);
    if($assigned!==null)userWithRole($this->db,$assigned,['maintenance']);
   }
   $allowed=['pending'=>['pending','assigned'],'assigned'=>['assigned','in_progress','pending'],'in_progress'=>['in_progress','resolved'],'resolved'=>['resolved','pending']];
   if(!in_array($status,$allowed[$t['status']],true))throw new InvalidArgumentException('Follow the workflow: Pending → Assigned → In progress → Resolved. Authority can reopen a resolved ticket.');
   if($actor['role']==='maintenance' && !in_array($status,['in_progress','resolved'],true))throw new InvalidArgumentException('Staff can start assigned work or resolve work in progress.');
   if($status==='pending')$assigned=null;
   elseif($assigned===null)throw new InvalidArgumentException('Assign a maintenance staff member before starting work.');
   if($t['status']==='resolved'&&$status==='pending'&&$actor['role']!=='authority')throw new InvalidArgumentException('Only authority may reopen a ticket.');
   executeSql($this->db,'UPDATE maintenance_tickets SET priority=?,status=?,assigned_to=?,version=version+1,updated_at=? WHERE id=?',[$priority,$status,$assigned,date('Y-m-d H:i:s'),$id]);
   $assignment=$assigned===null?'Unassigned':'Staff #'.$assigned;
   $this->event($id,$actor['user_id'],$status,'Priority: '.$priority.'. '.$assignment.'. '.$note);
  });
 }
}
