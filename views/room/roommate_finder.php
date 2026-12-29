<?php require __DIR__ . '/../templates/header.php'; ?>

<?php
$flashMsg = $_SESSION['roommate_flash'] ?? null;
unset($_SESSION['roommate_flash']);

$sleepVal  = $myPref['sleep_schedule'] ?? 'Sleep early';
$floorVal  = (int)($myPref['preferred_floor'] ?? 1);
$studyVal  = $myPref['study_environment'] ?? 'Quiet working environment';
$guestsVal = $myPref['guest_frequency'] ?? 'Almost never';
$extraVal  = $myPref['extra_notes'] ?? '';
?>

<div style="max-width: 820px; margin: 28px auto; padding: 0 16px;">
    <!-- Main Outer White Card (Matches Daily Meal Opt-In/Out Layout) -->
    <div style="background: #ffffff; border-radius: 28px; padding: 34px 36px; box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);">

        <!-- Title & Subtitle -->
        <h1 style="margin: 0 0 6px 0; font-size: 1.85rem; font-weight: 800; color: #0077c8;">
            Roommate Finder
        </h1>
        <p style="margin: 0 0 16px 0; font-size: 0.98rem; color: #334155;">
            Answer 4 quick lifestyle questions to match with compatible roommates (<strong>2/4 or more</strong> matching answers).
        </p>

        <!-- Blue Info Pill Badge -->
        <div style="display: inline-flex; align-items: center; gap: 8px; background: #e0f0fb; color: #006bb3; padding: 8px 16px; border-radius: 12px; font-weight: 700; font-size: 0.88rem; margin-bottom: 24px;">
            <i class="fa-solid fa-user-group"></i>
            <span>Double Room Allocation: Unlocked when both students accept &amp; Warden approves</span>
        </div>

        <!-- Notifications Banner (Incoming Requests, Warden Review Status & Room Allocation) -->
        <?php if (!empty($notifications)): ?>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 20px; padding: 20px 22px; margin-bottom: 24px;">
                <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a; margin-bottom: 12px;">
                    <i class="fa-solid fa-bell" style="color: #0077c8;"></i> Roommate Pair &amp; Room Allocation Notifications
                </div>

                <?php foreach ($notifications as $notif): ?>
                    <?php
                        $isIncoming = ((int)$notif['receiver_id'] === (int)$userId);
                        $partnerName = $isIncoming
                            ? ($notif['sender_name'] ?: $notif['sender_username'])
                            : ($notif['receiver_name'] ?: $notif['receiver_username']);
                        $wardenStatus = $notif['warden_status'] ?? 'Pending';
                    ?>

                    <?php if ($notif['status'] === 'Accepted'): ?>
                        <?php if ($wardenStatus === 'Approved' && !empty($notif['allocated_room'])): ?>
                            <div style="background: #ecfdf5; border: 1px solid #6ee7b7; border-left: 5px solid #10b981; border-radius: 12px; padding: 13px 16px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                <div style="color: #065f46; font-size: 0.95rem;">
                                    <strong>🎉 You have been allocated to room <?= htmlspecialchars($notif['allocated_room']) ?>!</strong>
                                    You and <strong><?= htmlspecialchars($partnerName) ?></strong> have been placed together by the Warden.
                                </div>
                                <span style="background: #10b981; color: #fff; font-size: 0.8rem; font-weight: 700; padding: 5px 12px; border-radius: 999px;">
                                    Room <?= htmlspecialchars($notif['allocated_room']) ?> Confirmed
                                </span>
                            </div>
                        <?php elseif ($wardenStatus === 'Rejected'): ?>
                            <div style="background: #fef2f2; border: 1px solid #fecaca; border-left: 5px solid #dc2626; border-radius: 12px; padding: 12px 16px; margin-bottom: 10px; color: #991b1b; font-size: 0.92rem;">
                                Your roommate pair request with <strong><?= htmlspecialchars($partnerName) ?></strong> was not approved by the Warden.
                            </div>
                        <?php else: ?>
                            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-left: 5px solid #0284c7; border-radius: 12px; padding: 12px 16px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                <div style="color: #1e3a8a; font-size: 0.93rem;">
                                    <strong>Pair Accepted!</strong> You and <strong><?= htmlspecialchars($partnerName) ?></strong> matched — waiting for Warden room assignment.
                                </div>
                                <span style="background: #0284c7; color: #fff; font-size: 0.78rem; font-weight: 700; padding: 4px 12px; border-radius: 999px;">
                                    Pending Warden Review
                                </span>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($isIncoming && $notif['status'] === 'Pending'): ?>
                        <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 5px solid #0077c8; border-radius: 12px; padding: 12px 16px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <div style="color: #0f172a; font-size: 0.93rem;">
                                <strong><?= htmlspecialchars($partnerName) ?></strong> sent you a roommate pair request!
                            </div>
                            <form method="POST" action="index.php?action=respond_pair_request" style="display: flex; gap: 8px; margin: 0;">
                                <input type="hidden" name="pair_id" value="<?= (int)$notif['pair_id'] ?>">
                                <button type="submit" name="decision" value="Accepted"
                                        style="background: #16a34a; color: #fff; border: none; padding: 7px 14px; border-radius: 8px; font-weight: 700; font-size: 0.84rem; cursor: pointer;">
                                    Accept Pair
                                </button>
                                <button type="submit" name="decision" value="Rejected"
                                        style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 7px 14px; border-radius: 8px; font-weight: 600; font-size: 0.84rem; cursor: pointer;">
                                    Decline
                                </button>
                            </form>
                        </div>

                    <?php elseif (!$isIncoming && $notif['status'] === 'Pending'): ?>
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 11px 16px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.9rem; color: #475569;">
                                Pair request sent to <strong><?= htmlspecialchars($partnerName) ?></strong> — awaiting their response.
                            </span>
                            <span style="background: #fef3c7; color: #92400e; font-size: 0.78rem; font-weight: 700; padding: 4px 10px; border-radius: 999px;">
                                Pending
                            </span>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Inner Rounded Questionnaire Box (Matches "My Meals for Tomorrow" Box) -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 22px; padding: 26px 26px 22px 26px; margin-bottom: 28px;">
            <h2 style="margin: 0 0 4px 0; font-size: 1.25rem; font-weight: 800; color: #0f172a;">
                <i class="fa-solid fa-clipboard-question" style="color: #0077c8;"></i> My Lifestyle Questionnaire
            </h2>
            <p style="margin: 0 0 18px 0; font-size: 0.9rem; color: #475569;">
                Select your preferences below. Matching at least 2 of the 4 core questions reveals compatible roommates.
            </p>

            <form method="POST" action="index.php?action=save_roommate_prefs">

                <!-- Question 1: Sleep Schedule -->
                <div style="background: #ffffff; border: 1px solid #dbe4ee; border-radius: 14px; padding: 14px 18px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div style="font-weight: 700; font-size: 0.98rem; color: #0f172a;">1. Do you stay up late or sleep early?</div>
                        <div style="font-size: 0.82rem; color: #64748b;">Sleep routine compatibility</div>
                    </div>
                    <div style="display: flex; gap: 14px;">
                        <label style="display: flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; color: #1e293b; cursor: pointer;">
                            <input type="radio" name="sleep_schedule" value="Sleep early" <?= $sleepVal === 'Sleep early' ? 'checked' : '' ?> style="accent-color: #0077c8; width: 16px; height: 16px;">
                            Sleep early
                        </label>
                        <label style="display: flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; color: #1e293b; cursor: pointer;">
                            <input type="radio" name="sleep_schedule" value="Stay up late" <?= $sleepVal === 'Stay up late' ? 'checked' : '' ?> style="accent-color: #0077c8; width: 16px; height: 16px;">
                            Stay up late
                        </label>
                    </div>
                </div>

                <!-- Question 2: Preferred Floor -->
                <div style="background: #ffffff; border: 1px solid #dbe4ee; border-radius: 14px; padding: 14px 18px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div style="font-weight: 700; font-size: 0.98rem; color: #0f172a;">2. Which floor do you prefer living on?</div>
                        <div style="font-size: 0.82rem; color: #64748b;">Choose floor 1 to 5</div>
                    </div>
                    <div style="display: flex; gap: 12px;">
                        <?php for ($f = 1; $f <= 5; $f++): ?>
                            <label style="display: flex; align-items: center; gap: 5px; font-weight: 700; font-size: 0.9rem; color: #1e293b; cursor: pointer;">
                                <input type="radio" name="preferred_floor" value="<?= $f ?>" <?= $floorVal === $f ? 'checked' : '' ?> style="accent-color: #0077c8; width: 16px; height: 16px;">
                                <?= $f ?>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Question 3: Study Environment -->
                <div style="background: #ffffff; border: 1px solid #dbe4ee; border-radius: 14px; padding: 14px 18px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div style="font-weight: 700; font-size: 0.98rem; color: #0f172a;">3. Quiet working environment or music playing?</div>
                        <div style="font-size: 0.82rem; color: #64748b;">Study &amp; focus atmosphere</div>
                    </div>
                    <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                        <label style="display: flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; color: #1e293b; cursor: pointer;">
                            <input type="radio" name="study_environment" value="Quiet working environment" <?= $studyVal === 'Quiet working environment' ? 'checked' : '' ?> style="accent-color: #0077c8; width: 16px; height: 16px;">
                            Quiet environment
                        </label>
                        <label style="display: flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.9rem; color: #1e293b; cursor: pointer;">
                            <input type="radio" name="study_environment" value="Music playing" <?= $studyVal === 'Music playing' ? 'checked' : '' ?> style="accent-color: #0077c8; width: 16px; height: 16px;">
                            Music playing
                        </label>
                    </div>
                </div>

                <!-- Question 4: Guest Frequency -->
                <div style="background: #ffffff; border: 1px solid #dbe4ee; border-radius: 14px; padding: 14px 18px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div style="font-weight: 700; font-size: 0.98rem; color: #0f172a;">4. How often do you have guests over?</div>
                        <div style="font-size: 0.82rem; color: #64748b;">Visitor frequency in the room</div>
                    </div>
                    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <?php foreach (['Almost never', 'Moderately', 'Quite often'] as $gOpt): ?>
                            <label style="display: flex; align-items: center; gap: 5px; font-weight: 600; font-size: 0.9rem; color: #1e293b; cursor: pointer;">
                                <input type="radio" name="guest_frequency" value="<?= $gOpt ?>" <?= $guestsVal === $gOpt ? 'checked' : '' ?> style="accent-color: #0077c8; width: 16px; height: 16px;">
                                <?= $gOpt ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Question 5: Anything Extra (Optional - Not counted in 2/4 match) -->
                <div style="background: #ffffff; border: 1px solid #dbe4ee; border-radius: 14px; padding: 14px 18px; margin-bottom: 18px;">
                    <label for="extra_notes" style="display: block; font-weight: 700; font-size: 0.98rem; color: #0f172a; margin-bottom: 4px;">
                        5. Anything extra you would like to add? <span style="font-weight: 500; font-size: 0.82rem; color: #64748b;">(Optional — shown on your profile card)</span>
                    </label>
                    <input type="text" id="extra_notes" name="extra_notes" value="<?= htmlspecialchars($extraVal) ?>"
                           placeholder="e.g., CSE 3rd year, tidy desk, love football or late-night coding..."
                           style="width: 100%; padding: 10px 12px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 0.92rem; box-sizing: border-box;">
                </div>

                <!-- Full-Width Blue Submit Button (Matches "Save My Meal Selection") -->
                <button type="submit" style="width: 100%; background: #0077c8; color: #ffffff; border: none; padding: 15px; border-radius: 14px; font-size: 1.02rem; font-weight: 700; cursor: pointer; transition: background 0.15s;">
                    Save Preferences &amp; Find Compatible Roommates
                </button>

                <!-- Bottom Status Row -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 14px; flex-wrap: wrap; gap: 8px;">
                    <?php if ($flashMsg): ?>
                        <span style="color: #16a34a; font-weight: 700; font-size: 0.9rem;"><?= htmlspecialchars($flashMsg) ?></span>
                    <?php elseif ($myPref): ?>
                        <span style="color: #16a34a; font-weight: 700; font-size: 0.9rem;">✓ Preferences active and matching below.</span>
                    <?php else: ?>
                        <span style="color: #64748b; font-size: 0.88rem;">Save your answers above to unlock roommate matches.</span>
                    <?php endif; ?>

                    <a href="index.php?action=home" style="color: #0077c8; font-weight: 700; font-size: 0.9rem; text-decoration: none;">
                        &larr; Back to Dashboard
                    </a>
                </div>
            </form>
        </div>

        <!-- Compatible Roommates Results Section -->
        <div>
            <h2 style="margin: 0 0 6px 0; font-size: 1.25rem; font-weight: 800; color: #0f172a;">
                Compatible Roommates (<?= count($matches) ?> Found)
            </h2>
            <p style="margin: 0 0 16px 0; font-size: 0.9rem; color: #475569;">
                Showing students who match at least <strong>2 out of 4</strong> of your lifestyle preferences.
            </p>

            <?php if (!$myPref): ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 24px; text-align: center; color: #64748b;">
                    Complete and save the questionnaire above to see your matched roommates.
                </div>
            <?php elseif (empty($matches)): ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 24px; text-align: center; color: #64748b;">
                    No students matched 2/4 or more preferences yet. Check back soon as more students fill out their questionnaire!
                </div>
            <?php else: ?>
                <div style="display: grid; gap: 14px;">
                    <?php foreach ($matches as $m): ?>
                        <?php
                            $displayName = $m['full_name'] ?: $m['username'];
                            $rel = $m['pair_relation'];
                        ?>
                        <div style="background: #f8fafc; border: 1px solid #dbe4ee; border-radius: 18px; padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
                            <div style="flex: 1; min-width: 240px;">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                                    <strong style="font-size: 1.08rem; color: #0f172a;"><?= htmlspecialchars($displayName) ?></strong>
                                    <span style="background: #dcfce7; color: #166534; font-weight: 800; font-size: 0.78rem; padding: 3px 10px; border-radius: 999px;">
                                        <?= (int)$m['match_score'] ?>/4 Match
                                    </span>
                                </div>

                                <!-- Matched Trait Pills -->
                                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
                                    <?php foreach ($m['matched_labels'] as $label): ?>
                                        <span style="background: #e0f0fb; color: #006bb3; font-size: 0.78rem; font-weight: 700; padding: 3px 10px; border-radius: 999px;">
                                            ✓ <?= htmlspecialchars($label) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Extra Info if Provided -->
                                <?php if (!empty($m['extra_notes'])): ?>
                                    <div style="font-size: 0.86rem; color: #475569; font-style: italic;">
                                        "<?= htmlspecialchars($m['extra_notes']) ?>"
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Send Pair Request / Status Button -->
                            <div>
                                <?php if ($rel && $rel['status'] === 'Accepted'): ?>
                                    <?php if (($rel['warden_status'] ?? 'Pending') === 'Approved' && !empty($rel['allocated_room'])): ?>
                                        <span style="display: inline-block; background: #16a34a; color: #fff; font-weight: 700; font-size: 0.86rem; padding: 10px 16px; border-radius: 12px;">
                                            ✓ Room <?= htmlspecialchars($rel['allocated_room']) ?> Allocated
                                        </span>
                                    <?php else: ?>
                                        <span style="display: inline-block; background: #0284c7; color: #fff; font-weight: 700; font-size: 0.86rem; padding: 10px 16px; border-radius: 12px;">
                                            ✓ Paired (Warden Reviewing)
                                        </span>
                                    <?php endif; ?>
                                <?php elseif ($rel && $rel['status'] === 'Pending'): ?>
                                    <span style="display: inline-block; background: #fef3c7; color: #92400e; font-weight: 700; font-size: 0.86rem; padding: 10px 16px; border-radius: 12px;">
                                        Request Pending
                                    </span>
                                <?php else: ?>
                                    <form method="POST" action="index.php?action=send_pair_request" style="margin: 0;">
                                        <input type="hidden" name="receiver_id" value="<?= (int)$m['user_id'] ?>">
                                        <button type="submit" style="background: #0077c8; color: #fff; border: none; padding: 10px 18px; border-radius: 12px; font-weight: 700; font-size: 0.88rem; cursor: pointer;">
                                            Send Pair Request
                                        </button>
                                    </form>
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