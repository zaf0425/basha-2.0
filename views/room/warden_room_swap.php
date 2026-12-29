<?php require __DIR__ . '/../templates/header.php'; ?>

<?php
$flash = $_SESSION['warden_swap_flash'] ?? null;
unset($_SESSION['warden_swap_flash']);

$availableRooms = array_filter($roomInventory, fn($r) => !$r['occupied']);
?>

<div style="max-width: 980px; margin: 28px auto; padding: 0 16px;">
    <div style="background: #ffffff; border-radius: 28px; padding: 34px 36px; box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);">

        <!-- Header -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
            <div>
                <h1 style="margin: 0 0 6px 0; font-size: 1.85rem; font-weight: 800; color: #0077c8;">
                    Room Swap Complaints &amp; Reallocation
                </h1>
                <p style="margin: 0; font-size: 0.96rem; color: #334155;">
                    Review student room complaints and mutually agreed roommate swap requests, then assign an available room (<strong>1A–5E</strong>) or reject.
                </p>
            </div>
            <a href="index.php?action=home" style="color: #0077c8; font-weight: 700; font-size: 0.9rem; text-decoration: none; padding-top: 6px;">
                &larr; Back to Warden Dashboard
            </a>
        </div>

        <?php if ($flash): ?>
            <div style="background: <?= $flash['ok'] ? '#ecfdf5' : '#fef2f2' ?>; border: 1px solid <?= $flash['ok'] ? '#6ee7b7' : '#fecaca' ?>; border-left: 5px solid <?= $flash['ok'] ? '#10b981' : '#dc2626' ?>; border-radius: 12px; padding: 13px 18px; margin-bottom: 20px; color: <?= $flash['ok'] ? '#065f46' : '#991b1b' ?>; font-weight: 700; font-size: 0.92rem;">
                <?= htmlspecialchars($flash['msg']) ?>
            </div>
        <?php endif; ?>

        <!-- Room Swap Requests List -->
        <h2 style="margin: 0 0 14px 0; font-size: 1.25rem; font-weight: 800; color: #0f172a;">
            Verified Room Swap Requests (<?= count($swaps) ?>)
        </h2>

        <?php if (empty($swaps)): ?>
            <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 28px; text-align: center; color: #64748b;">
                No verified room swap requests awaiting Warden review.
            </div>
        <?php else: ?>
            <div style="display: grid; gap: 16px;">
                <?php foreach ($swaps as $sw): ?>
                    <div style="background: #f8fafc; border: 1px solid #dbe4ee; border-radius: 20px; padding: 22px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #e2e8f0;">
                            <div>
                                <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a;">
                                    <?= htmlspecialchars($sw['requester_name']) ?>
                                    <?php if (!empty($sw['roommate_name'])): ?>
                                        &amp; <?= htmlspecialchars($sw['roommate_name']) ?>
                                    <?php endif; ?>
                                </span>
                                <span style="margin-left: 8px; background: #e0f0fb; color: #006bb3; font-weight: 800; font-size: 0.8rem; padding: 3px 10px; border-radius: 999px;">
                                    Current: Room <?= htmlspecialchars($sw['current_room']) ?> &rarr; Preferred: Room <?= htmlspecialchars($sw['preferred_room']) ?> (Floor <?= (int)$sw['preferred_floor'] ?>)
                                </span>
                            </div>

                            <div>
                                <?php if ($sw['warden_status'] === 'Approved'): ?>
                                    <span style="background: #16a34a; color: #fff; font-weight: 700; font-size: 0.82rem; padding: 5px 12px; border-radius: 999px;">
                                        ✓ Moved to Room <?= htmlspecialchars($sw['final_allocated_room']) ?>
                                    </span>
                                <?php elseif ($sw['warden_status'] === 'Rejected'): ?>
                                    <span style="background: #fee2e2; color: #991b1b; font-weight: 700; font-size: 0.82rem; padding: 5px 12px; border-radius: 999px;">
                                        Rejected
                                    </span>
                                <?php else: ?>
                                    <span style="background: #fef3c7; color: #92400e; font-weight: 700; font-size: 0.82rem; padding: 5px 12px; border-radius: 999px;">
                                        <?= $sw['roommate_status'] === 'Agreed' ? 'Both Roommates Agreed • Pending Review' : 'Pending Warden Review' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Student Complaint Box -->
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; margin-bottom: 14px; font-size: 0.9rem; color: #334155;">
                            <strong>Student Complaint:</strong> "<?= htmlspecialchars($sw['complaint']) ?>"
                        </div>

                        <!-- Warden Action Form -->
                        <?php if ($sw['warden_status'] === 'Pending'): ?>
                            <form method="POST" action="index.php?action=warden_decide_swap" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 14px; padding: 12px 16px;">
                                <input type="hidden" name="swap_id" value="<?= (int)$sw['swap_id'] ?>">

                                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    <label for="target_<?= (int)$sw['swap_id'] ?>" style="font-weight: 700; font-size: 0.88rem; color: #0f172a;">
                                        Move To Room:
                                    </label>
                                    <select id="target_<?= (int)$sw['swap_id'] ?>" name="target_room" style="padding: 8px 12px; border-radius: 8px; border: 1px solid #94a3b8; font-weight: 700; font-size: 0.88rem;">
                                        <?php foreach ($availableRooms as $ar): ?>
                                            <option value="<?= $ar['room_code'] ?>" <?= $ar['room_code'] === $sw['preferred_room'] ? 'selected' : '' ?>>
                                                Room <?= $ar['room_code'] ?> (Floor <?= $ar['floor'] ?> — Available)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <input type="text" name="warden_note" placeholder="Optional note to student(s)..."
                                           style="padding: 8px 12px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.86rem; min-width: 200px;">
                                </div>

                                <div style="display: flex; gap: 8px;">
                                    <button type="submit" name="decision" value="Approved"
                                            style="background: #16a34a; color: #fff; border: none; padding: 9px 16px; border-radius: 10px; font-weight: 700; font-size: 0.86rem; cursor: pointer;">
                                        Accept &amp; Move Room
                                    </button>
                                    <button type="submit" name="decision" value="Rejected"
                                            style="background: #fee2e2; color: #b91c1c; border: none; padding: 9px 14px; border-radius: 10px; font-weight: 700; font-size: 0.86rem; cursor: pointer;">
                                        Reject Offer
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>