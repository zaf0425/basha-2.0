<main class="container feature-page">
    <div class="page-heading">
        <div><h1>Lost &amp; found</h1><p class="muted">Report missing items, post recovered belongings and track verified ownership claims.</p></div>
        <a class="btn secondary" href="index.php?action=home">Dashboard</a>
    </div>
    <?php if ($actor['role'] === 'student'): ?>
    <section class="panel">
        <details><summary>Report a lost item</summary>
            <form class="form-grid" method="post" action="index.php?action=lost_found_action">
                <?= csrfField() ?><input type="hidden" name="operation" value="lost">
                <label>Generic item title<input name="title" maxlength="150" placeholder="Black backpack" required></label>
                <label>Date lost<input type="date" name="lost_on" max="<?= h(date('Y-m-d')) ?>" required></label>
                <label class="full">Private description<textarea name="description" maxlength="4000" placeholder="Distinctive features, contents or last known location" required></textarea></label>
                <div class="full"><p class="hint">Only you and authority can see this description. Keep identifying details out of the public title.</p><button class="btn">Submit lost report</button></div>
            </form>
        </details>
        <details><summary>Post a found item</summary>
            <form class="form-grid" method="post" action="index.php?action=lost_found_action" enctype="multipart/form-data">
                <?= csrfField() ?><input type="hidden" name="operation" value="found">
                <label>Generic item title<input name="title" maxlength="150" required></label>
                <label>Date found<input type="date" name="found_on" max="<?= h(date('Y-m-d')) ?>" required></label>
                <label>Recovery location<input name="recovery_location" maxlength="120" placeholder="Common study room" required></label>
                <label>Photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required><span class="hint">Maximum 2 MB. Do not show faces, IDs, personal details or the answers to your questions.</span></label>
                <label class="full">Private identifying details / expected answers<textarea name="private_details" maxlength="4000" placeholder="Describe the distinguishing marks or contents that authority should check" required></textarea></label>
                <label>Ownership question 1<input name="question_one" maxlength="250" placeholder="What is inside the front pocket?" required></label>
                <label>Ownership question 2<input name="question_two" maxlength="250" placeholder="Describe a distinguishing mark." required></label>
                <div class="full"><p class="hint">Authority compares claim answers against your private details. The photo and questions are visible to board viewers; private details are not.</p><button class="btn">Post found item</button></div>
            </form>
        </details>
    </section>
    <?php endif; ?>
    <?php if ($actor['role'] === 'student' && $myClaims): ?>
        <section class="panel"><h2>My ownership claims</h2>
            <div class="table-wrap"><table><thead><tr><th>Item</th><th>Submitted</th><th>Claim</th><th>Item status</th></tr></thead>
            <tbody><?php foreach ($myClaims as $claim): ?><tr><td><a href="index.php?action=lost_found&amp;id=<?= (int)$claim['item_id'] ?>"><?= h($claim['title']) ?></a></td><td><?= h($claim['created_at']) ?></td>
                <td><span class="badge <?= h($claim['status']) ?>"><?= h(hostelLabel($claim['status'])) ?></span></td><td><?= h(hostelLabel($claim['item_status'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
        </section>
    <?php endif; ?>
    <section class="panel">
        <h2>Found items</h2>
        <?php if (!$items): ?><p class="empty">No found items have been posted yet.</p><?php endif; ?>
        <div class="grid-two">
            <?php foreach ($items as $item): ?>
                <article style="border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;min-width:0">
                    <img src="index.php?action=lost_found_photo&amp;id=<?= (int)$item['id'] ?>" alt="Found item: <?= h($item['title']) ?>" loading="lazy" style="width:100%;height:180px;object-fit:contain;background:#f1f5f9;display:block">
                    <div style="padding:16px">
                        <span class="badge <?= h($item['status']) ?>"><?= h(hostelLabel($item['status'])) ?></span>
                        <?php if (isset($item['pending_claims']) && (int)$item['pending_claims'] > 0): ?><span class="badge pending"><?= (int)$item['pending_claims'] ?> pending claim(s)</span><?php endif; ?>
                        <h2 style="margin:10px 0 6px;overflow-wrap:anywhere"><?= h($item['title']) ?></h2>
                        <p class="muted preserve"><?= h($item['recovery_location']) ?> · <?= h($item['found_on']) ?></p>
                        <a class="btn secondary" style="margin-top:12px" href="index.php?action=lost_found&amp;id=<?= (int)$item['id'] ?>">View item &amp; claims</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <h2>Open lost-item reports</h2>
        <p class="hint">Public titles and dates only. Descriptions remain hidden.</p>
        <div class="table-wrap"><table><thead><tr><th>Item</th><th>Date lost</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($lost as $report): ?><tr><td><?= h($report['title']) ?></td><td><?= h($report['lost_on']) ?></td><td><span class="badge pending">Open</span></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <?php if (!$lost): ?><p class="empty">No open lost reports.</p><?php endif; ?>
    </section>
    <?php if (in_array($actor['role'], ['student', 'authority'], true)): ?>
    <section class="panel">
        <h2><?= $actor['role'] === 'authority' ? 'Private lost reports — authority only' : 'My private lost reports' ?></h2>
        <?php if (!$privateLost): ?><p class="empty">No reports yet.</p><?php endif; ?>
        <?php foreach ($privateLost as $report): ?>
            <details style="border-bottom:1px solid #e2e8f0;padding:12px 0">
                <summary><?= h($report['title']) ?> · <?= h($report['lost_on']) ?> · <?= h(hostelLabel($report['status'])) ?><?php if ($actor['role'] === 'authority'): ?> · <?= h($report['reporter_name'] ?? 'Former user') ?><?php endif; ?></summary>
                <p class="preserve"><?= h($report['private_description']) ?></p>
                <?php if ($report['status'] === 'open'): ?><form method="post" action="index.php?action=lost_found_action" style="margin-top:12px">
                    <?= csrfField() ?><input type="hidden" name="operation" value="close_lost"><input type="hidden" name="report_id" value="<?= (int)$report['id'] ?>">
                    <button class="btn secondary">Mark recovered</button>
                </form><?php endif; ?>
            </details>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
</main>
