<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/firebase_helpers.php';

header('Content-Type: text/html; charset=UTF-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo '<div class="alert alert-warning m-0">Session expired. Please <a href="index.php">log in</a> again.</div>';
    exit;
}

$id = isset($_GET['id']) ? trim($_GET['id']) : '';
if ($id === '') {
    http_response_code(400);
    echo '<div class="alert alert-danger m-0">Missing student ID.</div>';
    exit;
}

if (FIREBASE_ONLY) {
    $all = firebase_fetch_all_students();
    $student = $all[$id] ?? null;
    if ($student) {
        $student['studentID'] = $id;
        $student['sectionName'] = $student['classSection'] ?? '';
    }
} else {
    $stmt = $mysqli->prepare("SELECT s.studentID, s.RFID, s.lastname, s.firstname, s.middlename, s.birthdate, s.address, s.parentsname, s.picturePath, c.sectionName
                               FROM students s
                               LEFT JOIN class_sections c ON s.classSection = c.sectionID
                               WHERE s.studentID = ? LIMIT 1");
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $student = $res ? $res->fetch_assoc() : null;
    $stmt->close();
}

if (!$student) {
    http_response_code(404);
    echo '<div class="alert alert-danger m-0">Student not found.</div>';
    exit;
}

$fullName = htmlspecialchars($student['lastname'] . ', ' . $student['firstname'] . ' ' . ($student['middlename'] ?? ''));
$birth = !empty($student['birthdate']) ? date('M j, Y', strtotime($student['birthdate'])) : '—';
$age = !empty($student['birthdate']) ? (new DateTime($student['birthdate']))->diff(new DateTime())->y : '—';
$picture = htmlspecialchars($student['picturePath'] ?: '');
$rfid = htmlspecialchars($student['RFID']);
$address = htmlspecialchars($student['address']);
$parent = htmlspecialchars($student['parentsname']);
$section = htmlspecialchars($student['sectionName'] ?: '—');
?>
<div class="row g-3">
  <div class="col-md-4 text-center">
    <?php if ($picture): ?>
      <img src="<?= $picture ?>" alt="Student Photo" class="img-fluid rounded" style="max-height:220px;object-fit:cover;">
    <?php else: ?>
      <div class="bg-light border rounded d-flex align-items-center justify-content-center" style="height:220px;">
        <i class="bi bi-person fs-1 text-muted"></i>
      </div>
    <?php endif; ?>
  </div>
  <div class="col-md-8">
    <h5 class="mb-1"><?= $fullName ?></h5>
    <div class="mb-2 text-muted">ID: <span class="fw-semibold"><?= htmlspecialchars($student['studentID']) ?></span></div>
    <div class="mb-3">
      <span class="badge bg-secondary me-2"><i class="bi bi-credit-card me-1"></i>RFID: <?= $rfid ?></span>
      <span class="badge bg-info"><i class="bi bi-building me-1"></i>Section: <?= $section ?></span>
    </div>
    <dl class="row mb-0">
      <dt class="col-sm-4">Birthdate</dt>
      <dd class="col-sm-8"><?= $birth ?> (<?= $age ?> yrs)</dd>
      <dt class="col-sm-4">Address</dt>
      <dd class="col-sm-8"><?= $address ?></dd>
      <dt class="col-sm-4">Parent's Name</dt>
      <dd class="col-sm-8"><?= $parent ?></dd>
    </dl>
  </div>
</div>

