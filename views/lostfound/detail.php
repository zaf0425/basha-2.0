<main class="container feature-page">
    <div class="page-heading"><div><h1><?= h($item['title']) ?></h1><p class="muted">Found on <?= h($item['found_on']) ?> · <?= h($item['recovery_location']) ?></p></div>
        <a class="btn secondary" href="index.php?action=lost_found">Back to board</a></div>
    <section class="panel">
        <div class="grid-two">
            <div><img src="index.php?action=lost_found_photo&amp;id=<?= (int)$item['id'] ?>" alt="Photo of found item" style="display:block;width:100%;max-height:320px;object-fit:contain;border-radius:12px;background:#f1f5f9"></div>
            <div><div class="status-strip"><span class="badge <?= h($item['status']) ?>"><?= h(hostelLabel($item['status'])) ?></span></div>
                <h2>Recovery location</h2><p class="preserve"><?= h($item['recovery_location']) ?></p>
                <h2 style="margin-top:16px">Ownership verification</h2><p>Claimants answer two questions. Authority reviews the answers before an item is returned.</p>
                <?php if (isset($item['private_details'])): ?><p class="hint">Questions: <?= h($item['question_one']) ?> · <?= h($item['question_two']) ?></p><?php endif; ?>
                <?php if ($item['returned_at']): ?><p class="hint">Returned: <?= h($item['returned_at']) ?></p><?php endif; ?>
            </div>
        </div>
    </section>
    <?php if (isset($item['private_details'])): ?>
        <section class="panel"><h2>Private identifying details</h2><p class="hint">Visible only to the finder and authority.</p>
            <p class="preserve"><?= h($item['private_details']) ?></p><p class="hint">Finder: <?= h($item['finder_name'] ?? 'Former user') ?></p>
        </section>
    <?php endif; ?>
    <?php if ($actor['role'] === 'student' && $item['status'] === 'open' && (int)$item['finder_id'] !== (int)$actor['user_id'] && !$claims): ?>
        <section class="panel"><h2>Claim this item</h2>
            <form class="form-grid" method="post" action="index.php?action=lost_found_action">
                <?= csrfField() ?><input type="hidden" name="operation" value="claim"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                <label class="full"><?= h($item['question_one']) ?><textarea name="answer_one" maxlength="2000" required></textarea></label>
                <label class="full"><?= h($item['question_two']) ?><textarea name="answer_two" maxlength="2000" required></textarea></label>
                <div class="full"><p class="hint">Your answers are private and reviewed by authority. Please do not include passwords or identity numbers.</p><button class="btn">Submit ownership claim</button></div>
            </form>
        </section>
    <?php endif; ?>
    <?php if ($actor['role'] === 'authority' || ($actor['role'] === 'student' && $claims)): ?>
        <section class="panel">
            <h2><?= $actor['role'] === 'authority' ? 'Claim verification queue' : 'My claim' ?></h2>
            <?php if (!$claims): ?><p class="empty">No claims submitted yet.</p><?php endif; ?>
            <?php foreach ($claims as $claim): ?>
                <article style="border-bottom:1px solid #e2e8f0;padding:16px 0">
                    <div class="status-strip">
                        <?php if ($actor['role'] === 'authority'): ?><strong><?= h($claim['claimant_name'] ?? 'Former user') ?> · Claim #<?= (int)$claim['id'] ?></strong><?php endif; ?>
                        <span class="badge <?= h($claim['status']) ?>"><?= h(hostelLabel($claim['status'])) ?></span>
                    </div>
                    <p class="hint">Submitted <?= h($claim['created_at']) ?></p>
                    <strong><?= h($item['question_one']) ?></strong><p class="preserve"><?= h($claim['answer_one']) ?></p>
                    <strong><?= h($item['question_two']) ?></strong><p class="preserve"><?= h($claim['answer_two']) ?></p>
                    <?php if ($claim['review_note'] !== null): ?><p class="hint">Verification note</p><p class="preserve"><?= h($claim['review_note']) ?></p><?php endif; ?>
                    <?php if ($actor['role'] === 'authority' && $item['status'] === 'open' && $claim['status'] === 'pending'): ?>
                    <form class="form-grid" method="post" action="index.php?action=lost_found_action" style="margin-top:12px">
                        <?= csrfField() ?><input type="hidden" name="operation" value="review">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="claim_id" value="<?= (int)$claim['id'] ?>">
                        <label>Decision<select name="decision" required><option value="">Select decision</option><option value="approved">Approve ownership</option><option value="rejected">Reject claim</option></select></label>
                        <label class="full">Verification note<textarea name="review_note" maxlength="2000" required placeholder="Explain what was checked; do not reveal secret identifying details."></textarea></label>
                        <div class="full"><p class="hint">Approval closes claims for this item and rejects any other pending claims.</p><button class="btn">Record verification</button></div>
                    </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            <?php if ($actor['role'] === 'authority' && $item['status'] === 'claimed'): ?>
                <form method="post" action="index.php?action=lost_found_action" style="margin-top:16px">
                    <?= csrfField() ?><input type="hidden" name="operation" value="returned"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                    <p class="hint">Record this after handing the item to the verified claimant.</p>
                    <button class="btn">Mark item returned</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
