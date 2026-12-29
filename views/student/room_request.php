<div style="padding: 20px; max-width: 800px; margin: auto;">
    <h2>Features 1, 2, 3: Room Allocation, Swaps & Roommate Matching</h2>
    
    <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
        <p style="color: green; font-weight: bold;">Application submitted successfully!</p>
    <?php endif; ?>

    <!-- Student Request Status & Notifications -->
    <?php if (!empty($myRequests)): ?>
        <fieldset style="margin-bottom: 20px; padding: 15px; border: 1px solid #ccc; background: #fff;">
            <legend><h3>Your Room Request Status & Notifications</h3></legend>
            <?php foreach ($myRequests as $req): ?>
                <?php 
                    $bg = $req['status'] === 'approved' ? '#d4edda' : ($req['status'] === 'rejected' ? '#f8d7da' : '#fff3cd');
                    $color = $req['status'] === 'approved' ? '#155724' : ($req['status'] === 'rejected' ? '#721c24' : '#856404');
                ?>
                <div style="padding: 10px; margin-bottom: 8px; border-radius: 4px; background: <?php echo $bg; ?>; color: <?php echo $color; ?>;">
                    Request #<?php echo $req['request_id']; ?> (<?php echo ucfirst($req['request_type']); ?> - "<?php echo htmlspecialchars($req['reason']); ?>"): 
                    <strong><?php echo strtoupper($req['status']); ?></strong>
                </div>
            <?php endforeach; ?>
        </fieldset>
    <?php endif; ?>

    <!-- Feature 1 & 2: Floor Preference & Room Swap Request -->
    <fieldset style="margin-bottom: 20px; padding: 15px;">
        <legend><h3>1 & 2. Apply for Allocation / Room Change / Swap</h3></legend>
        <form action="index.php?action=submit_room_request" method="POST">
            <label>Request Type:</label><br>
            <select name="request_type" required>
                <option value="allocation">Initial Allocation (Floor Preference)</option>
                <option value="change">Room Change Request</option>
                <option value="swap">Room Swap Request</option>
            </select><br><br>

            <label>Top 3 Preferred Floors (1 to 5):</label><br>
            Floor 1: <input type="number" name="floor1" min="1" max="5" value="1" required>
            Floor 2: <input type="number" name="floor2" min="1" max="5" value="2" required>
            Floor 3: <input type="number" name="floor3" min="1" max="5" value="3" required><br><br>

            <label>Reason for Change / Swap:</label><br>
            <textarea name="reason" rows="3" cols="50" placeholder="Provide valid reason..."></textarea><br><br>

            <button type="submit" style="padding: 8px 15px; background: #28a745; color: white; border: none; cursor: pointer;">Submit Request</button>
        </form>
    </fieldset>

    <!-- Feature 3: Lifestyle Questionnaire Matching -->
    <fieldset style="padding: 15px;">
        <legend><h3>3. Compatible Roommates List (Lifestyle Match)</h3></legend>
        <?php if (!empty($matches)): ?>
            <ul>
                <?php foreach ($matches as $match): ?>
                    <li style="margin-bottom: 10px;">
                        <strong><?php echo htmlspecialchars($match['name']); ?></strong> 
                        (Sleep: <?php echo htmlspecialchars($match['sleep_schedule']); ?> | Study: <?php echo htmlspecialchars($match['study_habits']); ?>)
                        <button style="margin-left: 10px; background: #007bff; color: white; border: none; padding: 4px 8px; cursor: pointer;">Send Pair Request</button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No compatible roommates found matching your preferences yet.</p>
        <?php endif; ?>
    </fieldset>
</div>