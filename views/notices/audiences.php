<main class="container feature-page">
    <div class="page-heading"><div><h1>Notice audience settings</h1><p class="muted">Set student blocks and study years, and assign a floor to each warden.</p></div>
        <a class="btn secondary" href="index.php?action=notices">Notice board</a></div>
    <section class="panel">
        <p class="hint" style="margin:0 0 16px">Student floors are read from their current room, so they follow approved room changes. Block and year are optional metadata; warden floor assignment is required before publishing floor notices. Keep these values current.</p>
        <?php if (!$profiles): ?><p class="empty">No students or wardens found.</p><?php endif; ?>
        <?php foreach ($profiles as $profile): ?>
            <details style="border-bottom:1px solid #e2e8f0;padding:10px 0">
                <summary><?= h($profile['name']) ?> (<?= h($profile['role']) ?> #<?= (int)$profile['user_id'] ?>) · <?= h($profile['block_code'] ?? 'No block') ?> · <?= $profile['role'] === 'student' ? 'Year ' . h($profile['study_year'] ?? 'not set') : 'Floor ' . h($profile['warden_floor'] ?? 'not set') ?></summary>
                <form class="form-grid" method="post" action="index.php?action=notice_action">
                    <?= csrfField() ?><input type="hidden" name="operation" value="profile"><input type="hidden" name="user_id" value="<?= (int)$profile['user_id'] ?>">
                    <label>Block<input name="block_code" maxlength="30" value="<?= h($profile['block_code'] ?? '') ?>" placeholder="<?= $profile['role'] === 'warden' ? 'All blocks' : 'Not set' ?>"></label>
                    <?php if ($profile['role'] === 'student'): ?>
                    <label>Study year<select name="study_year"><option value="">Not set</option>
                        <?php for ($i = 1; $i <= 6; $i++): ?><option value="<?= $i ?>" <?= (int)$profile['study_year'] === $i ? 'selected' : '' ?>>Year <?= $i ?></option><?php endfor; ?>
                    </select></label>
                    <p class="hint full">Current room: <?= h($profile['room_number'] ?? 'Unassigned') ?> · Floor <?= h(Notice::roomFloor($profile['room_number']) ?? 'not assigned') ?></p>
                    <?php else: ?>
                    <label>Warden floor<select name="warden_floor"><option value="">Not assigned</option>
                        <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>" <?= (int)$profile['warden_floor'] === $i ? 'selected' : '' ?>>Floor <?= $i ?></option><?php endfor; ?>
                    </select></label>
                    <?php endif; ?>
                    <div class="full"><button class="btn">Save audience profile</button></div>
                </form>
            </details>
        <?php endforeach; ?>
    </section>
</main>
