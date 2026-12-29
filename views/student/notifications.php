<?php require __DIR__ . '/../templates/header.php'; ?>

<div class="container" style="max-width: 880px;">
    <div class="content-box">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
            <div>
                <h1 style="font-size: 24px; font-weight: 800; color: #0284c7; margin-bottom: 4px;">
                    <i class="fa-solid fa-bell"></i> My Notifications
                </h1>
                <p style="font-size: 14px; color: #4b5563;">
                    All updates for your room allocations, roommate matches, and room swap requests.
                </p>
            </div>
            <a href="index.php?action=home" style="color: #0284c7; font-weight: 700; font-size: 14px; text-decoration: none;">
                &larr; Back to Home
            </a>
        </div>

        <?php if (empty($notifications)): ?>
            <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 32px; text-align: center; color: #64748b; font-size: 15px;">
                You have no notifications yet.
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <?php foreach ($notifications as $notif): ?>
                    <?php $isApproved = ($notif['status'] === 'approved'); ?>
                    <div style="padding: 16px 20px; border-radius: 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-left: 6px solid <?php echo $isApproved ? '#16a34a' : '#dc2626'; ?>; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <strong style="color: <?php echo $isApproved ? '#16a34a' : '#dc2626'; ?>; font-size: 15px;">
                                Room <?php echo ucfirst($notif['request_type']); ?> Request (#<?php echo $notif['request_id']; ?>) — <?php echo strtoupper($notif['status']); ?>
                            </strong>
                            <div style="color: #374151; font-size: 14px; margin-top: 4px;">
                                "<?php echo htmlspecialchars($notif['reason']); ?>"
                            </div>
                        </div>
                        <?php if (!empty($notif['action_link'])): ?>
                            <a href="<?php echo htmlspecialchars($notif['action_link']); ?>" style="padding: 7px 14px; border-radius: 10px; background: #0284c7; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 700;">
                                View &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
