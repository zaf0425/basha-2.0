<main class="container feature-page">
    <div class="page-heading">
        <div><h1>Notice board</h1><p class="muted"><?= $actor['role'] === 'authority' ? 'Publish announcements and manage targeted notices.' : 'Announcements from hostel authority and your relevant wardens.' ?></p></div>
        <div class="actions">
            <?php if ($actor['role'] === 'authority'): ?><a class="btn secondary" href="index.php?action=notice_audiences">Audience settings</a><?php endif; ?>
            <a class="btn secondary" href="index.php?action=home">Dashboard</a>
        </div>
    </div>
    <?php if ($actor['role'] === 'authority'): ?>
    <section class="panel" id="publish">
        <h2>Publish an announcement</h2>
        <form class="form-grid" method="post" action="index.php?action=notice_action">
            <?= csrfField() ?><input type="hidden" name="operation" value="publish">
            <label class="full">Title<input name="title" maxlength="150" required></label>
            <label class="full">Announcement<textarea name="body" maxlength="5000" required></textarea></label>
            <label>Target block (optional)<input name="target_block" maxlength="30" placeholder="All blocks"></label>
            <label>Target floor<select name="target_floor"><option value="">All floors</option>
                <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>">Floor <?= $i ?></option><?php endfor; ?>
            </select></label>
            <label>Target study year<select name="target_year"><option value="">All years</option>
                <?php for ($i = 1; $i <= 6; $i++): ?><option value="<?= $i ?>">Year <?= $i ?></option><?php endfor; ?>
            </select></label>
            <div class="full"><p class="hint">Leave every audience field blank for a global announcement. When multiple targets are specified, students must match all of them.</p><button class="btn">Publish notice</button></div>
        </form>
    </section>
    <?php elseif ($actor['role'] === 'warden'): require __DIR__ . '/../warden/floor_notices.php'; ?>
    <?php elseif ($actor['role'] === 'student'): ?>
        <section class="panel"><div class="status-strip"><strong>Your audience</strong>
            <span class="badge"><?= $scope['floor'] === null ? 'Floor not assigned' : 'Floor ' . (int)$scope['floor'] ?></span>
            <span class="badge"><?= $scope['block'] === null ? 'Block not set' : 'Block ' . h($scope['block']) ?></span>
            <span class="badge"><?= $scope['year'] === null ? 'Year not set' : 'Year ' . (int)$scope['year'] ?></span>
        </div><p class="hint">Missing block or year? Ask authority to update your notice audience profile.</p></section>
    <?php endif; ?>
    <section class="panel">
        <h2>Current announcements</h2>
        <?php if (!$notices): ?><p class="empty">No announcements for this audience yet.</p><?php endif; ?>
        <?php foreach ($notices as $notice): ?>
        <article style="border-bottom:1px solid #e2e8f0;padding:18px 0;overflow-wrap:anywhere">
            <div class="status-strip">
                <span class="badge"><?= h(Notice::audienceLabel($notice)) ?></span>
                <span class="muted"><?= h($notice['created_at']) ?> · <?= h($notice['author_name'] ?? 'Former user') ?></span>
            </div>
            <h2 style="margin-bottom:8px"><?= h($notice['title']) ?></h2>
            <p class="preserve"><?= h($notice['body']) ?></p>
            <?php if ($actor['role'] === 'authority' || ($actor['role'] === 'warden' && (int)$notice['author_id'] === (int)$actor['user_id'])): ?>
                <form style="margin-top:14px" method="post" action="index.php?action=notice_action">
                    <?= csrfField() ?><input type="hidden" name="operation" value="archive"><input type="hidden" name="id" value="<?= (int)$notice['id'] ?>">
                    <button class="btn secondary">Archive notice</button>
                </form>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </section>
</main>
