<?php
session_start();
require_once __DIR__ . '/firebase_config.php';

$db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
$error = null;
$items = [];

if (!$db) {
    $error = 'Firebase not configured. Please set FIREBASE_CREDENTIALS and FIREBASE_DATABASE_URL.';
} else {
    try {
        // Fetch last 50 events across all students by timestamp-like key order
        // We built events under attendanceEvents/{studentID}/{pushId}; we will aggregate by student
        // For simplicity, read per-student latest N using shallow list from 'attendanceEvents'
        $eventsRef = $db->getReference('attendanceEvents');
        $eventsByStudent = $eventsRef->getValue() ?: [];

        foreach ($eventsByStudent as $studentId => $records) {
            if (!is_array($records)) continue;
            foreach ($records as $pushId => $event) {
                $items[] = [
                    'studentID' => $event['studentID'] ?? $studentId,
                    'mode' => $event['mode'] ?? '',
                    'date' => $event['date'] ?? '',
                    'time' => $event['time'] ?? '',
                    'createdAt' => $event['createdAt'] ?? '',
                    'pushId' => $pushId,
                ];
            }
        }

        // Sort by createdAt desc
        usort($items, function($a, $b) {
            return strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? '');
        });

        // Limit to last 100
        $items = array_slice($items, 0, 100);
    } catch (Throwable $e) {
        $error = 'Failed to load events: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance Viewer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f8fafc; }
        .card { border:none; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05); }
        .badge-in { background:#10b981; }
        .badge-out { background:#ef4444; }
    </style>
    <script>
        // Simple auto-refresh every 10 seconds
        setInterval(function(){ location.reload(); }, 10000);
    </script>
    </head>
<body>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="m-0">Realtime Attendance Events</h3>
        <a class="btn btn-secondary" href="dashboard.php">Back to Dashboard</a>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-danger mb-0"><?php echo htmlspecialchars($error); ?></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Student ID</th>
                                <th>Mode</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Event ID</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($items)): ?>
                            <tr><td colspan="6" class="text-center text-muted">No events yet</td></tr>
                        <?php else: ?>
                            <?php foreach ($items as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['createdAt']); ?></td>
                                    <td><?php echo htmlspecialchars($row['studentID']); ?></td>
                                    <td>
                                        <?php $mode = $row['mode']; ?>
                                        <span class="badge <?php echo $mode === 'in' ? 'badge-in' : ($mode === 'out' ? 'badge-out' : 'bg-secondary'); ?>">
                                            <?php echo htmlspecialchars(strtoupper($mode)); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['date']); ?></td>
                                    <td><?php echo htmlspecialchars($row['time']); ?></td>
                                    <td class="text-muted" style="font-size:12px;"><?php echo htmlspecialchars($row['pushId']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="text-end mt-3 text-muted small">Auto-refreshes every 10 seconds</div>
</div>
</body>
</html>


