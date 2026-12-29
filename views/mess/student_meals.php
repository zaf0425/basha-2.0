<?php require_once 'views/templates/header.php'; ?>

<div class="container">
    <div class="content-box" style="max-width: 680px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
            <div>
                <h1 style="font-size: 24px; color: #0284c7;">Daily Meal Opt-In / Out</h1>
                <p style="color: #4b5563; font-size: 14px; margin-top: 4px;">
                    Planning meals for: <strong><?php echo $cutoff['tomorrow_formatted']; ?></strong> (Current Time: <?php echo $cutoff['current_time']; ?>)
                </p>
            </div>
            <div style="padding: 10px 16px; border-radius: 12px; font-weight: 600; font-size: 13px; background: <?php echo $cutoff['is_locked'] ? '#fee2e2' : '#e0f2fe'; ?>; color: <?php echo $cutoff['is_locked'] ? '#b91c1c' : '#0369a1'; ?>;">
                <i class="fa-solid <?php echo $cutoff['is_locked'] ? 'fa-lock' : 'fa-clock'; ?>"></i>
                <?php echo $cutoff['is_locked'] ? 'Cutoff Passed (Locked after 10:00 PM)' : 'Daily Cutoff: 10:00 PM Tonight'; ?>
            </div>
        </div>

        <!-- Status Alerts -->
        <?php if (isset($_GET['success']) && $_GET['success'] === 'pref_saved'): ?>
            <div style="padding: 12px 16px; margin-bottom: 18px; border-radius: 12px; background: #dcfce7; color: #166534; font-weight: 600;">
                Your meal preferences for tomorrow have been saved!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'cutoff_passed'): ?>
            <div style="padding: 12px 16px; margin-bottom: 18px; border-radius: 12px; background: #fee2e2; color: #991b1b; font-weight: 600;">
                Action blocked: The 10:00 PM cutoff has passed. Final counts have been sent to the kitchen.
            </div>
        <?php endif; ?>

        <!-- Student Personal Meal Selection Card -->
        <div style="border: 1px solid #e5e7eb; border-radius: 18px; padding: 24px; background: #f8fafc;">
            <h2 style="font-size: 18px; margin-bottom: 8px; color: #111827;">
                <i class="fa-solid fa-utensils" style="color: #0284c7; margin-right: 6px;"></i> My Meals for Tomorrow
            </h2>
            <p style="font-size: 13px; color: #6b7280; margin-bottom: 18px;">
                Check the meals you will eat tomorrow. Uncheck all if you are opting out completely.
            </p>

            <?php
            $bChecked = $myPref ? (bool)$myPref['breakfast'] : true;
            $lChecked = $myPref ? (bool)$myPref['lunch'] : true;
            $sChecked = $myPref ? (bool)$myPref['snack'] : true;
            $dChecked = $myPref ? (bool)$myPref['dinner'] : true;
            $disabledAttr = $cutoff['is_locked'] ? 'disabled' : '';
            ?>

            <form action="index.php?action=save_meal_pref" method="POST">
                <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">
                    <label style="display: flex; align-items: center; gap: 10px; padding: 14px; background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; cursor: pointer;">
                        <input type="checkbox" name="breakfast" <?php echo $bChecked ? 'checked' : ''; ?> <?php echo $disabledAttr; ?>>
                        <strong>Breakfast</strong> <span style="color: #6b7280; font-size: 12px; margin-left: auto;">7:30 AM – 9:30 AM</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 10px; padding: 14px; background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; cursor: pointer;">
                        <input type="checkbox" name="lunch" <?php echo $lChecked ? 'checked' : ''; ?> <?php echo $disabledAttr; ?>>
                        <strong>Lunch</strong> <span style="color: #6b7280; font-size: 12px; margin-left: auto;">1:00 PM – 2:30 PM</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 10px; padding: 14px; background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; cursor: pointer;">
                        <input type="checkbox" name="snack" <?php echo $sChecked ? 'checked' : ''; ?> <?php echo $disabledAttr; ?>>
                        <strong>Evening Snack</strong> <span style="color: #6b7280; font-size: 12px; margin-left: auto;">5:00 PM – 6:00 PM</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 10px; padding: 14px; background: #fff; border-radius: 10px; border: 1px solid #e2e8f0; cursor: pointer;">
                        <input type="checkbox" name="dinner" <?php echo $dChecked ? 'checked' : ''; ?> <?php echo $disabledAttr; ?>>
                        <strong>Dinner</strong> <span style="color: #6b7280; font-size: 12px; margin-left: auto;">8:30 PM – 10:00 PM</span>
                    </label>
                </div>

                <?php if (!$cutoff['is_locked']): ?>
                    <button type="submit" style="width: 100%; padding: 12px; background: #0284c7; color: #fff; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;">
                        Save My Meal Selection
                    </button>
                <?php endif; ?>
            </form>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px; flex-wrap: wrap; gap: 8px;">
                <span style="font-size: 12px; color: <?php echo $myPref ? '#16a34a' : '#d97706'; ?>; font-weight: 600;">
                    <?php echo $myPref ? '✓ Selection confirmed for tomorrow.' : '⚠ Not yet submitted for tomorrow.'; ?>
                </span>
                <a href="index.php?action=guest_meals" style="font-size: 13px; color: #0284c7; font-weight: 600; text-decoration: none;">
                    Expecting a guest? Book Guest Meals →
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'views/templates/footer.php'; ?>