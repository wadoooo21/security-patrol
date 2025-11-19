<?php
// New, consistent sidebar (single source of truth)
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

$current = basename($_SERVER['PHP_SELF']);
$fullname = htmlspecialchars($_SESSION['fullname'] ?? ($_SESSION['username'] ?? 'User'));
$role = $_SESSION['role'] ?? '';

function is_active($files) {
	$cur = basename($_SERVER['PHP_SELF']);
	if (!is_array($files)) { $files = [$files]; }
	return in_array($cur, $files, true) ? 'active' : '';
}
?>
<aside class="app-sidenav">
	<div class="sidenav-header">
		<a href="dashboard.php" class="brand">
			<i class="bi bi-upc-scan me-2"></i><span>RFID Attendance</span>
		</a>
	</div>
	<nav class="sidenav-nav">
		<a class="nav-link <?php echo is_active(['dashboard.php']); ?>" href="dashboard.php">
			<i class="bi bi-house-door"></i><span>Dashboard</span>
		</a>
		<a class="nav-link <?php echo is_active(['attendancereport.php']); ?>" href="attendancereport.php">
			<i class="bi bi-clipboard-data"></i><span>Reports</span>
		</a>
		<a class="nav-link <?php echo is_active(['attendance_viewer.php']); ?>" href="attendance_viewer.php">
			<i class="bi bi-broadcast-pin"></i><span>Realtime Viewer</span>
		</a>
		<?php if ($role === 'admin'): ?>
		<div class="section-title">Admin</div>
		<a class="nav-link <?php echo is_active(['studentregistration.php']); ?>" href="studentregistration.php">
			<i class="bi bi-person-plus"></i><span>Student Registration</span>
		</a>
		<a class="nav-link <?php echo is_active(['studentslist.php']); ?>" href="studentslist.php">
			<i class="bi bi-people"></i><span>Student List</span>
		</a>
		<a class="nav-link <?php echo is_active(['backuprestore.php']); ?>" href="backuprestore.php">
			<i class="bi bi-hdd-stack"></i><span>Backup & Restore</span>
		</a>
		<a class="nav-link <?php echo is_active(['activitylogs.php']); ?>" href="activitylogs.php">
			<i class="bi bi-activity"></i><span>Activity Logs</span>
		</a>
		<?php endif; ?>
	</nav>
	<div class="sidenav-footer">
		<div class="user">
			<i class="bi bi-person-circle"></i><span><?php echo $fullname; ?></span>
		</div>
		<a class="btn btn-outline-light w-100 mt-2" href="logout.php">
			<i class="bi bi-box-arrow-right"></i><span>Logout</span>
		</a>
	</div>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</aside>

<style>
/* Professional, consistent sidebar - scoped and immune to page CSS */
.app-sidenav {
	font: 500 14px/1.25 system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", "Liberation Sans", sans-serif !important;
	width: 260px;
	background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
	color: #e5e7eb;
	position: sticky; top: 0;
	height: 100vh;
	padding: 0.75rem 0;
	box-shadow: 2px 0 12px rgba(0,0,0,0.2);
	z-index: 100;
}
.app-sidenav * { font-size: 14px !important; }
.app-sidenav .sidenav-header { padding: 0.25rem 0.25rem 0 0.25rem; }
.app-sidenav .brand {
	display: flex; align-items: center; gap: .5rem;
	font-weight: 700; color: #fff; text-decoration: none;
	padding: 0.5rem 1rem 1rem 1rem;
}
.app-sidenav .sidenav-nav { display: flex; flex-direction: column; gap: 0.125rem; }
.app-sidenav .nav-link {
	display: flex; align-items: center; gap: .6rem;
	color: #e5e7eb; text-decoration: none;
	padding: 0.6rem 1rem !important;
	border-left: 3px solid transparent;
	transition: background .2s ease, transform .2s ease, border-color .2s ease;
}
.app-sidenav .nav-link i { font-size: 16px !important; }
.app-sidenav .nav-link span { flex: 1; white-space: nowrap; }
.app-sidenav .nav-link:hover,
.app-sidenav .nav-link.active { background: rgba(255,255,255,0.08); color: #fff; border-left-color: #0d6efd; }
.app-sidenav .section-title {
	color: #9ca3af; text-transform: uppercase; letter-spacing: .08em;
	padding: 0.75rem 1rem 0.25rem 1rem; font-weight: 600;
}
.app-sidenav .sidenav-footer { margin-top: auto; padding: 0.75rem 1rem; border-top: 1px solid rgba(255,255,255,0.08); }
.app-sidenav .user { display: flex; align-items: center; gap: .5rem; opacity: .9; }
.app-sidenav .btn { display: inline-flex; align-items: center; gap: .5rem; font-weight: 600; }

/* Kill Bootstrap/font utility leaks inside the sidebar */
.app-sidenav [class*="fs-"],
.app-sidenav [style*="font-size"],
.app-sidenav .nav-link *,
.app-sidenav .btn * { font-size: 14px !important; line-height: 1.25 !important; }

/* Minimal layout helper */
.layout { display: flex; min-height: 100vh; }
.content { flex: 1; }

@media (max-width: 992px) { .app-sidenav { display: none; } }
</style>
