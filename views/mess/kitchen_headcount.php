<?php require_once 'views/templates/header.php'; ?>

<div class="container">
    <div class="content-box">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
            <div>
                <h1 style="font-size: 24px; color: #0284c7;">Daily Meal Headcount & Kitchen Plan</h1>
                <p style="color: #4b5563; font-size: 14px;">
                    Preparation Schedule for: <strong><?php echo $cutoff['tomorrow_formatted']; ?></strong>
                </p>
            </div>
            <span style="font-size: 13px; color: #6b7280;">Current Time: <strong><?php echo $cutoff['current_time']; ?></strong></span>
        </div>

        <!-- Post-10:00 PM Kitchen Notification Banner -->
        <?php if ($cutoff['is_locked']): ?>
            <div style="padding: 16px 20px; margin-bottom: 24px; border-radius: 14px; background: #dcfce7; border-left: 6px solid #16a34a; color: #14532d;">
                <strong><i class="fa-solid fa-bell"></i> FINAL KITCHEN NOTIFICATION (10:00 PM Cutoff Reached):</strong>
                Student opt-in/out and guest bookings for tomorrow are now locked. Prepare portions using the finalized totals below.
            </div>
        <?php else: ?>
            <div style="padding: 16px 20px; margin-bottom: 24px; border-radius: 14px; background: #fef3c7; border-left: 6px solid #d97706; color: #78350f;">
                <strong><i class="fa-solid fa-hourglass-half"></i> LIVE PREVIEW (Before 10:00 PM Cutoff):</strong>
                Students can still update their choices until 10:00 PM tonight. 
                (<strong><?php echo $headcount['submitted_count']; ?></strong> of <strong><?php echo $headcount['total_students']; ?></strong> students have confirmed so far).
            </div>
        <?php endif; ?>

        <!-- 1. Total Portions to Cook Summary Table -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 32px; font-size: 14px;">
            <thead>
                <tr style="background: #f1f5f9; text-align: left; border-bottom: 2px solid #cbd5e1;">
                    <th style="padding: 12px 16px;">Meal Type</th>
                    <th style="padding: 12px 16px;">Confirmed Students</th>
                    <th style="padding: 12px 16px;">Expected Guests</th>
                    <th style="padding: 12px 16px; color: #0284c7;">Total Portions to Cook</th>
                </tr>
            </thead>
            <tbody>
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 12px 16px; font-weight: 600;">Breakfast</td>
                    <td style="padding: 12px 16px;"><?php echo $headcount['stu_breakfast']; ?></td>
                    <td style="padding: 12px 16px;"><?php echo $headcount['guest_breakfast']; ?></td>
                    <td style="padding: 12px 16px; font-weight: 700; font-size: 16px; color: #0284c7;"><?php echo $headcount['final_breakfast']; ?></td>
                </tr>
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 12px 16px; font-weight: 600;">Lunch</td>
                    <td style="padding: 12px 16px;"><?php echo $headcount['stu_lunch']; ?></td>
                    <td style="padding: 12px 16px;"><?php echo $headcount['guest_lunch']; ?></td>
                    <td style="padding: 12px 16px; font-weight: 700; font-size: 16px; color: #0284c7;"><?php echo $headcount['final_lunch']; ?></td>
                </tr>
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 12px 16px; font-weight: 600;">Evening Snack</td>
                    <td style="padding: 12px 16px;"><?php echo $headcount['stu_snack']; ?></td>
                    <td style="padding: 12px 16px;"><?php echo $headcount['guest_snack']; ?></td>
                    <td style="padding: 12px 16px; font-weight: 700; font-size: 16px; color: #0284c7;"><?php echo $headcount['final_snack']; ?></td>
                </tr>
                <tr>
                    <td style="padding: 12px 16px; font-weight: 600;">Dinner</td>
                    <td style="padding: 12px 16px;"><?php echo $headcount['stu_dinner']; ?></td>
                    <td style="padding: 12px 16px;"><?php echo $headcount['guest_dinner']; ?></td>
                    <td style="padding: 12px 16px; font-weight: 700; font-size: 16px; color: #0284c7;"><?php echo $headcount['final_dinner']; ?></td>
                </tr>
            </tbody>
        </table>

        <!-- 2. Student Meal Selection Breakdown -->
        <h2 style="font-size: 18px; margin-bottom: 12px; color: #111827;">
            Student Meal Selection Breakdown (<?php echo $headcount['submitted_count']; ?> of <?php echo $headcount['total_students']; ?> Confirmed)
        </h2>
        <?php if (empty($studentList)): ?>
            <p style="color: #6b7280; font-size: 14px; margin-bottom: 28px;">No students found in the system.</p>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 32px; font-size: 14px;">
                <thead>
                    <tr style="background: #f8fafc; text-align: left; border-bottom: 1px solid #cbd5e1;">
                        <th style="padding: 10px 14px;">Student Name</th>
                        <th style="padding: 10px 14px;">Status</th>
                        <th style="padding: 10px 14px;">Selected Meals</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($studentList as $s): ?>
                        <?php
                        $hasSubmitted = !is_null($s['pref_id']);
                        $meals = [];
                        if ($hasSubmitted) {
                            if ($s['breakfast']) $meals[] = 'Breakfast';
                            if ($s['lunch']) $meals[] = 'Lunch';
                            if ($s['snack']) $meals[] = 'Snack';
                            if ($s['dinner']) $meals[] = 'Dinner';
                        }
                        ?>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 10px 14px; font-weight: 600;"><?php echo htmlspecialchars($s['student_name']); ?></td>
                            <td style="padding: 10px 14px;">
                                <?php if ($hasSubmitted): ?>
                                    <span style="padding: 3px 10px; border-radius: 999px; background: #dcfce7; color: #166534; font-weight: 600; font-size: 12px;">Confirmed</span>
                                <?php else: ?>
                                    <span style="padding: 3px 10px; border-radius: 999px; background: #fef3c7; color: #92400e; font-weight: 600; font-size: 12px;">Not Submitted</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 10px 14px; font-weight: 600; color: <?php echo !$hasSubmitted ? '#9ca3af' : (empty($meals) ? '#dc2626' : '#0284c7'); ?>;">
                                <?php
                                if (!$hasSubmitted) {
                                    echo '—';
                                } elseif (empty($meals)) {
                                    echo 'Opted Out (No Meals)';
                                } else {
                                    echo implode(', ', $meals);
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- 3. Expected Guest Meal Breakdown -->
        <h2 style="font-size: 18px; margin-bottom: 12px; color: #111827;">Expected Guest Meal Breakdown (<?php echo count($guestList); ?> Guests)</h2>
        <?php if (empty($guestList)): ?>
            <p style="color: #6b7280; font-size: 14px;">No guest meals booked for tomorrow.</p>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead>
                    <tr style="background: #f8fafc; text-align: left; border-bottom: 1px solid #cbd5e1;">
                        <th style="padding: 10px 14px;">Guest Name</th>
                        <th style="padding: 10px 14px;">Invited By (Student)</th>
                        <th style="padding: 10px 14px;">Booked Meals</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($guestList as $g): ?>
                        <?php
                        $m = [];
                        if ($g['breakfast']) $m[] = 'Breakfast';
                        if ($g['lunch']) $m[] = 'Lunch';
                        if ($g['snack']) $m[] = 'Snack';
                        if ($g['dinner']) $m[] = 'Dinner';
                        ?>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 10px 14px; font-weight: 600;"><?php echo htmlspecialchars($g['guest_name']); ?></td>
                            <td style="padding: 10px 14px;"><?php echo htmlspecialchars($g['student_name']); ?></td>
                            <td style="padding: 10px 14px; color: #0284c7; font-weight: 600;"><?php echo implode(', ', $m); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'views/templates/footer.php'; ?>

