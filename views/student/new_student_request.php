<div class="container">
    <div style="margin-bottom:20px;">
        <h1 style="margin:0; font-size:24px; color:#0f172a;">
            <i class="fa-solid fa-door-open" style="color:#0284c7;"></i>
            Welcome to Basha 2.0
        </h1>
        <p style="margin:4px 0 0; font-size:13px; color:#64748b;">
            Your account is active. View live hostel occupancy below and submit your room preference request for Authority approval.
        </p>
    </div>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'submitted'): ?>
        <div style="padding:12px 18px; margin-bottom:18px; border-radius:12px; background:#dcfce7; border-left:5px solid #16a34a; color:#166534; font-size:14px; font-weight:600;">
            Room request submitted! Keep checking your account and you will soon be allocated a room if there is a vacancy.
        </div>
    <?php endif; ?>

    <!-- Read-Only Live Occupancy Summary -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:14px; margin-bottom:24px;">
        <div style="background:#fff; padding:18px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06); border-top:4px solid #0284c7;">
            <div style="font-size:12px; color:#64748b; font-weight:600; text-transform:uppercase;">Registered Students</div>
            <div style="font-size:30px; font-weight:800; color:#0284c7; margin-top:4px;"><?php echo $occupancySummary['registered_students']; ?></div>
        </div>
        <div style="background:#fff; padding:18px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06); border-top:4px solid #16a34a;">
            <div style="font-size:12px; color:#64748b; font-weight:600; text-transform:uppercase;">Filled Rooms</div>
            <div style="font-size:30px; font-weight:800; color:#16a34a; margin-top:4px;"><?php echo $occupancySummary['filled_rooms']; ?></div>
        </div>
        <div style="background:#fff; padding:18px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06); border-top:4px solid #d97706;">
            <div style="font-size:12px; color:#64748b; font-weight:600; text-transform:uppercase;">Vacant Rooms</div>
            <div style="font-size:30px; font-weight:800; color:#d97706; margin-top:4px;"><?php echo $occupancySummary['vacant_rooms']; ?></div>
        </div>
    </div>

    <!-- New Student Room Request Form -->
    <div style="background:#fff; padding:22px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06); margin-bottom:24px;">
        <h3 style="margin:0 0 14px; font-size:16px; color:#0f172a;">Request a Room</h3>
        <form method="POST" action="index.php?action=new_student_request" style="display:flex; flex-direction:column; gap:14px;">
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:12px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:700; margin-bottom:5px;">1st Preferred Floor</label>
                    <select name="floor1" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?php echo $i; ?>">Floor <?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:700; margin-bottom:5px;">2nd Preferred Floor</label>
                    <select name="floor2" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $i === 2 ? 'selected' : ''; ?>>Floor <?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:700; margin-bottom:5px;">3rd Preferred Floor</label>
                    <select name="floor3" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $i === 3 ? 'selected' : ''; ?>>Floor <?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <div>
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:5px;">Additional Request (Optional)</label>
                <textarea name="reason" rows="3" placeholder="e.g., I want to stay with female/male only, quiet room, near stairs..." style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:10px; font-family:inherit;"></textarea>
            </div>

            <button type="submit" style="padding:11px; border:none; border-radius:10px; background:#0b7bb5; color:#fff; font-weight:700; font-size:14px; cursor:pointer;">
                Submit Room Request &rarr;
            </button>
        </form>
    </div>

    <!-- Submitted Requests Status -->
    <?php if (!empty($myRequests)): ?>
        <div style="background:#fff; padding:20px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06);">
            <h3 style="margin:0 0 12px; font-size:15px; color:#0f172a;">Your Submitted Requests</h3>
            <?php foreach ($myRequests as $req): ?>
                <div style="padding:12px; background:#f8fafc; border-radius:10px; margin-bottom:8px; font-size:13px;">
                    <strong>Floors:</strong> <?php echo (int)$req['preferred_floor_1']; ?>, <?php echo (int)$req['preferred_floor_2']; ?>, <?php echo (int)$req['preferred_floor_3']; ?>
                    &nbsp;|&nbsp; <strong>Status:</strong> <?php echo htmlspecialchars(ucfirst($req['status'])); ?>
                    <?php if (!empty($req['reason'])): ?>
                        <div style="color:#475569; margin-top:4px;"><strong>Note:</strong> <?php echo htmlspecialchars($req['reason']); ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>