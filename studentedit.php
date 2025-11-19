<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$userID = $_SESSION['user_id'];  // For activity log

// Get student ID
if (!isset($_GET['id'])) {
    header("Location: studentslist.php");
    exit;
}

$studentID = trim($_GET['id']);

// Fetch student info
$stmt = $mysqli->prepare("SELECT * FROM students WHERE studentID = ? and is_active = 'YES'");
$stmt->bind_param("s", $studentID);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    die("Student not found.");
}

// Fetch class sections
$classSections = [];
$res = $mysqli->query("SELECT sectionID, sectionName FROM class_sections ORDER BY sectionName");
while ($row = $res->fetch_assoc()) {
    $classSections[] = $row;
}

// Update student info
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $RFID = $_POST['RFID'];
    $lastname = $_POST['lastname'];
    $firstname = $_POST['firstname'];
    $middlename = $_POST['middlename'];
    $birthdate = $_POST['birthdate'];
    $address = $_POST['address'];
    $classSection = $_POST['classSection'];
    $parentsname = $_POST['parentsname'];

    $picturePath = $student['picturePath']; // default old picture
    if (!empty($_FILES['picture']['name'])) {
        $uploadDir = "uploads/";
        $uploadFile = $uploadDir . basename($_FILES['picture']['name']);
        move_uploaded_file($_FILES['picture']['tmp_name'], $uploadFile);
        $picturePath = $uploadFile;
    }

    $stmt = $mysqli->prepare("UPDATE students 
                              SET RFID=?, lastname=?, firstname=?, middlename=?, birthdate=?, address=?, classSection=?, parentsname=?, picturePath=?
                              WHERE studentID=?");
    $stmt->bind_param("ssssssssss", $RFID, $lastname, $firstname, $middlename, $birthdate, $address, $classSection, $parentsname, $picturePath, $studentID);
    
    if ($stmt->execute()) {
        // Log activity
        $action = "Edited student record: ID {$studentID}";
        $logStmt = $mysqli->prepare("INSERT INTO activity_logs (userID, action) VALUES (?, ?)");
        $logStmt->bind_param("is", $userID, $action);
        $logStmt->execute();
        $logStmt->close();

        header("Location: studentslist.php");
        exit;
    } else {
        echo "Error updating record: " . $mysqli->error;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Student</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        html { scrollbar-gutter: stable; }
        body {
            background-color: #f8fafc;
        }
        
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        /* Sidebar styles provided by navbar.php */
        
        .content { flex:1; padding: 2rem; background:#f8fafc; min-width: 0; }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            background: white;
            overflow: hidden;
        }
        
        @media (max-width: 992px) { 
            .content{padding:1rem;} 
        }
    </style>
</head>
<body>

<div class="layout">
    <?php include __DIR__ . '/navbar.php'; ?>
    <div class="content">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none"><i class="fas fa-home me-1"></i>Home</a></li>
                <li class="breadcrumb-item"><a href="studentslist.php" class="text-decoration-none"><i class="fas fa-users me-1"></i>Student List</a></li>
                <li class="breadcrumb-item active" aria-current="page"><i class="fas fa-edit me-1"></i>Edit Student</li>
            </ol>
        </nav>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Student Information</h4>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row mb-3">
                        <div class="col">
                            <label><i class="fas fa-id-card me-1"></i>RFID</label>
                            <input type="text" name="RFID" class="form-control" value="<?php echo htmlspecialchars($student['RFID']); ?>" required>
                        </div>
                        <div class="col">
                            <label><i class="fas fa-user me-1"></i>Lastname</label>
                            <input type="text" name="lastname" class="form-control" value="<?php echo htmlspecialchars($student['lastname']); ?>" required>
                        </div>
                        <div class="col">
                            <label><i class="fas fa-user me-1"></i>Firstname</label>
                            <input type="text" name="firstname" class="form-control" value="<?php echo htmlspecialchars($student['firstname']); ?>" required>
                        </div>
                        <div class="col">
                            <label><i class="fas fa-user me-1"></i>Middlename</label>
                            <input type="text" name="middlename" class="form-control" value="<?php echo htmlspecialchars($student['middlename']); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-calendar me-1"></i>Birthdate</label>
                        <input type="date" name="birthdate" class="form-control" value="<?php echo htmlspecialchars($student['birthdate']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-map-marker-alt me-1"></i>Address</label>
                        <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($student['address']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-graduation-cap me-1"></i>Class Section</label>
                        <select name="classSection" class="form-control" required>
                            <option value="">-- Select Section --</option>
                            <?php foreach ($classSections as $section): ?>
                                <option value="<?php echo $section['sectionID']; ?>" 
                                    <?php if ($student['classSection'] == $section['sectionID']) echo "selected"; ?>>
                                    <?php echo htmlspecialchars($section['sectionName']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-users me-1"></i>Parent's Name</label>
                        <input type="text" name="parentsname" class="form-control" value="<?php echo htmlspecialchars($student['parentsname']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-camera me-1"></i>Picture</label><br>
                        <?php if (!empty($student['picturePath'])): ?>
                            <img src="<?php echo htmlspecialchars($student['picturePath']); ?>" style="width:80px;height:80px;object-fit:cover;border-radius:8px;" class="mb-2"><br>
                        <?php endif; ?>
                        <input type="file" name="picture" class="form-control mt-2" accept="image/*">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Student
                        </button>
                        <a href="studentslist.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>