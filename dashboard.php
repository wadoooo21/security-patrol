<?php
session_start();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once "config.php";
require_once __DIR__ . '/firebase_helpers.php';

$username = $_SESSION['username'];
$fullname = $_SESSION['fullname'];
$role = $_SESSION['role']; // e.g. "admin", "user"

// Metrics
$total_students = 0;
$total_attendance = 0;
$attendance_by_class = [];
$sections = [];
$totalStudentsData = [];
$attendedStudentsData = [];

if (FIREBASE_ONLY) {
    $students = firebase_fetch_all_students();
    $total_students = count($students);

    // Build sections and counts
    $sectionToStudents = [];
    foreach ($students as $sid => $s) {
        $sec = (string)($s['classSection'] ?? 'Unassigned');
        if ($sec === '') { $sec = 'Unassigned'; }
        $sectionToStudents[$sec] = ($sectionToStudents[$sec] ?? 0) + 1;
    }

    // Attendance by day per student
    $db = getFirebaseDatabase();
    $attendanceTree = $db ? ($db->getReference('attendance')->getValue() ?: []) : [];
    $today = date('Y-m-d');
    $today_attendance = 0;

    // Compute totals and by class
    $sectionToAttended = [];
    foreach ($attendanceTree as $sid => $days) {
        // count total attendance rows
        $total_attendance += is_array($days) ? count($days) : 0;
        // today attendance
        if (isset($days[$today])) { $today_attendance++; }
        // section mapping
        $sec = (string)($students[$sid]['classSection'] ?? 'Unassigned');
        if ($sec === '') { $sec = 'Unassigned'; }
        $sectionToAttended[$sec] = ($sectionToAttended[$sec] ?? 0) + 1;
    }

    // Build arrays for UI
    ksort($sectionToStudents);
    foreach ($sectionToStudents as $sec => $count) {
        $sections[] = $sec;
        $totalStudentsData[] = (int)$count;
        $attended = (int)($sectionToAttended[$sec] ?? 0);
        $attendedStudentsData[] = $attended;
        $attendance_by_class[] = [
            'sectionName' => $sec,
            'total_students' => $count,
            'attended_students' => $attended,
        ];
    }
} else {
    // MySQL fallback
    if ($stmt = $mysqli->prepare("SELECT COUNT(*) FROM students")) {
        $stmt->execute(); $stmt->bind_result($total_students); $stmt->fetch(); $stmt->close();
    }
    if ($stmt = $mysqli->prepare("SELECT COUNT(*) FROM attendance")) {
        $stmt->execute(); $stmt->bind_result($total_attendance); $stmt->fetch(); $stmt->close();
    }
    $query = "
        SELECT c.sectionName, COUNT(DISTINCT s.studentID) AS total_students, COUNT(DISTINCT a.studentID) AS attended_students
        FROM class_sections c
        LEFT JOIN students s ON s.classSection = c.sectionID
        LEFT JOIN attendance a ON a.studentID = s.studentID
        GROUP BY c.sectionID, c.sectionName
        ORDER BY c.sectionName
    ";
    if ($result = $mysqli->query($query)) {
        while ($row = $result->fetch_assoc()) { $attendance_by_class[] = $row; }
        $result->free();
    }
}

if (!FIREBASE_ONLY) {
    foreach ($attendance_by_class as $row) {
        $sections[] = $row['sectionName'];
        $totalStudentsData[] = (int)$row['total_students'];
        $attendedStudentsData[] = (int)$row['attended_students'];
    }
}

// Recent activity (last 8)
$recent_activity = [];
if (!FIREBASE_ONLY && $mysqli && ($stmt = $mysqli->prepare("SELECT al.action, al.timestamp, u.username FROM activity_logs al JOIN users u ON al.userID = u.userID ORDER BY al.timestamp DESC LIMIT 8"))) {
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) { $recent_activity[] = $r; }
    $stmt->close();
}

// Calculate attendance rate
$total_attendance_rate = 0;
if ($total_students > 0) {
    $total_attendance_rate = round(($total_attendance / $total_students) * 100, 1);
}

if (!FIREBASE_ONLY && $mysqli) {
    $today = date('Y-m-d');
    $today_attendance = 0;
    if ($stmt = $mysqli->prepare("SELECT COUNT(*) FROM attendance WHERE DATE(scanDate) = ?")) {
        $stmt->bind_param("s", $today);
        $stmt->execute();
        $stmt->bind_result($today_attendance);
        $stmt->fetch();
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
         <style>
       .kpi-card {
         display: flex;
         align-items: center;
         gap: 1.25rem;
         padding: 1.5rem;
         border-radius: 12px;
         border: 1px solid #e5e7eb;
         background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
         transition: all 0.3s ease;
         position: relative;
         overflow: hidden;
       }
       .kpi-card:hover {
         transform: translateY(-2px);
         box-shadow: 0 8px 25px rgba(0,0,0,0.1);
       }
       .kpi-card::before {
         content: '';
         position: absolute;
         top: 0;
         left: 0;
         right: 0;
         height: 3px;
         background: linear-gradient(90deg, #0d6efd, #10b981);
       }
       .kpi-icon {
         width: 56px; height: 56px;
         display: inline-flex; align-items: center; justify-content: center;
         border-radius: 12px; color: #fff;
         font-size: 1.5rem;
         box-shadow: 0 4px 12px rgba(0,0,0,0.15);
       }
       .kpi-title { 
         margin: 0; 
         font-size: 0.875rem; 
         color: #6b7280; 
         font-weight: 500;
         text-transform: uppercase;
         letter-spacing: 0.5px;
       }
       .kpi-value { 
         margin: 0; 
         font-size: 2rem; 
         font-weight: 700; 
         color: #111827;
         line-height: 1.2;
       }
       .kpi-trend {
         font-size: 0.75rem;
         color: #10b981;
         font-weight: 600;
       }
       .card-elevated { 
         box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 6px 20px rgba(0,0,0,0.08);
         border: 1px solid #f1f5f9;
         transition: all 0.3s ease;
       }
       .card-elevated:hover {
         box-shadow: 0 4px 12px rgba(0,0,0,0.1);
       }
       .section-heading { 
         font-weight: 700; 
         color: #111827;
         font-size: 1.25rem;
       }
       .subtext { 
         color: #6b7280; 
         font-size: 1rem;
         font-weight: 400;
       }
       .chart-card { 
         background: #fff; 
         border: 1px solid #f1f5f9; 
         border-radius: 12px; 
         padding: 1.5rem;
         box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 6px 20px rgba(0,0,0,0.08);
       }
       .table-card { 
         background: #fff; 
         border: 1px solid #f1f5f9; 
         border-radius: 12px;
         overflow: hidden;
       }
       .stats-grid {
         display: grid;
         grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
         gap: 1.5rem;
         margin-bottom: 2rem;
       }
       .activity-item {
         padding: 1rem;
         border-left: 3px solid #0d6efd;
         background: #f8fafc;
         border-radius: 0 8px 8px 0;
         margin-bottom: 0.75rem;
       }
       .activity-item:last-child {
         margin-bottom: 0;
       }
       .breadcrumb-custom {
         background: transparent;
         padding: 0;
         margin-bottom: 1.5rem;
       }
       .breadcrumb-custom .breadcrumb-item + .breadcrumb-item::before {
         content: "›";
         color: #6b7280;
       }
       .table th {
         background: #f8fafc !important;
         border-bottom: 2px solid #e5e7eb;
         font-weight: 600;
         color: #374151;
       }
       .progress-mini {
         height: 6px;
         border-radius: 3px;
         background: #e5e7eb;
         overflow: hidden;
       }
       .progress-mini .progress-bar {
         height: 100%;
         border-radius: 3px;
         transition: width 0.6s ease;
       }
     </style>
</head>
<body>

<style>
.content { flex: 1; padding: 1.5rem; background: #f8fafc; }
@media (max-width: 992px) { .content { padding: 1rem; } }
</style>

<div class="layout">
	<?php include __DIR__ . '/navbar.php'; ?>
	<!-- Main Content -->
	<div class="content">
		<nav aria-label="breadcrumb" class="breadcrumb-custom">
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none"><i class="fas fa-home me-1"></i>Home</a></li>
				<li class="breadcrumb-item active" aria-current="page"><i class="fas fa-chart-line me-1"></i>Dashboard</li>
			</ol>
		</nav>

		<div class="d-flex justify-content-between align-items-center mb-4">
			<div>
				<h1 class="mb-1 fw-bold">Dashboard Overview</h1>
				<p class="subtext mb-0">Real-time insights and analytics for your RFID attendance system</p>
			</div>
			<div class="d-flex gap-2">
				<span class="badge bg-success fs-6 px-3 py-2">
					<i class="bi bi-circle-fill me-1"></i>System Online
				</span>
			</div>
		</div>

		<div class="stats-grid">
			<div class="kpi-card card-elevated">
				<div class="kpi-icon" style="background:linear-gradient(135deg, #0d6efd, #0ea5e9)">
					<i class="bi bi-people-fill"></i>
				</div>
				<div class="flex-grow-1">
					<p class="kpi-title">Total Students</p>
					<p class="kpi-value"><?php echo number_format($total_students); ?></p>
					<p class="kpi-trend mb-0">
						<i class="bi bi-arrow-up me-1"></i>Active registrations
					</p>
				</div>
			</div>
			
			<div class="kpi-card card-elevated">
				<div class="kpi-icon" style="background:linear-gradient(135deg, #10b981, #059669)">
					<i class="bi bi-clipboard-data-fill"></i>
				</div>
				<div class="flex-grow-1">
					<p class="kpi-title">Total Attendance</p>
					<p class="kpi-value"><?php echo number_format($total_attendance); ?></p>
					<p class="kpi-trend mb-0">
						<i class="bi bi-arrow-up me-1"></i><?php echo $total_attendance_rate; ?>% rate
					</p>
				</div>
			</div>
			
			<div class="kpi-card card-elevated">
				<div class="kpi-icon" style="background:linear-gradient(135deg, #f59e0b, #d97706)">
					<i class="bi bi-calendar-check-fill"></i>
				</div>
				<div class="flex-grow-1">
					<p class="kpi-title">Today's Attendance</p>
					<p class="kpi-value"><?php echo number_format($today_attendance); ?></p>
					<p class="kpi-trend mb-0">
						<i class="bi bi-clock me-1"></i>Live tracking
					</p>
				</div>
			</div>
			
			<div class="kpi-card card-elevated">
				<div class="kpi-icon" style="background:linear-gradient(135deg, #6366f1, #8b5cf6)">
					<i class="bi bi-building"></i>
				</div>
				<div class="flex-grow-1">
					<p class="kpi-title">Active Sections</p>
					<p class="kpi-value"><?php echo count($sections); ?></p>
					<p class="kpi-trend mb-0">
						<i class="bi bi-check-circle me-1"></i>All operational
					</p>
				</div>
			</div>
		</div>

		<div class="table-card mb-4">
			<div class="p-3 border-bottom bg-light">
				<div class="d-flex justify-content-between align-items-center">
					<h5 class="section-heading mb-0">
						<i class="bi bi-table me-2"></i>Attendance by Class Section
					</h5>
					<span class="badge bg-primary"><?php echo count($attendance_by_class); ?> Sections</span>
				</div>
			</div>
			<div class="table-responsive">
				<table class="table table-hover mb-0">
					<thead>
						<tr>
							<th>Class Section</th>
							<th>Total Students</th>
							<th>Students Attended</th>
							<th>Attendance Rate</th>
							<th>Status</th>
						</tr>
					</thead>
					<tbody>
						<?php if (count($attendance_by_class) > 0): ?>
							<?php foreach ($attendance_by_class as $row): ?>
								<?php 
								$attendance_rate = 0;
								if ($row['total_students'] > 0) {
									$attendance_rate = round(($row['attended_students'] / $row['total_students']) * 100, 1);
								}
								$status_color = $attendance_rate >= 80 ? 'success' : ($attendance_rate >= 60 ? 'warning' : 'danger');
								?>
								<tr>
									<td>
										<strong><?php echo htmlspecialchars($row['sectionName']); ?></strong>
									</td>
									<td><?php echo number_format($row['total_students']); ?></td>
									<td><?php echo number_format($row['attended_students']); ?></td>
									<td>
										<div class="d-flex align-items-center">
											<span class="me-2"><?php echo $attendance_rate; ?>%</span>
											<div class="progress-mini flex-grow-1" style="width: 60px;">
												<div class="progress-bar bg-<?php echo $status_color; ?>" 
													 style="width: <?php echo $attendance_rate; ?>%"></div>
											</div>
										</div>
									</td>
									<td>
										<span class="badge bg-<?php echo $status_color; ?>">
											<?php echo $attendance_rate >= 80 ? 'Excellent' : ($attendance_rate >= 60 ? 'Good' : 'Needs Attention'); ?>
										</span>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php else: ?>
							<tr><td colspan="5" class="text-center py-4 text-muted">No attendance data available.</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Two Line Charts -->
		<div class="row g-4 mb-4">
			<div class="col-12 col-lg-6">
				<div class="chart-card card-elevated">
					<div class="d-flex justify-content-between align-items-center mb-3">
						<h5 class="section-heading mb-0">
							<i class="bi bi-people me-2"></i>Student Distribution
						</h5>
						<span class="badge bg-info"><?php echo count($sections); ?> Sections</span>
					</div>
					<canvas id="totalStudentsChart" height="200"></canvas>
				</div>
			</div>
			<div class="col-12 col-lg-6">
				<div class="chart-card card-elevated">
					<div class="d-flex justify-content-between align-items-center mb-3">
						<h5 class="section-heading mb-0">
							<i class="bi bi-graph-up me-2"></i>Attendance Performance
						</h5>
						<span class="badge bg-success"><?php echo $total_attendance_rate; ?>% Avg</span>
					</div>
					<canvas id="attendedStudentsChart" height="200"></canvas>
				</div>
			</div>
		</div>

		<!-- Recent Activity at Bottom -->
		<div class="table-card card-elevated">
			<div class="p-3 border-bottom bg-light">
				<div class="d-flex justify-content-between align-items-center">
					<h5 class="section-heading mb-0">
						<i class="bi bi-activity me-2"></i>Recent Activity
					</h5>
					<span class="badge bg-secondary"><?php echo count($recent_activity); ?> Actions</span>
				</div>
			</div>
			<div class="p-3">
				<?php if (count($recent_activity) > 0): ?>
					<div class="activity-list">
						<?php foreach ($recent_activity as $log): ?>
							<div class="activity-item">
								<div class="d-flex align-items-start">
									<div class="me-3">
										<i class="bi bi-person-circle text-primary fs-4"></i>
									</div>
									<div class="flex-grow-1">
										<div class="fw-semibold text-dark"><?php echo htmlspecialchars($log['username']); ?></div>
										<div class="small text-muted mb-1">
											<i class="bi bi-clock me-1"></i>
											<?php echo date('M j, Y g:i A', strtotime($log['timestamp'])); ?>
										</div>
										<div class="text-dark"><?php echo htmlspecialchars($log['action']); ?></div>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else: ?>
					<div class="text-center py-4">
						<i class="bi bi-inbox text-muted fs-1"></i>
						<p class="text-muted mt-2 mb-0">No recent activity</p>
					</div>
				<?php endif; ?>
			</div>
		</div>

    </div>
</div>

<script>
const sections = <?php echo json_encode($sections); ?>;
const totalStudentsData = <?php echo json_encode($totalStudentsData); ?>;
const attendedStudentsData = <?php echo json_encode($attendedStudentsData); ?>;

// Total Students Chart
const totalStudentsCtx = document.getElementById('totalStudentsChart').getContext('2d');
const totalStudentsChart = new Chart(totalStudentsCtx, {
    type: 'line',
    data: {
        labels: sections,
        datasets: [{
            label: 'Total Students',
            data: totalStudentsData,
            borderColor: 'rgba(54, 162, 235, 1)',
            backgroundColor: 'rgba(54, 162, 235, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: 'rgba(54, 162, 235, 1)',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 6,
            pointHoverRadius: 8
        }]
    },
    options: {
        responsive: true,
        interaction: {
            intersect: false,
            mode: 'index'
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: 'rgba(255, 255, 255, 0.1)',
                borderWidth: 1,
                cornerRadius: 8,
                displayColors: true,
                callbacks: {
                    label: function(context) {
                        return 'Total Students: ' + context.parsed.y.toLocaleString();
                    }
                }
            }
        },
        scales: {
            x: {
                display: true,
                title: {
                    display: true,
                    text: 'Class Sections',
                    font: {
                        size: 14,
                        weight: '600'
                    }
                },
                grid: {
                    display: false
                }
            },
            y: {
                display: true,
                title: {
                    display: true,
                    text: 'Number of Students',
                    font: {
                        size: 14,
                        weight: '600'
                    }
                },
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.1)',
                    drawBorder: false
                },
                ticks: {
                    callback: function(value) {
                        return value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Attendance Performance Chart
const attendedStudentsCtx = document.getElementById('attendedStudentsChart').getContext('2d');
const attendedStudentsChart = new Chart(attendedStudentsCtx, {
    type: 'line',
    data: {
        labels: sections,
        datasets: [{
            label: 'Students Attended',
            data: attendedStudentsData,
            borderColor: 'rgba(75, 192, 192, 1)',
            backgroundColor: 'rgba(75, 192, 192, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: 'rgba(75, 192, 192, 1)',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 6,
            pointHoverRadius: 8
        }]
    },
    options: {
        responsive: true,
        interaction: {
            intersect: false,
            mode: 'index'
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: 'rgba(255, 255, 255, 0.1)',
                borderWidth: 1,
                cornerRadius: 8,
                displayColors: true,
                callbacks: {
                    label: function(context) {
                        return 'Students Attended: ' + context.parsed.y.toLocaleString();
                    }
                }
            }
        },
        scales: {
            x: {
                display: true,
                title: {
                    display: true,
                    text: 'Class Sections',
                    font: {
                        size: 14,
                        weight: '600'
                    }
                },
                grid: {
                    display: false
                }
            },
            y: {
                display: true,
                title: {
                    display: true,
                    text: 'Number of Students',
                    font: {
                        size: 14,
                        weight: '600'
                    }
                },
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.1)',
                    drawBorder: false
                },
                ticks: {
                    callback: function(value) {
                        return value.toLocaleString();
                    }
                }
            }
        }
    }
});
</script>

</body>
</html>