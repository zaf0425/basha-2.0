<?php
$msg = $_GET['msg'] ?? '';
$messages = [
    'departed'   => ['bg' => '#dcfce7', 'border' => '#16a34a', 'text' => '#166534', 'body' => 'Student departed successfully. Room occupancy counts have been updated.'],
    'assigned'   => ['bg' => '#e0f2fe', 'border' => '#0284c7', 'text' => '#075985', 'body' => 'Student assigned to room successfully.'],
    'room_full'  => ['bg' => '#fee2e2', 'border' => '#dc2626', 'text' => '#991b1b', 'body' => 'Could not assign student — room is already full or invalid.'],
];
?>
<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
        <div>
            <h1 style="margin:0; font-size:24px; color:#0f172a;">
                <i class="fa-solid fa-building-circle-check" style="color:#0284c7;"></i>
                Hostel Occupancy Dashboard
            </h1>
            <p style="margin:4px 0 0; font-size:13px; color:#64748b;">
                <?php if (!empty($canDepart)): ?>
                    Manage room allocations and process student departures.
                <?php elseif (!empty($canManage)): ?>
                    Manage room allocations and view student occupancy.
                <?php else: ?>
                    Live hostel room availability and occupancy overview (read-only view).
                <?php endif; ?>
            </p>
        </div>
        <a href="index.php?action=home" style="padding:8px 16px; border-radius:10px; background:#0f172a; color:#fff; text-decoration:none; font-size:13px; font-weight:600;">
            ← Back to Home
        </a>
    </div>

    <?php if (isset($messages[$msg])): $m = $messages[$msg]; ?>
        <div style="padding:12px 18px; margin-bottom:18px; border-radius:12px; background:<?php echo $m['bg']; ?>; border-left:5px solid <?php echo $m['border']; ?>; color:<?php echo $m['text']; ?>; font-size:14px; font-weight:600;">
            <?php echo htmlspecialchars($m['body']); ?>
        </div>
    <?php endif; ?>

    <!-- Live Summary Cards -->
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
        <div style="background:#fff; padding:18px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06); border-top:4px solid #475569;">
            <div style="font-size:12px; color:#64748b; font-weight:600; text-transform:uppercase;">Total Rooms</div>
            <div style="font-size:30px; font-weight:800; color:#0f172a; margin-top:4px;"><?php echo $occupancySummary['total_rooms']; ?></div>
        </div>
    </div>

    <?php if (!empty($canManage)): ?>
        <!-- Action Form: Assign Student (Authority & Warden ONLY) -->
        <div style="margin-bottom:24px;">
            <div style="background:#fff; padding:18px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06);">
                <h3 style="margin:0 0 12px; font-size:15px; color:#0f172a;"><i class="fa-solid fa-user-plus" style="color:#0284c7;"></i> Assign Student to Room</h3>
                <form method="POST" action="index.php?action=assign_student_room" style="display:flex; flex-direction:column; gap:10px;">
                    <select name="user_id" required style="padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px; font-size:13px;">
                        <option value="">-- Select Unassigned Student --</option>
                        <?php foreach ($unassignedStudents as $us): ?>
                            <option value="<?php echo $us['user_id']; ?>">
                                <?php echo htmlspecialchars($us['name'] . ' (' . $us['email'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="room_number" required style="padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px; font-size:13px;">
                        <option value="">-- Select Available Room --</option>
                        <?php foreach ($rooms as $r): ?>
                            <?php if ($r['status'] === 'available'): ?>
                                <option value="<?php echo htmlspecialchars($r['room_number']); ?>">
                                    Room <?php echo htmlspecialchars($r['room_number']); ?> (<?php echo $r['occupied']; ?>/<?php echo $r['capacity']; ?> occupied)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" style="padding:10px; border:none; border-radius:10px; background:#0284c7; color:#fff; font-weight:700; cursor:pointer;">
                        Assign Student
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($canDepart) && !empty($requests)): ?>
        <!-- New Student Room Requests (Authority ONLY) -->
        <div style="background:#fff; padding:20px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06); margin-bottom:24px; overflow-x:auto;">
            <h3 style="margin:0 0 14px; font-size:16px; color:#0f172a;">New Student Room Requests (Authority Only)</h3>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="background:#f8fafc; text-align:left; border-bottom:2px solid #e2e8f0;">
                        <th style="padding:10px;">Student</th>
                        <th style="padding:10px;">Preferred Floors</th>
                        <th style="padding:10px;">Additional Request</th>
                        <th style="padding:10px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <td style="padding:10px; font-weight:700;"><?php echo htmlspecialchars($req['student_name']); ?></td>
                            <td style="padding:10px;">Floor <?php echo (int)$req['preferred_floor_1']; ?>, <?php echo (int)$req['preferred_floor_2']; ?>, <?php echo (int)$req['preferred_floor_3']; ?></td>
                            <td style="padding:10px;"><?php echo htmlspecialchars($req['reason'] ?: '—'); ?></td>
                            <td style="padding:10px;"><?php echo htmlspecialchars(ucfirst($req['status'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Rooms & Occupants Table -->
    <div style="background:#fff; padding:20px; border-radius:16px; box-shadow:0 4px 12px rgba(15,23,42,0.06); overflow-x:auto;">
        <h3 style="margin:0 0 14px; font-size:16px; color:#0f172a;">Rooms &amp; Current Occupants</h3>
        <?php if (empty($rooms)): ?>
            <p style="color:#64748b; font-size:14px;">No rooms found yet.</p>
        <?php else: ?>
            <table style="width:100%; border-collapse:collapse; font-size:14px;">
                <thead>
                    <tr style="background:#f8fafc; text-align:left; border-bottom:2px solid #e2e8f0;">
                        <th style="padding:10px 12px;">Room</th>
                        <th style="padding:10px 12px;">Capacity</th>
                        <th style="padding:10px 12px;">Occupied</th>
                        <th style="padding:10px 12px;">Status</th>
                        <th style="padding:10px 12px;">
                            <?php echo !empty($canDepart) ? 'Students (Click Depart to Check Out)' : 'Students'; ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $r): ?>
                        <tr style="border-bottom:1px solid #e2e8f0;">
                            <td style="padding:12px; font-weight:700; color:#0f172a;">Room <?php echo htmlspecialchars($r['room_number']); ?></td>
                            <td style="padding:12px;"><?php echo (int)$r['capacity']; ?></td>
                            <td style="padding:12px;"><?php echo (int)$r['occupied']; ?></td>
                            <td style="padding:12px;">
                                <?php if ($r['status'] === 'full'): ?>
                                    <span style="padding:4px 10px; border-radius:999px; background:#fee2e2; color:#b91c1c; font-size:12px; font-weight:700;">Full</span>
                                <?php elseif ((int)$r['occupied'] > 0): ?>
                                    <span style="padding:4px 10px; border-radius:999px; background:#dcfce7; color:#15803d; font-size:12px; font-weight:700;">Partially Filled</span>
                                <?php else: ?>
                                    <span style="padding:4px 10px; border-radius:999px; background:#fef3c7; color:#b45309; font-size:12px; font-weight:700;">Vacant</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:12px;">
                                <?php if (empty($r['occupants'])): ?>
                                    <span style="color:#94a3b8; font-size:13px;">No occupants</span>
                                <?php else: ?>
                                    <div style="display:flex; flex-direction:column; gap:6px;">
                                        <?php foreach ($r['occupants'] as $occ): ?>
                                            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; background:#f8fafc; padding:6px 10px; border-radius:8px;">
                                                <span>
                                                    <strong><?php echo htmlspecialchars($occ['name']); ?></strong>
                                                    <?php if (!empty($canManage)): ?>
                                                        <span style="color:#64748b; font-size:12px;">(<?php echo htmlspecialchars($occ['email']); ?>)</span>
                                                    <?php endif; ?>
                                                </span>
                                                <?php if (!empty($canDepart)): ?>
                                                    <form method="POST" action="index.php?action=depart_student" onsubmit="return confirm('Mark this student as departed and free up their bed?');">
                                                        <input type="hidden" name="user_id" value="<?php echo (int)$occ['user_id']; ?>">
                                                        <button type="submit" style="padding:4px 10px; border:none; border-radius:6px; background:#dc2626; color:#fff; font-size:12px; font-weight:600; cursor:pointer;">
                                                            Depart
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>