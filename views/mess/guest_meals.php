<?php require_once 'views/templates/header.php'; ?>

<div class="container">
    <div class="content-box" style="max-width: 720px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
            <div>
                <h1 style="font-size: 24px; color: #0284c7;">Guest Meal Booking</h1>
                <p style="color: #4b5563; font-size: 14px; margin-top: 4px;">
                    Reserving guest meals for: <strong><?php echo $cutoff['tomorrow_formatted']; ?></strong> (Current Time: <?php echo $cutoff['current_time']; ?>)
                </p>
            </div>
            <div style="padding: 10px 16px; border-radius: 12px; font-weight: 600; font-size: 13px; background: <?php echo $cutoff['is_locked'] ? '#fee2e2' : '#e0f2fe'; ?>; color: <?php echo $cutoff['is_locked'] ? '#b91c1c' : '#0369a1'; ?>;">
                <i class="fa-solid <?php echo $cutoff['is_locked'] ? 'fa-lock' : 'fa-clock'; ?>"></i>
                <?php echo $cutoff['is_locked'] ? 'Cutoff Passed (Locked after 10:00 PM)' : 'Daily Cutoff: 10:00 PM Tonight'; ?>
            </div>
        </div>

        <!-- Status Alerts -->
        <?php if (isset($_GET['success'])): ?>
            <div style="padding: 12px 16px; margin-bottom: 18px; border-radius: 12px; background: #dcfce7; color: #166534; font-weight: 600;">
                <?php
                if ($_GET['success'] === 'guest_added') echo 'Guest meal booking confirmed!';
                if ($_GET['success'] === 'guest_removed') echo 'Guest meal booking cancelled.';
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div style="padding: 12px 16px; margin-bottom: 18px; border-radius: 12px; background: #fee2e2; color: #991b1b; font-weight: 600;">
                <?php
                if ($_GET['error'] === 'cutoff_passed') echo 'Action blocked: The 10:00 PM cutoff has passed. Final counts have been sent to the kitchen.';
                if ($_GET['error'] === 'invalid_guest') echo 'Please enter a guest name and select at least one meal.';
                ?>
            </div>
        <?php endif; ?>

        <!-- Guest Booking Form & Active List -->
        <div style="border: 1px solid #e5e7eb; border-radius: 18px; padding: 24px; background: #f8fafc;">
            <h2 style="font-size: 18px; margin-bottom: 8px; color: #111827;">
                <i class="fa-solid fa-plate-wheat" style="color: #0284c7; margin-right: 6px;"></i> Expecting a Guest Tomorrow?
            </h2>
            <p style="font-size: 13px; color: #6b7280; margin-bottom: 18px;">
                Reserve meals for expected visitors before 10:00 PM so the kitchen prepares enough portions.
            </p>

            <?php if (!$cutoff['is_locked']): ?>
                <form action="index.php?action=book_guest_meal" method="POST" style="margin-bottom: 24px;">
                    <div style="margin-bottom: 14px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px;">Guest Full Name</label>
                        <input type="text" name="guest_name" placeholder="e.g., Rahim Uddin" required style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 10px;">
                    </div>

                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;">Select Meals for Guest:</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 18px;">
                        <label style="background: #fff; padding: 11px 14px; border-radius: 10px; border: 1px solid #e2e8f0; font-size: 14px; cursor: pointer;">
                            <input type="checkbox" name="g_breakfast"> Breakfast
                        </label>
                        <label style="background: #fff; padding: 11px 14px; border-radius: 10px; border: 1px solid #e2e8f0; font-size: 14px; cursor: pointer;">
                            <input type="checkbox" name="g_lunch"> Lunch
                        </label>
                        <label style="background: #fff; padding: 11px 14px; border-radius: 10px; border: 1px solid #e2e8f0; font-size: 14px; cursor: pointer;">
                            <input type="checkbox" name="g_snack"> Evening Snack
                        </label>
                        <label style="background: #fff; padding: 11px 14px; border-radius: 10px; border: 1px solid #e2e8f0; font-size: 14px; cursor: pointer;">
                            <input type="checkbox" name="g_dinner"> Dinner
                        </label>
                    </div>

                    <button type="submit" style="width: 100%; padding: 12px; background: #0284c7; color: #fff; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;">
                        + Add Guest Meal Booking
                    </button>
                </form>
            <?php endif; ?>

            <h3 style="font-size: 15px; font-weight: 700; margin-bottom: 10px; color: #374151;">Your Guest Bookings for Tomorrow:</h3>
            <?php if (empty($myGuests)): ?>
                <p style="font-size: 13px; color: #9ca3af;">No guest meals booked for tomorrow.</p>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($myGuests as $g): ?>
                        <?php
                        $meals = [];
                        if ($g['breakfast']) $meals[] = 'Breakfast';
                        if ($g['lunch']) $meals[] = 'Lunch';
                        if ($g['snack']) $meals[] = 'Snack';
                        if ($g['dinner']) $meals[] = 'Dinner';
                        ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 12px 16px; border-radius: 10px; border: 1px solid #e2e8f0; font-size: 14px;">
                            <div>
                                <strong><?php echo htmlspecialchars($g['guest_name']); ?></strong>
                                <div style="color: #0284c7; font-size: 13px; margin-top: 2px;"><?php echo implode(', ', $meals); ?></div>
                            </div>
                            <?php if (!$cutoff['is_locked']): ?>
                                <a href="index.php?action=remove_guest_meal&id=<?php echo $g['guest_booking_id']; ?>" style="color: #dc2626; font-weight: 600; text-decoration: none; font-size: 13px;">Remove</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="margin-top: 18px; text-align: right;">
                <a href="index.php?action=meal_opt_in" style="font-size: 13px; color: #0284c7; font-weight: 600; text-decoration: none;">
                    ← Back to My Daily Meal Opt-In/Out
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'views/templates/footer.php'; ?>