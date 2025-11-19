<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require 'config.php'; // must create $mysqli (mysqli object)
require_once __DIR__ . '/firebase_helpers.php';
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Filters (normalize names to match your form)
$classSection = isset($_GET['classSection']) ? trim($_GET['classSection']) : '';
$studentID    = isset($_GET['studentID']) ? trim($_GET['studentID']) : '';
$rfid         = isset($_GET['rfid']) ? trim($_GET['rfid']) : '';
$lastname     = isset($_GET['lastname']) ? trim($_GET['lastname']) : '';
$startDate    = isset($_GET['startDate']) ? trim($_GET['startDate']) : '';
$endDate      = isset($_GET['endDate']) ? trim($_GET['endDate']) : '';

// Fetch class sections for dropdown
$sections = [];
if (FIREBASE_ONLY) {
    $students = firebase_fetch_all_students();
    $uniqueSections = array_unique(array_map(function($s){ return $s['classSection'] ?? ''; }, $students));
    foreach ($uniqueSections as $sec) { if ($sec==='') continue; $sections[] = ['sectionID'=>$sec,'sectionName'=>$sec]; }
} else {
    $rs = $mysqli->query("SELECT sectionID, sectionName FROM class_sections ORDER BY sectionName");
    if ($rs) { while ($r = $rs->fetch_assoc()) $sections[] = $r; $rs->free(); }
}

// Build WHERE clause with parameters
$where_clauses = [];
$params = [];   // values
$types  = '';   // types string for bind_param

if ($classSection !== '') {
    $where_clauses[] = "s.classSection = ?";
    $types .= 's';
    $params[] = $classSection;
}
if ($studentID !== '') {
    $where_clauses[] = "s.studentID = ?";
    $types .= 's';
    $params[] = $studentID;
}
if ($rfid !== '') {
    // partial match
    $where_clauses[] = "s.RFID LIKE ?";
    $types .= 's';
    $params[] = "%{$rfid}%";
}
if ($lastname !== '') {
    $where_clauses[] = "s.lastname LIKE ?";
    $types .= 's';
    $params[] = "%{$lastname}%";
}
if ($startDate !== '' && $endDate !== '') {
    $where_clauses[] = "a.scanDate BETWEEN ? AND ?";
    $types .= 'ss';
    $params[] = $startDate;
    $params[] = $endDate;
} elseif ($startDate !== '') {
    $where_clauses[] = "a.scanDate >= ?";
    $types .= 's';
    $params[] = $startDate;
} elseif ($endDate !== '') {
    $where_clauses[] = "a.scanDate <= ?";
    $types .= 's';
    $params[] = $endDate;
}

$where_sql = '';
if (count($where_clauses) > 0) {
    $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
}

// Helper to bind params by reference
function mysqli_stmt_bind_params_ref($stmt, $types, &$params) {
    if (empty($types)) return;
    // build array of references
    $bind_names = [];
    $bind_names[] = & $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_names[] = & $params[$i];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

if (FIREBASE_ONLY) {
    // Build filters array for helper
    $filters = [
        'classSection' => $classSection,
        'studentID' => $studentID,
        'rfid' => $rfid,
        'lastname' => $lastname,
        'startDate' => $startDate,
        'endDate' => $endDate,
    ];
    list($rows, $total_records) = firebase_fetch_attendance_rows($filters, $limit, $offset);
    $total_pages = $total_records > 0 ? ceil($total_records / $limit) : 1;
} else {
    // Count total rows
    $count_sql = "SELECT COUNT(*) AS cnt
                  FROM attendance a
                  JOIN students s ON a.studentID = s.studentID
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

    // Build select SQL (add limit/offset)
    $select_sql = "SELECT a.attendanceID, s.studentID, s.RFID, concat(s.lastname,', ',s.firstname,' ',s.middlename) as name,    s.classSection,
                   a.AMlogin, a.AMlogout, a.PMlogin, a.PMlogout, a.scanDate, c.sectionName
            FROM attendance a
            INNER JOIN students s ON a.studentID = s.studentID
            LEFT JOIN class_sections c ON s.classSection = c.sectionID
                   {$where_sql}
                   ORDER BY a.scanDate DESC
                   LIMIT ? OFFSET ?";

    $stmt = $mysqli->prepare($select_sql);
    if ($stmt === false) {
        die("Prepare failed (select): " . $mysqli->error);
    }
    $select_params = $params; $select_types  = $types; $select_types .= 'ii';
    $select_params[] = $limit; $select_params[] = $offset;
    if ($select_types !== '') { mysqli_stmt_bind_params_ref($stmt, $select_types, $select_params); }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}


// Build base query string for pagination links while preserving filters (but not page)
$query_preserve = $_GET;
unset($query_preserve['page']);
$base_qs = http_build_query($query_preserve);
if ($base_qs !== '') $base_qs .= '&';

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Attendance Report - Student Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  
  <style>
    html { scrollbar-gutter: stable; }
    :root {
      --primary-color: #2563eb;
      --secondary-color: #64748b;
      --success-color: #10b981;
      --warning-color: #f59e0b;
      --danger-color: #ef4444;
      --light-bg: #f8fafc;
      --dark-bg: #1e293b;
      --border-color: #e2e8f0;
      --text-muted: #64748b;
      --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
      --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }

    * {
      font-family: 'Inter', sans-serif;
    }

    body {
      background-color: var(--light-bg);
      color: #334155;
    }

    /* Print Styles */
    @media print {
      @page {
        margin: 0.5in;
        size: A4;
      }
      
      body {
        background: white !important;
        color: black !important;
        font-size: 12px;
        line-height: 1.4;
      }
      
      .no-print {
        display: none !important;
      }
      
      .print-header {
        display: block !important;
        text-align: center;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #000;
      }
      
      .print-header h1 {
        font-size: 24px;
        margin: 0;
        color: #000 !important;
      }
      
      .print-header .report-info {
        font-size: 14px;
        margin-top: 5px;
        color: #666 !important;
      }
      
      .table {
        font-size: 11px;
        border-collapse: collapse !important;
      }
      
      .table th,
      .table td {
        border: 1px solid #000 !important;
        padding: 4px 6px !important;
        vertical-align: middle !important;
      }
      
      .table th {
        background-color: #f5f5f5 !important;
        font-weight: bold;
        text-align: center;
      }
      
      .attendance-status {
        font-weight: bold;
      }
      
      .present { color: #059669 !important; }
      .absent { color: #dc2626 !important; }
      .late { color: #d97706 !important; }
      
    }

    /* Sidebar styles provided by navbar.php */
    
    .content { flex: 1; padding: 2rem; background: var(--light-bg); min-height: 100vh; min-width: 0; }

    /* Header */
    .page-header {
      background: white;
      border-radius: 8px;
      padding: 1rem 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: var(--shadow);
      border: 1px solid var(--border-color);
    }
    
    .page-title {
      font-size: 1.5rem;
      font-weight: 600;
      color: var(--dark-bg);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .page-title i {
      color: var(--primary-color);
      font-size: 1.25rem;
    }

    /* Filter Section */
    .filter-card {
      background: white;
      border-radius: 8px;
      padding: 1rem 1.5rem;
      margin-bottom: 1rem;
      box-shadow: var(--shadow);
      border: 1px solid var(--border-color);
    }
    
    .filter-card .card-title {
      font-size: 1rem;
      font-weight: 600;
      color: var(--dark-bg);
      margin-bottom: 0.75rem;
      display: flex;
      align-items: center;
      gap: 0.375rem;
    }
    
    .form-control, .form-select {
      border: 1px solid var(--border-color);
      border-radius: 6px;
      padding: 0.5rem 0.75rem;
      font-size: 0.875rem;
      transition: all 0.2s ease;
    }
    
    .form-control:focus, .form-select:focus {
      border-color: var(--primary-color);
      box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
    }

    /* Action Buttons */
    .action-buttons {
      display: flex;
      gap: 0.5rem;
      flex-wrap: wrap;
      margin-bottom: 1rem;
    }
    
    .btn {
      border-radius: 6px;
      font-weight: 500;
      padding: 0.5rem 1rem;
      font-size: 0.875rem;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.375rem;
    }
    
    .btn-primary {
      background: var(--primary-color);
      border-color: var(--primary-color);
    }
    
    .btn-primary:hover {
      background: #1d4ed8;
      border-color: #1d4ed8;
      transform: translateY(-1px);
    }
    
    .btn-success {
      background: var(--success-color);
      border-color: var(--success-color);
    }
    
    .btn-success:hover {
      background: #059669;
      border-color: #059669;
      transform: translateY(-1px);
    }
    
    .btn-warning {
      background: var(--warning-color);
      border-color: var(--warning-color);
    }
    
    .btn-warning:hover {
      background: #d97706;
      border-color: #d97706;
      transform: translateY(-1px);
    }

    /* Table */
    .table-container {
      background: white;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: var(--shadow);
      border: 1px solid var(--border-color);
    }
    
    .table {
      margin: 0;
      font-size: 0.8rem;
    }
    
    .table thead th {
      background: linear-gradient(135deg, var(--dark-bg) 0%, #334155 100%);
      color: white;
      font-weight: 600;
      text-transform: uppercase;
      font-size: 0.7rem;
      letter-spacing: 0.05em;
      padding: 0.75rem 0.5rem;
      border: none;
      vertical-align: middle;
    }
    
    .table tbody tr {
      transition: all 0.2s ease;
    }
    
    .table tbody tr:hover {
      background-color: #f8fafc;
    }
    
    .table tbody td {
      padding: 0.75rem 0.5rem;
      vertical-align: middle;
      border-color: var(--border-color);
    }
    
    .attendance-status {
      font-weight: 600;
      padding: 0.2rem 0.4rem;
      border-radius: 4px;
      font-size: 0.7rem;
    }
    
    .present {
      background-color: #dcfce7;
      color: #166534;
    }
    
    .absent {
      background-color: #fef2f2;
      color: #991b1b;
    }
    
    .late {
      background-color: #fef3c7;
      color: #92400e;
    }


    /* Pagination */
    .pagination {
      margin: 0;
      justify-content: center;
    }
    
    .page-link {
      border: 1px solid var(--border-color);
      color: var(--primary-color);
      padding: 0.5rem 0.75rem;
      margin: 0 0.125rem;
      border-radius: 6px;
      font-size: 0.875rem;
      transition: all 0.2s ease;
    }
    
    .page-link:hover {
      background-color: var(--primary-color);
      border-color: var(--primary-color);
      color: white;
    }
    
    .page-item.active .page-link {
      background-color: var(--primary-color);
      border-color: var(--primary-color);
    }

    /* Print Header (Hidden by default) */
    .print-header {
      display: none;
    }

    /* Responsive */
    @media (max-width: 992px) {
      .content { padding: 1rem; }
      .action-buttons { flex-direction: column; }
      .btn { width: 100%; justify-content: center; }
    }
    
    @media (max-width: 768px) {
      .table-responsive {
        font-size: 0.7rem;
      }
      .page-title {
        font-size: 1.25rem;
      }
      .btn {
        padding: 0.4rem 0.8rem;
        font-size: 0.8rem;
      }
      .action-buttons {
        gap: 0.375rem;
      }
    }
  </style>
</head>
<body>

<div class="layout">
  <?php include __DIR__ . '/navbar.php'; ?>
  <div class="content">
    <!-- Print Header (Hidden by default) -->
    <div class="print-header">
      <h1>Attendance Report</h1>
      <div class="report-info">
        Generated on: <?php echo date('F j, Y \a\t g:i A'); ?>
        <?php if ($classSection || $studentID || $rfid || $lastname || $startDate || $endDate): ?>
          | Filtered Results
        <?php endif; ?>
      </div>
    </div>

    <!-- Page Header -->
    <div class="page-header no-print">
      <h1 class="page-title">
        <i class="fas fa-chart-line" style="font-size: 1rem;"></i>
        Attendance Report
      </h1>
    </div>


    <!-- Filter Section -->
    <div class="filter-card no-print">
      <h5 class="card-title">
        <i class="fas fa-filter" style="font-size: 0.875rem;"></i>
        Filter Records
      </h5>
      <form method="get" class="row g-3">
        <div class="col-md-2">
          <label class="form-label">Section</label>
          <select name="classSection" class="form-select">
            <option value="">All Sections</option>
            <?php foreach ($sections as $sec): ?>
              <option value="<?php echo htmlspecialchars($sec['sectionID']); ?>" <?php if ((string)$classSection === (string)$sec['sectionID']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($sec['sectionName']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label">Student ID</label>
          <input class="form-control" name="studentID" placeholder="Enter Student ID" value="<?php echo htmlspecialchars($studentID); ?>">
        </div>

        <div class="col-md-2">
          <label class="form-label">RFID</label>
          <input class="form-control" name="rfid" placeholder="Enter RFID" value="<?php echo htmlspecialchars($rfid); ?>">
        </div>

        <div class="col-md-2">
          <label class="form-label">Last Name</label>
          <input class="form-control" name="lastname" placeholder="Enter Last Name" value="<?php echo htmlspecialchars($lastname); ?>">
        </div>

        <div class="col-md-2">
          <label class="form-label">Start Date</label>
          <input type="date" class="form-control" name="startDate" value="<?php echo htmlspecialchars($startDate); ?>">
        </div>

        <div class="col-md-2">
          <label class="form-label">End Date</label>
          <input type="date" class="form-control" name="endDate" value="<?php echo htmlspecialchars($endDate); ?>">
        </div>

        <div class="col-12">
          <button class="btn btn-primary" type="submit">
            <i class="fas fa-search" style="font-size: 0.75rem;"></i> Apply Filters
          </button>
          <a href="attendancereport.php" class="btn btn-outline-secondary">
            <i class="fas fa-times" style="font-size: 0.75rem;"></i> Clear Filters
          </a>
        </div>
      </form>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons no-print">
      <button class="btn btn-success" onclick="window.print()">
        <i class="fas fa-print" style="font-size: 0.75rem;"></i> Print Report
      </button>
      <button class="btn btn-warning" onclick="exportToExcel()">
        <i class="fas fa-file-excel" style="font-size: 0.75rem;"></i> Export to Excel
      </button>
      <button class="btn btn-primary" onclick="exportToPDF()">
        <i class="fas fa-file-pdf" style="font-size: 0.75rem;"></i> Export to PDF
      </button>
    </div>

    <!-- Data Table -->
    <div class="table-container">
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th><i class="fas fa-id-card" style="font-size: 0.6rem;"></i> Student ID</th>
              <th><i class="fas fa-credit-card" style="font-size: 0.6rem;"></i> RFID</th>
              <th><i class="fas fa-user" style="font-size: 0.6rem;"></i> Student Name</th>
              <th><i class="fas fa-users" style="font-size: 0.6rem;"></i> Section</th>
              <th><i class="fas fa-sun" style="font-size: 0.6rem;"></i> AM In</th>
              <th><i class="fas fa-sun" style="font-size: 0.6rem;"></i> AM Out</th>
              <th><i class="fas fa-moon" style="font-size: 0.6rem;"></i> PM In</th>
              <th><i class="fas fa-moon" style="font-size: 0.6rem;"></i> PM Out</th>
              <th><i class="fas fa-calendar" style="font-size: 0.6rem;"></i> Date</th>
              <th><i class="fas fa-check-circle" style="font-size: 0.6rem;"></i> Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($rows) > 0): ?>
              <?php foreach ($rows as $r): ?>
                <?php
                // Determine attendance status
                $status = 'absent';
                $status_class = 'absent';
                $status_text = 'Absent';
                
                if ($r['AMlogin'] && $r['PMlogin']) {
                  $status = 'present';
                  $status_class = 'present';
                  $status_text = 'Present';
                } elseif ($r['AMlogin'] || $r['PMlogin']) {
                  $status = 'late';
                  $status_class = 'late';
                  $status_text = 'Late';
                }
                ?>
                <tr>
                  <td>
                    <span class="fw-bold text-primary"><?php echo htmlspecialchars($r['studentID']); ?></span>
                  </td>
                  <td>
                    <code class="text-muted"><?php echo htmlspecialchars($r['RFID']); ?></code>
                  </td>
                  <td>
                    <div class="fw-medium"><?php echo htmlspecialchars($r['name']); ?></div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark"><?php echo htmlspecialchars($r['sectionName']); ?></span>
                  </td>
                  <td>
                    <?php if ($r['AMlogin']): ?>
                      <span class="text-success fw-bold"><?php echo date('H:i', strtotime($r['AMlogin'])); ?></span>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($r['AMlogout']): ?>
                      <span class="text-info fw-bold"><?php echo date('H:i', strtotime($r['AMlogout'])); ?></span>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($r['PMlogin']): ?>
                      <span class="text-success fw-bold"><?php echo date('H:i', strtotime($r['PMlogin'])); ?></span>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($r['PMlogout']): ?>
                      <span class="text-info fw-bold"><?php echo date('H:i', strtotime($r['PMlogout'])); ?></span>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="fw-medium"><?php echo date('M j, Y', strtotime($r['scanDate'])); ?></span>
                  </td>
                  <td>
                    <span class="attendance-status <?php echo $status_class; ?>">
                      <i class="fas fa-<?php echo $status === 'present' ? 'check-circle' : ($status === 'late' ? 'clock' : 'times-circle'); ?>" style="font-size: 0.6rem;"></i>
                      <?php echo $status_text; ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="10" class="text-center py-5">
                  <div class="text-muted">
                    <i class="fas fa-inbox fa-3x mb-3"></i>
                    <h5>No attendance records found</h5>
                    <p>Try adjusting your filters or check if there are any records in the database.</p>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <nav class="no-print">
      <ul class="pagination">
        <?php if ($page > 1): ?>
          <li class="page-item">
            <a class="page-link" href="?<?php echo $base_qs . 'page=' . ($page - 1); ?>">
              <i class="fas fa-chevron-left" style="font-size: 0.7rem;"></i> Previous
            </a>
          </li>
        <?php endif; ?>

        <?php
        // display a reasonable window of pages
        $start = max(1, $page - 3);
        $end   = min($total_pages, $page + 3);
        for ($i = $start; $i <= $end; $i++): ?>
          <li class="page-item <?php if ($i == $page) echo 'active'; ?>">
            <a class="page-link" href="?<?php echo $base_qs . 'page=' . $i; ?>"><?php echo $i; ?></a>
          </li>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
          <li class="page-item">
            <a class="page-link" href="?<?php echo $base_qs . 'page=' . ($page + 1); ?>">
              Next <i class="fas fa-chevron-right" style="font-size: 0.7rem;"></i>
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </nav>
    <?php endif; ?>

    <!-- Results Info -->
    <div class="text-center text-muted no-print">
      <small>
        Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_records); ?> 
        of <?php echo $total_records; ?> records
        <?php if ($total_pages > 1): ?>
          (Page <?php echo $page; ?> of <?php echo $total_pages; ?>)
        <?php endif; ?>
      </small>
    </div>

  </div>
</div>

<!-- JavaScript for Export Functions -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
// Export to Excel function
function exportToExcel() {
  // Get table data
  const table = document.querySelector('.table');
  const rows = Array.from(table.querySelectorAll('tr'));
  
  // Prepare data for Excel
  const data = rows.map(row => {
    const cells = Array.from(row.querySelectorAll('td, th'));
    return cells.map(cell => cell.textContent.trim());
  });
  
  // Create workbook
  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.aoa_to_sheet(data);
  
  // Set column widths
  const colWidths = [
    { wch: 12 }, // Student ID
    { wch: 15 }, // RFID
    { wch: 25 }, // Name
    { wch: 15 }, // Section
    { wch: 10 }, // AM In
    { wch: 10 }, // AM Out
    { wch: 10 }, // PM In
    { wch: 10 }, // PM Out
    { wch: 12 }, // Date
    { wch: 12 }  // Status
  ];
  ws['!cols'] = colWidths;
  
  XLSX.utils.book_append_sheet(wb, ws, 'Attendance Report');
  
  // Generate filename
  const now = new Date();
  const filename = `Attendance_Report_${now.getFullYear()}_${(now.getMonth()+1).toString().padStart(2,'0')}_${now.getDate().toString().padStart(2,'0')}.xlsx`;
  
  // Download file
  XLSX.writeFile(wb, filename);
}

// Export to PDF function
function exportToPDF() {
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('landscape', 'mm', 'a4');
  
  // Add title
  doc.setFontSize(18);
  doc.text('Attendance Report', 20, 20);
  
  // Add generation date
  doc.setFontSize(10);
  doc.text(`Generated on: ${new Date().toLocaleString()}`, 20, 30);
  
  // Get table data
  const table = document.querySelector('.table');
  const rows = Array.from(table.querySelectorAll('tr'));
  
  // Prepare data for PDF
  const data = rows.map(row => {
    const cells = Array.from(row.querySelectorAll('td, th'));
    return cells.map(cell => cell.textContent.trim());
  });
  
  // Add table to PDF
  doc.autoTable({
    head: [data[0]], // Header row
    body: data.slice(1), // Data rows
    startY: 40,
    styles: {
      fontSize: 8,
      cellPadding: 3,
    },
    headStyles: {
      fillColor: [37, 99, 235], // Blue header
      textColor: 255,
      fontStyle: 'bold'
    },
    alternateRowStyles: {
      fillColor: [248, 250, 252] // Light gray alternating rows
    },
    columnStyles: {
      0: { cellWidth: 20 }, // Student ID
      1: { cellWidth: 25 }, // RFID
      2: { cellWidth: 40 }, // Name
      3: { cellWidth: 25 }, // Section
      4: { cellWidth: 18 }, // AM In
      5: { cellWidth: 18 }, // AM Out
      6: { cellWidth: 18 }, // PM In
      7: { cellWidth: 18 }, // PM Out
      8: { cellWidth: 25 }, // Date
      9: { cellWidth: 20 }  // Status
    }
  });
  
  // Generate filename
  const now = new Date();
  const filename = `Attendance_Report_${now.getFullYear()}_${(now.getMonth()+1).toString().padStart(2,'0')}_${now.getDate().toString().padStart(2,'0')}.pdf`;
  
  // Download file
  doc.save(filename);
}

// Print function enhancement
function printReport() {
  window.print();
}

// Add smooth scrolling for better UX
document.addEventListener('DOMContentLoaded', function() {
  // Add loading animation to buttons
  const buttons = document.querySelectorAll('.btn');
  buttons.forEach(button => {
    button.addEventListener('click', function() {
      if (this.onclick && this.onclick.toString().includes('export')) {
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        setTimeout(() => {
          this.innerHTML = this.innerHTML.replace('fa-spinner fa-spin', 'fa-check');
        }, 1000);
      }
    });
  });
});
</script>

</body>
</html>