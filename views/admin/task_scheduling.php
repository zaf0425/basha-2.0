<main class="container feature-page">
    <div class="page-heading">
        <div><h1><?= $actor['role'] === 'maintenance' ? 'My work schedule' : 'Staff task scheduling' ?></h1>
            <p class="muted">Cleaning, repairs and scheduled hostel work. All times are Asia/Dhaka.</p></div>
        <a class="btn secondary" href="index.php?action=home">Dashboard</a>
    </div>
    <?php if ($actor['role'] === 'authority'): ?>
    <section class="panel">
        <details <?= !$tasks ? 'open' : '' ?>>
            <summary>Schedule a staff task</summary>
            <form class="form-grid" method="post" action="index.php?action=staff_tasks_action">
                <?= csrfField() ?><input type="hidden" name="operation" value="create">
                <label>Task title<input name="title" maxlength="150" required></label>
                <label>Category<select name="category"><?php foreach (StaffTask::CATEGORIES as $category): ?>
                    <option value="<?= h($category) ?>"><?= h(hostelLabel($category)) ?></option><?php endforeach; ?>
                </select></label>
                <label>Location<input name="location" maxlength="120" placeholder="Block A, floor 2" required></label>
                <label>Assign to<select name="assigned_to"><option value="">Assign later</option><?php foreach ($staff as $member): ?>
                    <option value="<?= (int)$member['user_id'] ?>"><?= h($member['name']) ?></option><?php endforeach; ?>
                </select></label>
                <label>Scheduled start<input type="datetime-local" name="starts_at" required></label>
                <label>Scheduled end<input type="datetime-local" name="ends_at" required></label>
                <label class="full">Instructions<textarea name="description" maxlength="4000" required></textarea></label>
                <div class="full"><button class="btn">Schedule task</button></div>
            </form>
        </details>
    </section>
    <?php endif; ?>
    <section class="panel">
        <div class="page-heading"><h2>Scheduled work</h2>
            <form class="actions" method="get">
                <input type="hidden" name="action" value="staff_tasks">
                <label>Status<select name="status"><option value="">All statuses</option>
                    <?php foreach (StaffTask::STATUSES as $status): ?><option value="<?= h($status) ?>" <?= $status === $filter ? 'selected' : '' ?>><?= h(hostelLabel($status)) ?></option><?php endforeach; ?>
                </select></label><button class="btn secondary">Filter</button>
            </form>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th>Task</th><th>Location</th><th>Schedule</th><th>Assigned staff</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($tasks as $task): ?><tr>
                <td><a href="index.php?action=staff_tasks&amp;id=<?= (int)$task['id'] ?>"><?= h($task['title']) ?></a><p class="hint"><?= h(hostelLabel($task['category'])) ?></p></td>
                <td><?= h($task['location']) ?></td><td><?= h($task['starts_at']) ?><br>to <?= h($task['ends_at']) ?></td>
                <td><?= h($task['staff_name'] ?? 'Unassigned') ?></td>
                <td><span class="badge <?= h($task['status']) ?>"><?= h(hostelLabel($task['status'])) ?></span></td>
            </tr><?php endforeach; ?></tbody>
        </table></div>
        <?php if (!$tasks): ?><p class="empty">No scheduled tasks match this view.</p><?php endif; ?>
    </section>
</main>
