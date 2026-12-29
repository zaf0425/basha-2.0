<main class="container feature-page">
    <div class="page-heading">
        <div><h1><?= h($task['title']) ?></h1><p class="muted"><?= h(hostelLabel($task['category'])) ?> · <?= h($task['location']) ?></p></div>
        <a class="btn secondary" href="index.php?action=staff_tasks">All tasks</a>
    </div>
    <section class="panel">
        <div class="status-strip"><span class="badge <?= h($task['status']) ?>"><?= h(hostelLabel($task['status'])) ?></span><span>Task #<?= (int)$task['id'] ?></span></div>
        <div class="grid-two">
            <div><strong>Scheduled start</strong><p><?= h($task['starts_at']) ?></p></div>
            <div><strong>Scheduled end</strong><p><?= h($task['ends_at']) ?></p></div>
            <div><strong>Assigned staff</strong><p><?= h($task['staff_name'] ?? 'Unassigned') ?></p></div>
            <div><strong>Scheduled by</strong><p><?= h($task['creator_name'] ?? 'Former user') ?></p></div>
        </div>
        <h2 style="margin-top:18px">Instructions</h2><p class="preserve"><?= h($task['description']) ?></p>
    </section>
    <?php if ($actor['role'] === 'authority' && in_array($task['status'], ['pending', 'assigned'], true)): ?>
    <section class="panel">
        <h2>Change schedule or assignment</h2>
        <form class="form-grid" method="post" action="index.php?action=staff_tasks_action">
            <?= csrfField() ?><input type="hidden" name="operation" value="reschedule">
            <input type="hidden" name="id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="version" value="<?= (int)$task['version'] ?>">
            <label>Start<input type="datetime-local" name="starts_at" required value="<?= h(str_replace(' ', 'T', substr($task['starts_at'], 0, 16))) ?>"></label>
            <label>End<input type="datetime-local" name="ends_at" required value="<?= h(str_replace(' ', 'T', substr($task['ends_at'], 0, 16))) ?>"></label>
            <label class="full">Assigned staff<select name="assigned_to"><option value="">Unassigned</option>
                <?php foreach ($staff as $member): ?><option value="<?= (int)$member['user_id'] ?>" <?= (int)$member['user_id'] === (int)$task['assigned_to'] ? 'selected' : '' ?>><?= h($member['name']) ?></option><?php endforeach; ?>
            </select></label>
            <label class="full">Reason<textarea name="note" maxlength="1000" required></textarea></label>
            <div class="full"><button class="btn">Save schedule</button></div>
        </form>
    </section>
    <?php endif; ?>
    <?php if ($actor['role'] === 'maintenance' && in_array($task['status'], ['assigned', 'in_progress'], true)): ?>
    <section class="panel">
        <h2><?= $task['status'] === 'assigned' ? 'Start work' : 'Update progress' ?></h2>
        <form class="form-grid" method="post" action="index.php?action=staff_tasks_action" enctype="multipart/form-data">
            <?= csrfField() ?><input type="hidden" name="operation" value="progress">
            <input type="hidden" name="id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="version" value="<?= (int)$task['version'] ?>">
            <label>Status<select name="status"><option value="in_progress">In progress</option>
                <?php if ($task['status'] === 'in_progress'): ?><option value="resolved">Resolved</option><?php endif; ?>
            </select></label>
            <?php if ($task['status'] === 'in_progress'): ?><label>Completion photo (required when resolved)<input type="file" name="proof" accept="image/jpeg,image/png,image/webp"><span class="hint">Maximum 2 MB. Show the completed work, not people or identity documents.</span></label><?php endif; ?>
            <label class="full">Progress / completion note<textarea name="note" maxlength="2000" required></textarea></label>
            <div class="full"><button class="btn">Save progress</button></div>
        </form>
    </section>
    <?php endif; ?>
    <?php if ($task['status'] === 'resolved'): ?>
    <section class="panel"><h2>Completion proof</h2>
        <a href="index.php?action=staff_task_proof&amp;id=<?= (int)$task['id'] ?>" target="_blank" rel="noopener">
            <img style="display:block;max-width:100%;max-height:420px;border-radius:12px;object-fit:contain" src="index.php?action=staff_task_proof&amp;id=<?= (int)$task['id'] ?>" alt="Photograph of completed work">
        </a>
    </section>
    <?php endif; ?>
    <section class="panel"><h2>Task activity</h2>
        <ol class="timeline"><?php foreach ($history as $event): ?><li>
            <time><?= h($event['created_at']) ?> · <?= h($event['actor_name'] ?? 'Former user') ?></time>
            <p><strong><?= h(hostelLabel($event['status'])) ?></strong></p><p class="preserve"><?= h($event['note']) ?></p>
        </li><?php endforeach; ?></ol>
    </section>
</main>
