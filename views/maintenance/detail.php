<main class="container feature-page"><div class="page-heading"><div><div class="eyebrow">Feature 08 · Ticket #<?=(int)$ticket['id']?></div><h1><?=h($ticket['title'])?></h1><p class="muted"><?=h($ticket['location'])?> · <?=h($ticket['category'])?> · <?=h($ticket['student_name'])?></p></div><a class="btn secondary" href="index.php?action=maintenance">All tickets</a></div>
<div class="grid-two"><section class="panel"><h2>Current progress</h2><div class="status-strip"><span id="ticket-status" class="badge <?=h($ticket['status'])?>"><?=h(str_replace('_',' ',$ticket['status']))?></span><span id="ticket-priority" class="badge <?=h($ticket['priority'])?>"><?=h($ticket['priority'])?></span></div><p>Assigned to: <strong id="ticket-staff"><?=h($ticket['staff_name']??'Not assigned')?></strong></p><p class="hint">Updated <span id="ticket-time"><?=h($ticket['updated_at'])?></span></p><p class="hint" id="live-status" aria-live="polite">Live view refreshes every 10 seconds.</p><br><p class="preserve"><?=h($ticket['description'])?></p></section>
<section class="panel"><h2>Progress history</h2><ol class="timeline" id="ticket-history"><?php foreach($ticket['events'] as $e):?><li><strong><?=h(str_replace('_',' ',$e['status']))?></strong><p class="preserve"><?=h($e['note'])?></p><time><?=h($e['created_at'])?> · <?=h($e['actor_name'])?></time></li><?php endforeach;?></ol></section></div>
<?php if(in_array($actor['role'],['authority','maintenance'],true)):?><section class="panel"><h2><?=$actor['role']==='authority'?'Prioritize and assign work':'Update repair progress'?></h2><p class="hint">Workflow: Pending → Assigned → In progress → Resolved. A progress note is required. Authority may reopen a resolved ticket.</p><br>
<form class="form-grid" method="post" action="index.php?action=maintenance_action" id="ticket-form"><?=csrfField()?><input type="hidden" name="operation" value="update"><input type="hidden" name="ticket_id" value="<?=(int)$ticket['id']?>"><input type="hidden" name="version" value="<?=(int)$ticket['version']?>">
<?php if($actor['role']==='authority'):?><label>Priority<select name="priority"><?php foreach(maintenance::PRIORITIES as $p):?><option value="<?=$p?>" <?=$ticket['priority']===$p?'selected':''?>><?=ucfirst($p)?></option><?php endforeach;?></select></label><label>Assigned maintenance staff<select name="assigned_to"><option value="">Unassigned</option><?php foreach($staff as $s):?><option value="<?=(int)$s['user_id']?>" <?=(int)$ticket['assigned_to']===(int)$s['user_id']?'selected':''?>><?=h($s['name'])?></option><?php endforeach;?></select></label><?php if(!$staff):?><p class="hint full">No maintenance accounts exist. Add a user with role maintenance using your existing account setup.</p><?php endif;?><?php endif;?>
<label>Status<select name="status"><?php $options=$actor['role']==='authority'?maintenance::STATUSES:['in_progress','resolved'];foreach($options as $s):?><option value="<?=$s?>" <?=$ticket['status']===$s?'selected':''?>><?=ucfirst(str_replace('_',' ',$s))?></option><?php endforeach;?></select></label><label class="full">Progress / resolution note<textarea name="note" maxlength="2000" placeholder="Explain assignment, work done, or resolution. Reopening needs a reason." required></textarea></label><div class="full"><button class="btn">Save update</button><p class="hint" id="form-warning"></p></div></form></section><?php endif;?>
</main>
<script>
(function(){
 const endpoint='index.php?action=maintenance_status&id=<?=(int)$ticket['id']?>';
 let version=<?=(int)$ticket['version']?>;
 async function refresh(){
  if(document.hidden)return;
  try{
   const response=await fetch(endpoint,{credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json'}});
   if(!response.ok)throw new Error('Unavailable');
   const data=await response.json();
   const status=document.getElementById('ticket-status');status.textContent=data.status.replaceAll('_',' ');status.className='badge '+data.status;
   const priority=document.getElementById('ticket-priority');priority.textContent=data.priority;priority.className='badge '+data.priority;
   document.getElementById('ticket-staff').textContent=data.staff_name||'Not assigned';document.getElementById('ticket-time').textContent=data.updated_at;
   document.getElementById('live-status').textContent='Live · checked '+new Date().toLocaleTimeString();
   if(data.version!==version){
    const list=document.getElementById('ticket-history');list.replaceChildren();
    data.events.forEach(event=>{const item=document.createElement('li');const title=document.createElement('strong');title.textContent=event.status.replaceAll('_',' ');const note=document.createElement('p');note.className='preserve';note.textContent=event.note;const time=document.createElement('time');time.textContent=event.created_at+' · '+event.actor_name;item.append(title,note,time);list.append(item);});
    const warning=document.getElementById('form-warning');if(warning)warning.textContent='This ticket changed since you opened the form. Reload before saving to avoid overwriting another update.';
    version=data.version;
   }
  }catch(error){document.getElementById('live-status').textContent='Could not refresh. Retrying in 10 seconds; reload if your session expired.';}
 }
 setInterval(refresh,10000);
})();
</script>
