<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

ini_set('display_errors', 1);
error_reporting(E_ALL);
require 'config.php'; // mysqli connection
require_once __DIR__ . '/firebase_helpers.php';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Filters
$username = isset($_GET['username']) ? trim($_GET['username']) : '';
$action   = isset($_GET['action']) ? trim($_GET['action']) : '';
$startDate= isset($_GET['startDate']) ? trim($_GET['startDate']) : '';
$endDate  = isset($_GET['endDate']) ? trim($_GET['endDate']) : '';

// Fetch users for dropdown (MySQL only)
$users = [];
if (!FIREBASE_ONLY && $mysqli) {
    $rs = $mysqli->query("SELECT userID, username FROM users ORDER BY username");
    if ($rs) {
        while ($r = $rs->fetch_assoc()) $users[] = $r;
        $rs->free();
    }
}

// Build WHERE clause with parameters
$where_clauses = [];
$params = [];
$types = '';

if ($username !== '') {
    $where_clauses[] = "u.userID = ?";
    $types .= 's';
    $params[] = $username;
}
if ($action !== '') {
    $where_clauses[] = "al.action LIKE ?";
    $types .= 's';
    $params[] = "%$action%";
}
if ($startDate !== '' && $endDate !== '') {
    $where_clauses[] = "al.timestamp BETWEEN ? AND ?";
    $types .= 'ss';
    $params[] = $startDate . ' 00:00:00';
    $params[] = $endDate . ' 23:59:59';
} elseif ($startDate !== '') {
    $where_clauses[] = "al.timestamp >= ?";
    $types .= 's';
    $params[] = $startDate . ' 00:00:00';
} elseif ($endDate !== '') {
    $where_clauses[] = "al.timestamp <= ?";
    $types .= 's';
    $params[] = $endDate . ' 23:59:59';
}

$where_sql = '';
if (count($where_clauses) > 0) {
    $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
}

// Helper function to bind params by reference
function mysqli_stmt_bind_params_ref($stmt, $types, &$params) {
    if (empty($types)) return;
    $bind_names = [];
    $bind_names[] = & $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_names[] = & $params[$i];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

if (!FIREBASE_ONLY && $mysqli) {
    // Count total rows
    $count_sql = "SELECT COUNT(*) AS cnt
                  FROM activity_logs al
                  JOIN users u ON al.userID = u.userID
                  {$where_sql}";
    $stmtCount = $mysqli->prepare($count_sql);
    if ($stmtCount === false) {
        die("Prepare failed (count): " . $mysqli->error);
    }
    if ($types !== '') {
        mysqli_stmt_bind_params_ref($stmtCount, $types, $params);
    }
    $stmtCount->execute();
    $count_res = $stmtCount->get_result();
    $total_records = (int)$count_res->fetch_assoc()['cnt'];
    $stmtCount->close();

    $total_pages = $total_records > 0 ? ceil($total_records / $limit) : 1;

    // Select query
    $select_sql = "SELECT al.logID, u.username, al.action, al.timestamp
                   FROM activity_logs al
                   JOIN users u ON al.userID = u.userID
                   {$where_sql}
                   ORDER BY al.timestamp DESC
                   LIMIT ? OFFSET ?";

    $stmt = $mysqli->prepare($select_sql);
    if ($stmt === false) {
        die("Prepare failed (select): " . $mysqli->error);
    }

    $select_params = $params;
    $select_types = $types . 'ii';
    $select_params[] = $limit;
    $select_params[] = $offset;

    mysqli_stmt_bind_params_ref($stmt, $select_types, $select_params);

    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    // Firebase-only: No activity logs table; show empty list
    $rows = [];
    $total_records = 0;
    $total_pages = 1;
}

// Build base query string for pagination
$query_preserve = $_GET;
unset($query_preserve['page']);
$base_qs = http_build_query($query_preserve);
if ($base_qs !== '') $base_qs .= '&';
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Activity Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        html { scrollbar-gutter: stable; }
        @media print {
            form, nav.pagination { display: none; }
        }
    </style>
</head>
<body>

<style>
.content{ flex:1; padding:1.5rem; background:#f8fafc; min-width: 0; }
@media (max-width: 992px) { .content{padding:1rem;} }
</style>

<div class="layout">
    <?php include __DIR__ . '/navbar.php'; ?>
    <div class="content">
    <h2 class="mb-4">Activity Logs</h2>
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="username" class="form-select">
                <option value="">All Users</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= htmlspecialchars($user['userID']) ?>" <?= ($username === (string)$user['userID']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <input type="text" name="action" class="form-control" placeholder="Action" value="<?= htmlspecialchars($action) ?>">
        </div>

        <div class="col-md-2">
            <input type="date" name="startDate" class="form-control" value="<?= htmlspecialchars($startDate) ?>">
        </div>

        <div class="col-md-2">
            <input type="date" name="endDate" class="form-control" value="<?= htmlspecialchars($endDate) ?>">
        </div>

        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
        </div>
    </form>

    <button onclick="window.print()" class="btn btn-secondary mb-3">Print</button>

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Log ID</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= $r['logID'] ?></td>
                        <td><?= htmlspecialchars($r['username']) ?></td>
                        <td><?= htmlspecialchars($r['action']) ?></td>
                        <td><?= htmlspecialchars($r['timestamp']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" class="text-center">No records found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <nav>
        <ul class="pagination">
            <?php if ($page > 1): ?>
                <li class="page-item"><a class="page-link" href="?<?= $base_qs . 'page=' . ($page - 1) ?>"><i class="fas fa-chevron-left"></i></a></li>
            <?php endif; ?>

            <?php
            $start = max(1, $page - 3);
            $end = min($total_pages, $page + 3);
            for ($i = $start; $i <= $end; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= $base_qs . 'page=' . $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <li class="page-item"><a class="page-link" href="?<?= $base_qs . 'page=' . ($page + 1) ?>"><i class="fas fa-chevron-right"></i></a></li>
            <?php endif; ?>
        </ul>
    </nav>
    </div>
</div>
</body>
</html>