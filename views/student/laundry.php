<?php include __DIR__ . '/../templates/header.php'; ?>

<div class="container" style="max-width: 900px; margin: 30px auto; font-family: Arial, sans-serif;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <h2>Laundry Slot Booking & Machine Status</h2>
        <a href="index.php?action=home" style="color: #0284c7; font-weight: bold; text-decoration: none;">&larr; Back to Home</a>
    </div>
    <p>Check real-time machine availability and reserve your washing or drying slots to avoid conflicts.</p>

    <?php if (!empty($message)): ?>
        <div style="padding: 12px; margin-bottom: 20px; border-radius: 5px; background-color: <?php echo $success ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo $success ? '#155724' : '#721c24'; ?>;">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Real-time Machine Visibility Section -->
    <h3 style="margin-top: 30px;">1. Real-Time Machine Availability</h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px;">
        <?php foreach ($machines as $machine): ?>
            <div style="border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: #f9f9f9; text-align: center;">
                <h4><?php echo htmlspecialchars($machine['machine_name']); ?></h4>
                <p style="text-transform: capitalize; color: #666; font-size: 14px;">Type: <?php echo htmlspecialchars($machine['type']); ?></p>
                
                <!-- Status Badge -->
                <?php 
                    $st = strtolower(trim($machine['status']));
                    $statusColor = '#28a745'; // available
                    if ($st === 'in_use') $statusColor = '#ffc107';
                    if ($st === 'maintenance') $statusColor = '#dc3545';
                ?>
                <span style="display: inline-block; padding: 5px 10px; color: #fff; background-color: <?php echo $statusColor; ?>; border-radius: 4px; font-size: 12px; font-weight: bold; text-transform: uppercase;">
                    <?php echo htmlspecialchars(str_replace('_', ' ', $st)); ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Reserve Slot Section -->
    <div style="background: #fff; padding: 25px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <h3>2. Reserve Dedicated Slot</h3>
        <form method="POST" action="index.php?action=laundry">
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Select Machine:</label>
                <select name="machine_id" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
                    <option value="">-- Choose Available Machine --</option>
                    <?php foreach ($machines as $machine): ?>
                        <?php 
                            $st = strtolower(trim($machine['status']));
                            $isAvailable = ($st === 'available');
                            $statusLabel = strtoupper(str_replace('_', ' ', $st));
                        ?>
                        <option value="<?php echo (int)$machine['id']; ?>" <?php echo !$isAvailable ? 'disabled' : ''; ?>>
                            <?php echo htmlspecialchars($machine['machine_name']); ?> (<?php echo ucfirst($machine['type']); ?>) — <?php echo $statusLabel; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Date:</label>
                <input type="date" name="slot_date" required min="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Time Slot:</label>
                <select name="time_slot" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
                    <option value="">-- Choose Time Slot --</option>
                    <option value="08:00 AM - 09:00 AM">08:00 AM - 09:00 AM</option>
                    <option value="09:00 AM - 10:00 AM">09:00 AM - 10:00 AM</option>
                    <option value="10:00 AM - 11:00 AM">10:00 AM - 11:00 AM</option>
                    <option value="04:00 PM - 05:00 PM">04:00 PM - 05:00 PM</option>
                    <option value="05:00 PM - 06:00 PM">05:00 PM - 06:00 PM</option>
                </select>
            </div>

            <button type="submit" name="book_slot" style="background: #007bff; color: white; border: none; padding: 10px 20px; font-size: 16px; border-radius: 4px; cursor: pointer;">
                Confirm Reservation
            </button>
        </form>
    </div>

    <!-- My Reservations List -->
    <h3>My Active Reservations</h3>
    <table style="width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #ddd;">
        <thead>
            <tr style="background: #f1f5f9; text-align: left;">
                <th style="padding: 10px; border-bottom: 1px solid #ddd;">Machine</th>
                <th style="padding: 10px; border-bottom: 1px solid #ddd;">Type</th>
                <th style="padding: 10px; border-bottom: 1px solid #ddd;">Date</th>
                <th style="padding: 10px; border-bottom: 1px solid #ddd;">Time Slot</th>
                <th style="padding: 10px; border-bottom: 1px solid #ddd;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($user_bookings)): ?>
                <tr><td colspan="5" style="padding: 15px; text-align: center; color: #666;">No laundry slots booked yet.</td></tr>
            <?php else: ?>
                <?php foreach ($user_bookings as $b): ?>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($b['machine_name']); ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee; text-transform: uppercase;"><?php echo htmlspecialchars($b['type']); ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($b['slot_date']); ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($b['time_slot']); ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee; color: #28a745; font-weight: bold;"><?php echo ucfirst($b['status']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>