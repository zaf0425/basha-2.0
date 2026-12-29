<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Leave &amp; Outpass Requests</title>
</head>
<body>
    <h2>Leave &amp; Outpass Requests (Multi-Level Approval)</h2>

    <?php if (!empty($message)): ?>
        <p style="color: green;"><strong><?php echo htmlspecialchars($message); ?></strong></p>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <p style="color: red;"><strong><?php echo htmlspecialchars($error); ?></strong></p>
    <?php endif; ?>

    <?php if ($role === 'student' || $role === 'admin'): ?>
        <h3>Submit New Request</h3>
        <form method="POST" action="?action=leave_create" enctype="multipart/form-data">
            <label>Type:</label>
            <select name="request_type">
                <option value="outpass">Outpass</option>
                <option value="leave">Leave</option>
            </select>

            <label>From:</label>
            <input type="datetime-local" name="from_datetime" required>

            <label>To:</label>
            <input type="datetime-local" name="to_datetime" required>

            <br><br>
            <label>Valid Reason:</label><br>
            <textarea name="reason" rows="3" cols="50" required placeholder="Explain why you need leave/outpass"></textarea>

            <br><br>
            <label>Supporting Document (PDF/JPG/PNG, max 5MB):</label>
            <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png">

            <br><br>
            <button type="submit">Submit Request</button>
        </form>
        <hr>
    <?php endif; ?>

    <h3>Requests List</h3>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Student</th>
                <th>Type</th>
                <th>From</th>
                <th>To</th>
                <th>Reason</th>
                <th>Document</th>
                <th>Warden (L1)</th>
                <th>Authority (L2)</th>
                <th>Overall Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($requests)): ?>
                <tr><td colspan="11">No requests found.</td></tr>
            <?php else: ?>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?php echo (int)$req['request_id']; ?></td>
                        <td>
                            <?php echo htmlspecialchars($req['student_name']); ?>
                            <?php if (!empty($req['room_number'])): ?>
                                (Room <?php echo htmlspecialchars($req['room_number']); ?>)
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars(ucfirst($req['request_type'])); ?></td>
                        <td><?php echo htmlspecialchars($req['from_datetime']); ?></td>
                        <td><?php echo htmlspecialchars($req['to_datetime']); ?></td>
                        <td><?php echo htmlspecialchars($req['reason']); ?></td>
                        <td>
                            <?php if (!empty($req['document_path'])): ?>
                                <a href="<?php echo htmlspecialchars($req['document_path']); ?>" target="_blank">View Doc</a>
                            <?php else: ?>
                                None
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($req['warden_status']); ?></td>
                        <td><?php echo htmlspecialchars($req['authority_status']); ?></td>
                        <td><strong><?php echo htmlspecialchars($req['overall_status']); ?></strong></td>
                        <td>
                            <?php if ($req['overall_status'] === 'pending_warden' && in_array($role, ['warden', 'admin'], true)): ?>
                                <form method="POST" action="?action=leave_warden_review" style="display:inline;">
                                    <input type="hidden" name="request_id" value="<?php echo (int)$req['request_id']; ?>">
                                    <input type="text" name="remark" placeholder="Remark" size="10">
                                    <button type="submit" name="decision" value="approved">Approve L1</button>
                                    <button type="submit" name="decision" value="rejected">Reject</button>
                                </form>
                            <?php elseif ($req['overall_status'] === 'pending_authority' && in_array($role, ['authority', 'admin'], true)): ?>
                                <form method="POST" action="?action=leave_authority_review" style="display:inline;">
                                    <input type="hidden" name="request_id" value="<?php echo (int)$req['request_id']; ?>">
                                    <input type="text" name="remark" placeholder="Remark" size="10">
                                    <button type="submit" name="decision" value="approved">Approve Final</button>
                                    <button type="submit" name="decision" value="rejected">Reject</button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>