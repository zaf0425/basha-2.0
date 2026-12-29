<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Curfew Tracking - Warden</title>
</head>
<body>
  <h2>Floor Warden Curfew Tracker</h2>

  <?php if (!empty($message)): ?>
    <p style="color: green;"><?= htmlspecialchars($message) ?></p>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <p style="color: red;"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="GET" action="">
    <input type="hidden" name="action" value="curfew">
    Date: <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
    Floor: <input type="text" name="floor" value="<?= htmlspecialchars((string)$floor) ?>" placeholder="e.g. 3rd">
    <button type="submit">Filter</button>
  </form>

  <hr>

  <h3>Record Student Return</h3>
  <form method="POST" action="?action=curfew_record&date=<?= urlencode($date) ?>&floor=<?= urlencode((string)$floor) ?>">
    <label>Student:
      <select name="student_id" required>
        <?php foreach ($students as $s): ?>
          <option value="<?= (int)$s['user_id'] ?>">
            <?= htmlspecialchars($s['name']) ?> (Room <?= htmlspecialchars((string)$s['room_number']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Deadline:
      <input type="time" name="curfew_deadline" value="22:30" required>
    </label>
    <label>Return Time:
      <input type="datetime-local" name="return_time" value="<?= date('Y-m-d\TH:i') ?>" required>
    </label>
    <label>Notes:
      <input type="text" name="notes" placeholder="Optional">
    </label>
    <button type="submit">Save & Check Curfew</button>
  </form>

  <hr>

  <h3>Today's Logs</h3>
  <table border="1" cellpadding="6">
    <tr>
      <th>Student</th>
      <th>Room</th>
      <th>Return Time</th>
      <th>Status</th>
      <th>Late (min)</th>
      <th>Penalty</th>
      <th>Applied to Bill</th>
      <th>Alert Queued</th>
    </tr>
    <?php foreach ($logs as $row): ?>
      <tr>
        <td><?= htmlspecialchars($row['student_name']) ?></td>
        <td><?= htmlspecialchars((string)$row['room_number']) ?></td>
        <td><?= htmlspecialchars((string)$row['return_time']) ?></td>
        <td><?= htmlspecialchars($row['status']) ?></td>
        <td><?= (int)$row['late_minutes'] ?></td>
        <td><?= number_format((float)$row['penalty_amount'], 2) ?></td>
        <td><?= $row['penalty_applied'] ? 'Yes' : 'No' ?></td>
        <td><?= $row['alert_sent'] ? 'Yes' : 'No' ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>
