<?php
require_once __DIR__.'/../models/bill.php';
class billingcontroller {
 public function handle($action){
  $db=(new Database())->getConnection();$actor=featureUser($db,['student','authority']);$model=new bill($db);
  if($action==='billing_action'){
   requirePost();$id=null;
   try{
    $operation=$_POST['operation']??'';
    if($operation==='create'){$id=$model->create($_POST,$actor);$message='Invoice created. The due-date email is queued.';}
    else{
     $id=positiveId($_POST['invoice_id']??0);$model->accessible($id,$actor);
     switch($operation){
      case 'payment':$model->submitPayment($id,$_POST,$actor);$message='Payment submitted for authority verification. Your balance changes only after verification.';break;
      case 'review_payment':$model->reviewPayment($id,$_POST['payment_id']??0,$_POST['decision']??'',$_POST['note']??'',$actor);$message='Payment review saved.';break;
      case 'extension':$model->requestExtension($id,$_POST['until']??'',$_POST['reason']??'',$actor);$message='Extension request sent to authority. Fines pause only after approval.';break;
      case 'review_extension':$model->reviewExtension($id,$_POST['extension_id']??0,$_POST['decision']??'',$_POST['note']??'',$actor);$message='Extension review saved.';break;
      default:throw new InvalidArgumentException('Unknown action.');
     }
    }
    flash('success',$message);
   }catch(InvalidArgumentException $e){flash('error',$e->getMessage());}
   catch(PDOException $e){error_log($e->getMessage());flash('error','The change could not be saved. Check for a duplicate invoice/reference and retry.');}
   redirectFeature('billing',$id);
  }
  try{
   if(!empty($_GET['id'])){
    $invoice=$model->accessible(positiveId($_GET['id']),$actor);
    $mail=$actor['role']==='authority'?queryRows($db,'SELECT id,subject,status,attempts,last_error FROM app_mail_outbox WHERE invoice_id=? ORDER BY id DESC',[$invoice['id']]):[];
    renderFeature('billing/detail',compact('actor','invoice','mail'));
   }else{
    $invoices=$model->listing($actor);
    $students=$actor['role']==='authority'?queryRows($db,"SELECT user_id,name FROM users WHERE role='student' ORDER BY name"):[];
    renderFeature('billing/index',compact('actor','invoices','students'));
   }
  }catch(InvalidArgumentException $e){http_response_code(404);renderFeature('error',['message'=>$e->getMessage()]);}
 }
}
