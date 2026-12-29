<?php require __DIR__ . '/../templates/header.php'; ?>

<?php
$flashMsg = $_SESSION['warden_roommate_flash'] ?? null;
unset($_SESSION['warden_roommate_flash']);

$availableRooms = array_filter($roomInventory, fn($r) => !$r['occupied']);
?>

<div style="max-width: 980px; margin: 28px auto; padding: 0 16px;">
    <div style="background: #ffffff; border-radius: 28px; padding: 34px 36px; box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);">

        <!-- Header -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
            <div>
                <h1 style="margin: 0 0 6px 0; font-size: 1.85rem; font-weight: 800; color: #0077c8;">
                    Roommate Pair Review &amp; Room Allocation
                </h1>
                <p style="margin: 0; font-size: 0.96rem; color: #334155;">
                    Review matched student questionnaire answers and assign approved pairs to a double room (<strong>5 floors &times; 5 rooms: 1A–5E</strong>).
                </p>
            </div>
            <a href="index.php?action=home" style="color: #0077c8; font-weight: 700; font-size: 0.9rem; text-decoration: none; padding-top: 6px;">
                &larr; Back to Warden Dashboard
            </a>
        </div>

        <?php if ($flashMsg): ?>
            <div style="background: #ecfdf5; border: 1px solid #6ee7b7; border-left: 5px solid #10b981; border-radius: 12px; padding: 13px 18px; margin-bottom: 20px; color: #065f46; font-weight: 700; font-size: 0.92rem;">
                <?= htmlspecialchars($flashMsg) ?>
            </div>
        <?php endif; ?>

        <!-- 5-Floor Room Availability Overview (1A - 5E) -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 20px; padding: 18px 22px; margin-bottom: 26px;">
            <div style="font-weight: 800; font-size: 1rem; color: #0f172a; margin-bottom: 12px;">
                <i class="fa-solid fa-building" style="color: #0077c8;"></i> Hostel Double-Room Availability (Floors 1–5, Rooms A–E)
            </div>
            <div style="display: grid; gap: 8px;">
                <?php for ($fl = 1; $fl <= 5; $fl++): ?>
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <span style="font-weight: 700; font-size: 0.85rem; color: #475569; width: 65px;">Floor <?= $fl ?>:</span>
                        <?php foreach ($roomInventory as $rm): ?>
                            <?php if ($rm['floor'] === $fl): ?>
                                <span style="padding: 4px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 700;
                                    <?= $rm['occupied']
                                        ? 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;'
                                        : 'background: #dcfce7; color: #166534; border: 1px solid #86efac;' ?>">
                                    <?= $rm['room_code'] ?> (<?= $rm['occupied'] ? 'Occupied' : 'Available' ?>)
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Matched Student Pairs List -->
        <h2 style="margin: 0 0 14px 0; font-size: 1.25rem; font-weight: 800; color: #0f172a;">
            Matched Student Pairs (<?= count($pairs) ?>)
        </h2>

        <?php if (empty($pairs)): ?>
            <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 28px; text-align: center; color: #64748b;">
                No mutually accepted student roommate pairs waiting for review yet.
            </div>
        <?php else: ?>
            <div style="display: grid; gap: 18px;">
                <?php foreach ($pairs as $p): ?>
                    <?php
                        // Suggest first available room matching preferred floor, or first overall available room
                        $prefFloor = (int)($p['s_floor'] ?: $p['r_floor'] ?: 1);
                        $suggestedRoom = '';
                        foreach ($availableRooms as $ar) {
                            if ($ar['floor'] === $prefFloor) {
                                $suggestedRoom = $ar['room_code'];
                                break;
                            }
                        }
                        if (!$suggestedRoom && !empty($availableRooms)) {
                            $firstAvail = reset($availableRooms);
                            $suggestedRoom = $firstAvail['room_code'];
                        }
                    ?>
                    <div style="background: #f8fafc; border: 1px solid #dbe4ee; border-radius: 20px; padding: 22px;">
                        <!-- Top Pair Header -->
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
                            <div>
                                <span style="font-size: 1.12rem; font-weight: 800; color: #0f172a;">
                                    <?= htmlspecialchars($p['sender_name']) ?> &amp; <?= htmlspecialchars($p['receiver_name']) ?>
                                </span>
                                <span style="margin-left: 8px; background: #e0f0fb; color: #006bb3; font-weight: 800; font-size: 0.8rem; padding: 3px 10px; border-radius: 999px;">
                                    <?= (int)$p['match_score'] ?>/4 Preferences Matched
                                </span>
                            </div>

                            <div>
                                <?php if ($p['warden_status'] === 'Approved'): ?>
                                    <span style="background: #16a34a; color: #fff; font-weight: 700; font-size: 0.84rem; padding: 6px 14px; border-radius: 999px;">
                                        ✓ Allocated to Room <?= htmlspecialchars($p['allocated_room']) ?>
                                    </span>
                                <?php elseif ($p['warden_status'] === 'Rejected'): ?>
                                    <span style="background: #fee2e2; color: #991b1b; font-weight: 700; font-size: 0.84rem; padding: 6px 14px; border-radius: 999px;">
                                        Rejected
                                    </span>
                                <?php else: ?>
                                    <span style="background: #fef3c7; color: #92400e; font-weight: 700; font-size: 0.84rem; padding: 6px 14px; border-radius: 999px;">
                                        Awaiting Warden Approval
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Side-by-Side Questionnaire Answers Comparison -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; margin-bottom: 16px;">
                            <!-- Student 1 Answers -->
                            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 16px;">
                                <div style="font-weight: 800; color: #0077c8; margin-bottom: 8px; font-size: 0.95rem;">
                                    <?= htmlspecialchars($p['sender_name']) ?>'s Answers
                                </div>
                                <ul style="margin: 0; padding-left: 18px; font-size: 0.86rem; color: #334155; line-height: 1.65;">
                                    <li><strong>Sleep:</strong> <?= htmlspecialchars($p['s_sleep'] ?? 'N/A') ?></li>
                                    <li><strong>Preferred Floor:</strong> Floor <?= htmlspecialchars($p['s_floor'] ?? 'N/A') ?></li>
                                    <li><strong>Study Env:</strong> <?= htmlspecialchars($p['s_study'] ?? 'N/A') ?></li>
                                    <li><strong>Guests:</strong> <?= htmlspecialchars($p['s_guests'] ?? 'N/A') ?></li>
                                    <?php if (!empty($p['s_extra'])): ?>
                                        <li><strong>Extra:</strong> "<?= htmlspecialchars($p['s_extra']) ?>"</li>
                                    <?php endif; ?>
                                </ul>
                            </div>

                            <!-- Student 2 Answers -->
                            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 16px;">
                                <div style="font-weight: 800; color: #0077c8; margin-bottom: 8px; font-size: 0.95rem;">
                                    <?= htmlspecialchars($p['receiver_name']) ?>'s Answers
                                </div>
                                <ul style="margin: 0; padding-left: 18px; font-size: 0.86rem; color: #334155; line-height: 1.65;">
                                    <li><strong>Sleep:</strong> <?= htmlspecialchars($p['r_sleep'] ?? 'N/A') ?></li>
                                    <li><strong>Preferred Floor:</strong> Floor <?= htmlspecialchars($p['r_floor'] ?? 'N/A') ?></li>
                                    <li><strong>Study Env:</strong> <?= htmlspecialchars($p['r_study'] ?? 'N/A') ?></li>
                                    <li><strong>Guests:</strong> <?= htmlspecialchars($p['r_guests'] ?? 'N/A') ?></li>
                                    <?php if (!empty($p['r_extra'])): ?>
                                        <li><strong>Extra:</strong> "<?= htmlspecialchars($p['r_extra']) ?>"</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>

                        <!-- Warden Room Allocation Controls -->
                        <?php if ($p['warden_status'] === 'Pending'): ?>
                            <form method="POST" action="index.php?action=warden_allocate_room" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 14px; padding: 12px 16px;">
                                <input type="hidden" name="pair_id" value="<?= (int)$p['pair_id'] ?>">

                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <label for="room_<?= (int)$p['pair_id'] ?>" style="font-weight: 700; font-size: 0.9rem; color: #0f172a;">
                                        Assign Double Room:
                                    </label>
                                    <select id="room_<?= (int)$p['pair_id'] ?>" name="allocated_room" required style="padding: 8px 12px; border-radius: 8px; border: 1px solid #94a3b8; font-weight: 700; font-size: 0.9rem;">
                                        <?php foreach ($availableRooms as $ar): ?>
                                            <option value="<?= $ar['room_code'] ?>" <?= $ar['room_code'] === $suggestedRoom ? 'selected' : '' ?>>
                                                Room <?= $ar['room_code'] ?> (Floor <?= $ar['floor'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div style="display: flex; gap: 8px;">
                                    <button type="submit" name="decision" value="Approved"
                                            style="background: #16a34a; color: #fff; border: none; padding: 9px 18px; border-radius: 10px; font-weight: 700; font-size: 0.88rem; cursor: pointer;">
                                        Approve &amp; Allocate Room
                                    </button>
                                    <button type="submit" name="decision" value="Rejected"
                                            style="background: #fee2e2; color: #b91c1c; border: none; padding: 9px 14px; border-radius: 10px; font-weight: 700; font-size: 0.88rem; cursor: pointer;">
                                        Reject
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