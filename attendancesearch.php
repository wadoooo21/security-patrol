<?php
session_start();
require_once "config.php";

// Get filters
$studentID = isset($_GET['studentID']) ? trim($_GET['studentID']) : "";
$startDate = isset($_GET['startDate']) ? $_GET['startDate'] : date("Y-m-d");
$endDate = isset($_GET['endDate']) ? $_GET['endDate'] : date("Y-m-d");

$attendance_records = [];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($studentID === "") {
        $error = "Please enter a Student ID.";
    } else {
        // Validate dates
        if ($startDate > $endDate) {
            $error = "Start date cannot be greater than end date.";
        } else {
            $stmt = $mysqli->prepare("SELECT studentID, AMlogin, AMlogout, PMlogin, PMlogout, scanDate FROM attendance 
                                      WHERE studentID = ? AND scanDate BETWEEN ? AND ? ORDER BY scanDate DESC");
            $stmt->bind_param("sss", $studentID, $startDate, $endDate);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $attendance_records[] = $row;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Attendance Search</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Search Attendance Records</h3>
    </div>

    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-4">
            <label for="studentID" class="form-label">Student ID <span class="text-danger">*</span></label>
            <input type="text" name="studentID" id="studentID" class="form-control" value="<?= htmlspecialchars($studentID) ?>" required>
        </div>
        <div class="col-md-3">
            <label for="startDate" class="form-label">Start Date</label>
            <input type="date" name="startDate" id="startDate" class="form-control" value="<?= htmlspecialchars($startDate) ?>" required>
        </div>
        <div class="col-md-3">
            <label for="endDate" class="form-label">End Date</label>
            <input type="date" name="endDate" id="endDate" class="form-control" value="<?= htmlspecialchars($endDate) ?>" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">Search</button>
        </div>
    </form>

    <?php if ($error): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (count($attendance_records) > 0): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Student ID</th>
                    <th>Scan Date</th>
                    <th>AM Login</th>
                    <th>AM Logout</th>
                    <th>PM Login</th>
                    <th>PM Logout</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attendance_records as $record): ?>
                <tr>
                    <td><?= htmlspecialchars($record['studentID']) ?></td>
                    <td><?= htmlspecialchars($record['scanDate']) ?></td>
                    <td><?= htmlspecialchars($record['AMlogin'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($record['AMlogout'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($record['PMlogin'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($record['PMlogout'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && !$error): ?>
        <p class="text-center">No attendance records found for the selected criteria.</p>
    <?php endif; ?>
</div>

</body>
</html>