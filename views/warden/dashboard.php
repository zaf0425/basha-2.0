<div style="padding: 20px; max-width: 950px; margin: auto;">
    <h2>Authority Dashboard - Review Room Requests</h2>
    <p>Welcome, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Authority'); ?></strong>!</p>

    <?php if (isset($_GET['updated'])): ?>
        <div style="padding: 10px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 15px;">
            Request status updated successfully!
        </div>
    <?php endif; ?>

    <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse; margin-top: 20px;">
        <thead style="background: #333; color: white;">
            <tr>
                <th>ID</th>
                <th>Student Name</th>
                <th>Type</th>
                <th>Preferred Floors</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($requests)): ?>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?php echo $req['request_id']; ?></td>
                        <td><?php echo htmlspecialchars($req['student_name']); ?></td>
                        <td><?php echo ucfirst($req['request_type']); ?></td>
                        <td>Floor <?php echo $req['preferred_floor_1'] . ', ' . $req['preferred_floor_2'] . ', ' . $req['preferred_floor_3']; ?></td>
                        <td><?php echo htmlspecialchars($req['reason']); ?></td>
                        <td>
                            <span style="font-weight: bold; color: <?php echo $req['status'] === 'approved' ? 'green' : ($req['status'] === 'rejected' ? 'red' : 'orange'); ?>;">
                                <?php echo ucfirst($req['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($req['status'] === 'pending'): ?>
                                <form action="index.php?action=update_request_status" method="POST" style="display:inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                    <button type="submit" name="status" value="approved" style="background: #28a745; color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer;">Approve</button>
                                    <button type="submit" name="status" value="rejected" style="background: #dc3545; color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer;">Reject</button>
                                </form>
                            <?php else: ?>
                                <span style="color: #666; font-size: 13px;">Processed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center;">No room requests found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>