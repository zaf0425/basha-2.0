<?php
require_once __DIR__.'/../models/maintenance.php';
class maintenancecontroller {
 public function handle($action){
  $db=(new Database())->getConnection();$actor=featureUser($db,['student','authority','warden','maintenance']);$model=new maintenance($db);
  if($action==='maintenance_action'){
   requirePost();$id=null;
   try{
    if(($_POST['operation']??'')==='create'){$id=$model->create($_POST,$actor);flash('success','Your complaint was submitted. Authority will set its priority and assign staff.');}
    elseif(($_POST['operation']??'')==='update'){$id=positiveId($_POST['ticket_id']??0);$model->update($id,$_POST,$actor);flash('success','Ticket progress updated.');}
    else throw new InvalidArgumentException('Unknown action.');
   }catch(InvalidArgumentException $e){flash('error',$e->getMessage());}
   catch(PDOException $e){error_log($e->getMessage());flash('error','The ticket could not be saved. Please retry.');}
   redirectFeature('maintenance',$id);
  }
  try{
   if($action==='maintenance_status'){
    $ticket=$model->get(positiveId($_GET['id']??0),$actor);
    header('Content-Type: application/json');header('Cache-Control: no-store');
    echo json_encode(['status'=>$ticket['status'],'priority'=>$ticket['priority'],'staff_name'=>$ticket['staff_name'],'updated_at'=>$ticket['updated_at'],'version'=>(int)$ticket['version'],'events'=>$ticket['events']]);return;
   }
   if(!empty($_GET['id'])){
    $ticket=$model->get(positiveId($_GET['id']),$actor);
    $staff=$actor['role']==='authority'?queryRows($db,"SELECT user_id,name FROM users WHERE role='maintenance' ORDER BY name"):[];
    renderFeature('maintenance/detail',compact('actor','ticket','staff'));
   }else{
    $filter=(string)($_GET['status']??'');$tickets=$model->listing($actor,$filter);
    renderFeature('maintenance/index',compact('actor','tickets','filter'));
   }
  }catch(InvalidArgumentException $e){
   http_response_code(404);
   if($action==='maintenance_status'){header('Content-Type: application/json');echo json_encode(['error'=>'Ticket not found or access denied.']);return;}
   renderFeature('error',['message'=>$e->getMessage()]);
  }
 }
}
