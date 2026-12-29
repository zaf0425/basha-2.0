<?php require __DIR__ . '/../templates/header.php'; ?>

<?php
$flash = $_SESSION['room_swap_flash'] ?? null;
unset($_SESSION['room_swap_flash']);

$availableRooms = array_filter($roomInventory, fn($r) => !$r['occupied']);
?>

<div style="max-width: 840px; margin: 28px auto; padding: 0 16px;">
    <div style="background: #ffffff; border-radius: 28px; padding: 34px 36px; box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);">

        <!-- Title & Subtitle -->
        <h1 style="margin: 0 0 6px 0; font-size: 1.85rem; font-weight: 800; color: #0077c8;">
            Room Swap &amp; Room Complaint
        </h1>
        <p style="margin: 0 0 16px 0; font-size: 0.96rem; color: #334155;">
            Unhappy with your current room? Submit a complaint with your preferred floor and room. If you share a room, <strong>both roommates must agree</strong> before the Warden reviews it.
        </p>

        <!-- Current Room Pill -->
        <div style="display: inline-flex; align-items: center; gap: 10px; background: #e0f0fb; color: #006bb3; padding: 9px 16px; border-radius: 12px; font-weight: 700; font-size: 0.88rem; margin-bottom: 22px;">
            <i class="fa-solid fa-door-closed"></i>
            <?php if ($roomInfo): ?>
                <span>
                    Current Room: <strong><?= htmlspecialchars($roomInfo['current_room']) ?></strong>
                    <?php if (!empty($roomInfo['roommate_name'])): ?>
                        &nbsp;|&nbsp; Roommate: <strong><?= htmlspecialchars($roomInfo['roommate_name']) ?></strong> (Co-approval required)
                    <?php endif; ?>
                </span>
            <?php else: ?>
                <span>Current Room: <strong>Not yet allocated via Roommate Finder</strong></span>
            <?php endif; ?>
        </div>

        <?php if ($flash): ?>
            <div style="background: <?= $flash['ok'] ? '#ecfdf5' : '#fef2f2' ?>; border: 1px solid <?= $flash['ok'] ? '#6ee7b7' : '#fecaca' ?>; border-left: 5px solid <?= $flash['ok'] ? '#10b981' : '#dc2626' ?>; border-radius: 12px; padding: 13px 18px; margin-bottom: 20px; color: <?= $flash['ok'] ? '#065f46' : '#991b1b' ?>; font-weight: 700; font-size: 0.92rem;">
                <?= htmlspecialchars($flash['msg']) ?>
            </div>
        <?php endif; ?>

        <!-- Pending Roommate Co-Approval Prompts (If roommate initiated a swap) -->
        <?php foreach ($swapHistory as $sw): ?>
            <?php if ((int)$sw['roommate_id'] === (int)$userId && $sw['roommate_status'] === 'Pending'): ?>
                <div style="background: #fffbeb; border: 1px solid #fcd34d; border-left: 5px solid #f59e0b; border-radius: 16px; padding: 18px 20px; margin-bottom: 22px;">
                    <div style="font-weight: 800; font-size: 1rem; color: #92400e; margin-bottom: 6px;">
                        <i class="fa-solid fa-handshake"></i> Roommate Swap Agreement Needed!
                    </div>
                    <p style="margin: 0 0 10px 0; font-size: 0.92rem; color: #1e293b;">
                        Your roommate <strong><?= htmlspecialchars($sw['requester_name']) ?></strong> requested to swap from
                        <strong>Room <?= htmlspecialchars($sw['current_room']) ?></strong> to
                        <strong>Floor <?= (int)$sw['preferred_floor'] ?> — Room <?= htmlspecialchars($sw['preferred_room']) ?></strong>.
                    </p>
                    <div style="background: #ffffff; border: 1px solid #fde68a; border-radius: 10px; padding: 10px 14px; font-size: 0.88rem; color: #475569; margin-bottom: 12px;">
                        <strong>Complaint / Reason:</strong> "<?= htmlspecialchars($sw['complaint']) ?>"
                    </div>
                    <form method="POST" action="index.php?action=respond_room_swap" style="display: flex; gap: 10px; margin: 0;">
                        <input type="hidden" name="swap_id" value="<?= (int)$sw['swap_id'] ?>">
                        <button type="submit" name="decision" value="Agreed"
                                style="background: #16a34a; color: #fff; border: none; padding: 9px 18px; border-radius: 10px; font-weight: 700; font-size: 0.88rem; cursor: pointer;">
                            ✓ Agree to Swap (Send to Warden)
                        </button>
                        <button type="submit" name="decision" value="Declined"
                                style="background: #ffffff; color: #b91c1c; border: 1px solid #fca5a5; padding: 9px 16px; border-radius: 10px; font-weight: 700; font-size: 0.88rem; cursor: pointer;">
                            Decline Swap
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <!-- Submit New Room Swap Form -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 22px; padding: 24px 26px; margin-bottom: 26px;">
            <h2 style="margin: 0 0 14px 0; font-size: 1.2rem; font-weight: 800; color: #0f172a;">
                <i class="fa-solid fa-right-left" style="color: #0077c8;"></i> Request a Room Swap
            </h2>

            <form method="POST" action="index.php?action=submit_room_swap">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px;">
                    <!-- Preferred Floor -->
                    <div style="background: #ffffff; border: 1px solid #dbe4ee; border-radius: 14px; padding: 14px 16px;">
                        <label for="preferred_floor" style="display: block; font-weight: 700; font-size: 0.9rem; color: #0f172a; margin-bottom: 6px;">
                            Preferred Floor (1–5)
                        </label>
                        <select id="preferred_floor" name="preferred_floor" required style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #cbd5e1; font-weight: 700; font-size: 0.92rem;">
                            <?php for ($f = 1; $f <= 5; $f++): ?>
                                <option value="<?= $f ?>">Floor <?= $f ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <!-- Preferred Room -->
                    <div style="background: #ffffff; border: 1px solid #dbe4ee; border-radius: 14px; padding: 14px 16px;">
                        <label for="preferred_room" style="display: block; font-weight: 700; font-size: 0.9rem; color: #0f172a; margin-bottom: 6px;">
                            Preferred Room (1A–5E)
                        </label>
                        <select id="preferred_room" name="preferred_room" required style="width: 100%; padding: 9px 12px; border-radius: 8px; border: 1px solid #cbd5e1; font-weight: 700; font-size: 0.92rem;">
                            <?php foreach ($roomInventory as $rm): ?>
                                <option value="<?= $rm['room_code'] ?>">
                                    Room <?= $rm['room_code'] ?> (Floor <?= $rm['floor'] ?> — <?= $rm['occupied'] ? 'Currently Occupied' : 'Available' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Complaint / Reason -->
                <div style="background: #ffffff; border: 1px solid #dbe4ee; border-radius: 14px; padding: 14px 16px; margin-bottom: 16px;">
                    <label for="complaint" style="display: block; font-weight: 700; font-size: 0.92rem; color: #0f172a; margin-bottom: 6px;">
                        Complaint / Reason for Room Swap
                    </label>
                    <textarea id="complaint" name="complaint" rows="3" required
                              placeholder="Explain what is wrong with your current room (e.g., noisy corridor, plumbing/ventilation issue, want to move closer to study floor)..."
                              style="width: 100%; padding: 10px 12px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 0.92rem; box-sizing: border-box;"></textarea>
                </div>

                <button type="submit" style="width: 100%; background: #0077c8; color: #ffffff; border: none; padding: 14px; border-radius: 14px; font-size: 1rem; font-weight: 700; cursor: pointer;">
                    Submit Room Swap Request
                </button>
            </form>

            <div style="text-align: right; margin-top: 12px;">
                <a href="index.php?action=home" style="color: #0077c8; font-weight: 700; font-size: 0.9rem; text-decoration: none;">
                    &larr; Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Swap Request History & Live Status -->
        <div>
            <h2 style="margin: 0 0 12px 0; font-size: 1.2rem; font-weight: 800; color: #0f172a;">
                My Room Swap Requests (<?= count($swapHistory) ?>)
            </h2>

            <?php if (empty($swapHistory)): ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 22px; text-align: center; color: #64748b;">
                    No room swap requests submitted yet.
                </div>
            <?php else: ?>
                <div style="display: grid; gap: 12px;">
                    <?php foreach ($swapHistory as $sw): ?>
                        <div style="background: #f8fafc; border: 1px solid #dbe4ee; border-radius: 16px; padding: 16px 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 6px;">
                                <strong style="font-size: 1rem; color: #0f172a;">
                                    Room <?= htmlspecialchars($sw['current_room']) ?> &rarr; Preferred: Room <?= htmlspecialchars($sw['preferred_room']) ?> (Floor <?= (int)$sw['preferred_floor'] ?>)
                                </strong>

                                <?php if ($sw['warden_status'] === 'Approved'): ?>
                                    <span style="background: #16a34a; color: #fff; font-weight: 700; font-size: 0.8rem; padding: 4px 12px; border-radius: 999px;">
                                        ✓ Approved — Moved to Room <?= htmlspecialchars($sw['final_allocated_room']) ?>
                                    </span>
                                <?php elseif ($sw['warden_status'] === 'Rejected'): ?>
                                    <span style="background: #fee2e2; color: #991b1b; font-weight: 700; font-size: 0.8rem; padding: 4px 12px; border-radius: 999px;">
                                        Rejected
                                    </span>
                                <?php elseif ($sw['roommate_status'] === 'Pending'): ?>
                                    <span style="background: #fef3c7; color: #92400e; font-weight: 700; font-size: 0.8rem; padding: 4px 12px; border-radius: 999px;">
                                        Waiting for Roommate (<?= htmlspecialchars($sw['roommate_name']) ?>) to Agree
                                    </span>
                                <?php else: ?>
                                    <span style="background: #e0f0fb; color: #006bb3; font-weight: 700; font-size: 0.8rem; padding: 4px 12px; border-radius: 999px;">
                                        Pending Warden Review
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div style="font-size: 0.88rem; color: #475569;">
                                <strong>Complaint:</strong> "<?= htmlspecialchars($sw['complaint']) ?>"
                                <?php if (!empty($sw['warden_note'])): ?>
                                    <br><strong>Warden Note:</strong> <?= htmlspecialchars($sw['warden_note']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>