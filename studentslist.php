<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once "config.php";
require_once __DIR__ . '/firebase_helpers.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Advanced filters
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$section_filter = isset($_GET['section']) ? trim($_GET['section']) : "";
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'lastname';
$sort_order = isset($_GET['order']) ? $_GET['order'] : 'ASC';
$per_page = isset($_GET['per_page']) && in_array($_GET['per_page'], [5, 10, 25, 50, 100]) ? (int)$_GET['per_page'] : 10;

// Pagination setup
$limit = $per_page;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Validate sort parameters
$allowed_sorts = ['studentID', 'RFID', 'lastname', 'firstname', 'birthdate', 'sectionName'];
$sort_by = in_array($sort_by, $allowed_sorts) ? $sort_by : 'lastname';
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

// Build dynamic WHERE clause
$where_conditions = ["s.is_active = 'YES'"];
$params = [];
$param_types = "";

if (!empty($search)) {
    $where_conditions[] = "(s.studentID like ? OR s.RFID LIKE ? OR s.lastname LIKE ? OR s.firstname LIKE ? OR c.sectionName LIKE ?)";
    $searchParam = "%" . $search . "%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam]);
    $param_types .= "sssss";
}

if (!empty($section_filter)) {
    $where_conditions[] = "s.classSection = ?";
    $params[] = $section_filter;
    $param_types .= "s";
}

$where_clause = implode(" AND ", $where_conditions);

if (FIREBASE_ONLY) {
    // Firebase: fetch and filter in PHP for now
    $all = firebase_fetch_all_students();
    $filtered = [];
    foreach ($all as $sid => $st) {
        if (($st['is_active'] ?? 'YES') !== 'YES') continue;
        if (!empty($search)) {
            $hay = strtolower(($st['studentID'] ?? '') . ' ' . ($st['RFID'] ?? '') . ' ' . ($st['lastname'] ?? '') . ' ' . ($st['firstname'] ?? '') . ' ' . ($st['classSection'] ?? ''));
            if (strpos($hay, strtolower($search)) === false) continue;
        }
        if (!empty($section_filter) && (string)($st['classSection'] ?? '') !== (string)$section_filter) continue;
        $st['studentID'] = $sid;
        $filtered[] = $st;
    }

    // Sorting
    usort($filtered, function($a, $b) use ($sort_by, $sort_order) {
        $va = $a[$sort_by] ?? '';
        $vb = $b[$sort_by] ?? '';
        $cmp = strcmp((string)$va, (string)$vb);
        return $sort_order === 'DESC' ? -$cmp : $cmp;
    });

    $total_rows = count($filtered);
    $total_pages = ceil(max(1, $total_rows) / $limit);
    $pageSlice = array_slice($filtered, $offset, $limit);

    // Build a fake mysqli result-like structure for rendering reuse
    $rows_arr = [];
    foreach ($pageSlice as $st) {
        $rows_arr[] = [
            'studentID' => $st['studentID'] ?? '',
            'RFID' => $st['RFID'] ?? '',
            'lastname' => $st['lastname'] ?? '',
            'firstname' => $st['firstname'] ?? '',
            'middlename' => $st['middlename'] ?? '',
            'birthdate' => $st['birthdate'] ?? '',
            'address' => $st['address'] ?? '',
            'classSection' => $st['classSection'] ?? '',
            'parentsname' => $st['parentsname'] ?? '',
            'picturePath' => $st['picturePath'] ?? '',
            'sectionName' => $st['classSection'] ?? '',
        ];
    }
    // Shim: create an ArrayIterator with fetch_assoc()-like usage
    $result = new class($rows_arr) {
        private $rows; private $i = 0;
        function __construct($r){ $this->rows=$r; }
        function fetch_assoc(){ return $this->rows[$this->i++] ?? null; }
        function __get($n){ if($n==='num_rows') return count($this->rows); }
    };
    $stats = [
        'total_students' => $total_rows,
        'total_sections' => count(array_unique(array_map(function($r){ return $r['classSection'] ?? ''; }, $filtered))),
        'students_with_photos' => count(array_filter($filtered, function($r){ return !empty($r['picturePath']); })),
    ];
    $sections = array_values(array_map(function($s){ return ['sectionID'=>$s,'sectionName'=>$s]; }, array_unique(array_map(function($r){ return $r['classSection'] ?? ''; }, $all))));
} else {
    // MySQL path
    // Count total rows
    $count_sql = "SELECT COUNT(*) AS total FROM students s
                  LEFT JOIN class_sections c ON s.classSection = c.sectionID
                  WHERE " . $where_clause;

    $stmt = $mysqli->prepare($count_sql);
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }
    $stmt->execute();
    $count_result = $stmt->get_result();
    $total_rows = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total_rows / $limit);
    $stmt->close();

    // Fetch Students
    $sql = "SELECT s.studentID, s.RFID, s.lastname, s.firstname, s.middlename, s.birthdate, s.address, 
                   s.classSection, s.parentsname, s.picturePath, c.sectionName 
            FROM students s
            LEFT JOIN class_sections c ON s.classSection = c.sectionID
            WHERE " . $where_clause . "
            ORDER BY " . $sort_by . " " . $sort_order . "
            LIMIT ? OFFSET ?";

    $stmt = $mysqli->prepare($sql);
    $all_params = array_merge($params, [$limit, $offset]);
    $all_param_types = $param_types . "ii";
    $stmt->bind_param($all_param_types, ...$all_params);
    $stmt->execute();
    $result = $stmt->get_result();

    // Get statistics
    $stats_sql = "SELECT 
        COUNT(*) as total_students,
        COUNT(DISTINCT s.classSection) as total_sections,
        COUNT(CASE WHEN s.picturePath IS NOT NULL AND s.picturePath != '' THEN 1 END) as students_with_photos
        FROM students s 
        WHERE s.is_active = 'YES'";
    $stats_result = $mysqli->query($stats_sql);
    $stats = $stats_result->fetch_assoc();

    // Sections
    $sections_sql = "SELECT sectionID, sectionName FROM class_sections ORDER BY sectionName";
    $sections_result = $mysqli->query($sections_sql);
    $sections = [];
    while ($row = $sections_result->fetch_assoc()) {
        $sections[] = $row;
    }
}

// Stats and sections are already prepared above in both Firebase and MySQL paths
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Students List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<style>
html { scrollbar-gutter: stable; }
.content { padding: 1.5rem; }
@media (max-width: 992px) { .content { padding: 1rem; } }
.content { min-width: 0; }
.breadcrumb-custom { background: transparent; padding: 0; margin-bottom: 1.5rem; }
.breadcrumb-custom .breadcrumb-item + .breadcrumb-item::before { content: "›"; color: #6b7280; }
</style>

<div class="layout">
	<?php include __DIR__ . '/navbar.php'; ?>
	<!-- Main Content -->
	<div class="content">
		<nav aria-label="breadcrumb" class="breadcrumb-custom">
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none"><i class="fas fa-home me-1"></i>Home</a></li>
				<li class="breadcrumb-item active" aria-current="page"><i class="fas fa-users me-1"></i>Student List</li>
			</ol>
		</nav>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="mb-1 fw-bold">Students Management</h1>
            <p class="text-muted mb-0">Comprehensive student database with advanced filtering and management tools</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="exportData('csv')"><i class="bi bi-download me-1"></i>Export CSV</button>
            <a href="studentregistration.php" class="btn btn-success"><i class="bi bi-person-plus me-1"></i>Add New Student</a>
        </div>
    </div>

    <!-- Advanced Search and Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-funnel me-2"></i>Advanced Search & Filters
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" id="searchForm">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" name="search" id="search" class="form-control" 
                               placeholder="Search by RFID, Name, or Section" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="section" class="form-label">Class Section</label>
                        <select name="section" id="section" class="form-select">
                            <option value="">All Sections</option>
                            <?php foreach ($sections as $section): ?>
                                <option value="<?= $section['sectionID'] ?>" <?= $section_filter == $section['sectionID'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($section['sectionName']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="sort" class="form-label">Sort By</label>
                        <select name="sort" id="sort" class="form-select">
                            <option value="lastname" <?= $sort_by == 'lastname' ? 'selected' : '' ?>>Last Name</option>
                            <option value="firstname" <?= $sort_by == 'firstname' ? 'selected' : '' ?>>First Name</option>
                            <option value="studentID" <?= $sort_by == 'studentID' ? 'selected' : '' ?>>Student ID</option>
                            <option value="RFID" <?= $sort_by == 'RFID' ? 'selected' : '' ?>>RFID</option>
                            <option value="birthdate" <?= $sort_by == 'birthdate' ? 'selected' : '' ?>>Birth Date</option>
                            <option value="sectionName" <?= $sort_by == 'sectionName' ? 'selected' : '' ?>>Section</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="order" class="form-label">Order</label>
                        <select name="order" id="order" class="form-select">
                            <option value="ASC" <?= $sort_order == 'ASC' ? 'selected' : '' ?>>Ascending</option>
                            <option value="DESC" <?= $sort_order == 'DESC' ? 'selected' : '' ?>>Descending</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label for="per_page" class="form-label">Per Page</label>
                        <select name="per_page" id="per_page" class="form-select">
                            <option value="5" <?= $per_page == 5 ? 'selected' : '' ?>>5</option>
                            <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10</option>
                            <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25</option>
                            <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50</option>
                            <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100</option>
                        </select>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary me-2"><i class="bi bi-search me-1"></i>Search</button>
                        <a href="studentslist.php" class="btn btn-outline-secondary me-2"><i class="bi bi-arrow-clockwise me-1"></i>Reset</a>
                        <button type="button" class="btn btn-outline-info" onclick="toggleBulkActions()"><i class="bi bi-check2-square me-1"></i>Bulk Actions</button>
                    </div>
                </div>
    </form>
        </div>
    </div>

    <!-- Bulk Actions Panel -->
    <div id="bulkActionsPanel" class="card mb-3" style="display: none;">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="fw-semibold">Bulk Actions:</span>
                    <span id="selectedCount" class="badge bg-primary ms-2">0 selected</span>
                </div>
                <div>
                    <button class="btn btn-sm btn-outline-danger me-2" onclick="bulkDelete()"><i class="bi bi-trash me-1"></i>Delete Selected</button>
                    <button class="btn btn-sm btn-outline-primary" onclick="bulkExport()"><i class="bi bi-download me-1"></i>Export Selected</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">
                    <i class="bi bi-people me-2"></i>Students List
                    <span class="badge bg-primary ms-2"><?= $total_rows ?> Total</span>
                </h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted">Showing <?= $offset + 1 ?>-<?= min($offset + $limit, $total_rows) ?> of <?= $total_rows ?></small>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-secondary" onclick="selectAll()"><i class="bi bi-check-all"></i> All</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="selectNone()"><i class="bi bi-x"></i> None</button>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
    <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="40">
                                <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()">
                            </th>
                            <th>
                                <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'studentID', 'order' => $sort_by == 'studentID' && $sort_order == 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                                   class="text-decoration-none text-dark">
                                    <i class="bi bi-hash me-1"></i>ID
                                    <?php if ($sort_by == 'studentID'): ?>
                                        <i class="bi bi-arrow-<?= $sort_order == 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'RFID', 'order' => $sort_by == 'RFID' && $sort_order == 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                                   class="text-decoration-none text-dark">
                                    <i class="bi bi-credit-card me-1"></i>RFID
                                    <?php if ($sort_by == 'RFID'): ?>
                                        <i class="bi bi-arrow-<?= $sort_order == 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'lastname', 'order' => $sort_by == 'lastname' && $sort_order == 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                                   class="text-decoration-none text-dark">
                                    <i class="bi bi-person me-1"></i>Name
                                    <?php if ($sort_by == 'lastname'): ?>
                                        <i class="bi bi-arrow-<?= $sort_order == 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'birthdate', 'order' => $sort_by == 'birthdate' && $sort_order == 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                                   class="text-decoration-none text-dark">
                                    <i class="bi bi-calendar me-1"></i>Birthdate
                                    <?php if ($sort_by == 'birthdate'): ?>
                                        <i class="bi bi-arrow-<?= $sort_order == 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th><i class="bi bi-geo-alt me-1"></i>Address</th>
                            <th>
                                <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'sectionName', 'order' => $sort_by == 'sectionName' && $sort_order == 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                                   class="text-decoration-none text-dark">
                                    <i class="bi bi-building me-1"></i>Class Section
                                    <?php if ($sort_by == 'sectionName'): ?>
                                        <i class="bi bi-arrow-<?= $sort_order == 'ASC' ? 'up' : 'down' ?>"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th><i class="bi bi-person-badge me-1"></i>Parent's Name</th>
                            <th><i class="bi bi-image me-1"></i>Picture</th>
                            <th><i class="bi bi-gear me-1"></i>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <input type="checkbox" class="student-checkbox" value="<?= $row['studentID'] ?>" onchange="updateBulkActions()">
                        </td>
                        <td>
                            <span class="fw-semibold text-primary"><?= htmlspecialchars($row['studentID']) ?></span>
                        </td>
                        <td>
                            <code class="bg-light px-2 py-1 rounded"><?= htmlspecialchars($row['RFID']) ?></code>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if (!empty($row['picturePath'])): ?>
                                    <img src="<?= htmlspecialchars($row['picturePath']) ?>" alt="Student Picture" 
                                         class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-secondary rounded-circle me-2 d-flex align-items-center justify-content-center" 
                                         style="width: 32px; height: 32px;">
                                        <i class="bi bi-person text-white"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($row['lastname'] . ', ' . $row['firstname']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($row['middlename']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php 
                            $birthdate = new DateTime($row['birthdate']);
                            $age = $birthdate->diff(new DateTime())->y;
                            ?>
                            <div>
                                <div><?= $birthdate->format('M j, Y') ?></div>
                                <small class="text-muted"><?= $age ?> years old</small>
                            </div>
                        </td>
                        <td>
                            <div class="text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($row['address']) ?>">
                                <?= htmlspecialchars($row['address']) ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-info"><?= htmlspecialchars($row['sectionName']) ?></span>
                        </td>
                        <td>
                            <div class="text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($row['parentsname']) ?>">
                                <?= htmlspecialchars($row['parentsname']) ?>
                            </div>
                        </td>
                        <td>
                            <?php if (!empty($row['picturePath'])): ?>
                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle me-1"></i>Available
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning">
                                    <i class="bi bi-exclamation-circle me-1"></i>Missing
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="studentedit.php?id=<?= $row['studentID'] ?>" class="btn btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                <a href="studentdelete.php?id=<?= $row['studentID'] ?>" class="btn btn-outline-danger" title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this student?');"><i class="bi bi-trash"></i></a>
                                <button class="btn btn-outline-info" title="View Details" onclick="viewStudentDetails('<?= $row['studentID'] ?>')"><i class="bi bi-eye"></i></button>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="10" class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    No students found.
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
            </div>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <nav aria-label="Page navigation" class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $page - 1 ?>"><i class="bi bi-chevron-left"></i> Previous</a>
                </li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $page + 1 ?>">Next <i class="bi bi-chevron-right"></i></a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php endif; ?>

</div>
</div>

<!-- Student Details Modal -->
<div class="modal fade" id="studentDetailsModal" tabindex="-1" aria-labelledby="studentDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="studentDetailsModalLabel">Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="studentDetailsContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="editStudentBtn">Edit Student</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Bulk Actions Functionality
function toggleBulkActions() {
    const panel = document.getElementById('bulkActionsPanel');
    const isVisible = panel.style.display !== 'none';
    panel.style.display = isVisible ? 'none' : 'block';
    
    if (!isVisible) {
        // Show checkboxes
        document.querySelectorAll('.student-checkbox').forEach(cb => {
            cb.style.display = 'block';
        });
        document.getElementById('selectAllCheckbox').style.display = 'block';
    }
}

function updateBulkActions() {
    const checkboxes = document.querySelectorAll('.student-checkbox:checked');
    const count = checkboxes.length;
    document.getElementById('selectedCount').textContent = count + ' selected';
    
    const panel = document.getElementById('bulkActionsPanel');
    panel.style.display = count > 0 ? 'block' : 'none';
}

function toggleSelectAll() {
    const selectAll = document.getElementById('selectAllCheckbox');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    
    checkboxes.forEach(cb => {
        cb.checked = selectAll.checked;
    });
    
    updateBulkActions();
}

function selectAll() {
    document.querySelectorAll('.student-checkbox').forEach(cb => {
        cb.checked = true;
    });
    document.getElementById('selectAllCheckbox').checked = true;
    updateBulkActions();
}

function selectNone() {
    document.querySelectorAll('.student-checkbox').forEach(cb => {
        cb.checked = false;
    });
    document.getElementById('selectAllCheckbox').checked = false;
    updateBulkActions();
}

function bulkDelete() {
    const selected = Array.from(document.querySelectorAll('.student-checkbox:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select students to delete.');
        return;
    }
    
    if (confirm(`Are you sure you want to delete ${selected.length} student(s)?`)) {
        // Implement bulk delete functionality
        console.log('Bulk delete:', selected);
        alert('Bulk delete functionality would be implemented here.');
    }
}

function bulkExport() {
    const selected = Array.from(document.querySelectorAll('.student-checkbox:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select students to export.');
        return;
    }
    
    // Implement bulk export functionality
    console.log('Bulk export:', selected);
    alert('Bulk export functionality would be implemented here.');
}

function exportData(format) {
    // Get current filter parameters
    const params = new URLSearchParams(window.location.search);
    params.set('export', format);
    
    // Create download link
    const link = document.createElement('a');
    link.href = 'export_students.php?' + params.toString();
    link.download = `students_${new Date().toISOString().split('T')[0]}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function viewStudentDetails(studentId) {
    // Load student details via AJAX
    fetch(`get_student_details.php?id=${studentId}`)
        .then(response => response.text())
        .then(data => {
            document.getElementById('studentDetailsContent').innerHTML = data;
            document.getElementById('editStudentBtn').onclick = () => {
                window.location.href = `studentedit.php?id=${studentId}`;
            };
            new bootstrap.Modal(document.getElementById('studentDetailsModal')).show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading student details.');
        });
}

// Auto-submit form when per_page changes
document.getElementById('per_page').addEventListener('change', function() {
    document.getElementById('searchForm').submit();
});

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

</body>
</html>