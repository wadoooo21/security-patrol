<?php
session_start();
require_once "config.php";
require_once __DIR__ . '/firebase_helpers.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$userID = $_SESSION['user_id']; // current logged-in user

// Fetch class sections
$class_sections = [];
if (!FIREBASE_ONLY && $mysqli) {
    $sql = "SELECT sectionID, sectionName FROM class_sections ORDER BY sectionName ASC";
    $result = $mysqli->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $class_sections[] = $row;
        }
    }
} else {
    // Build sections list from Firebase students
    $students = firebase_fetch_all_students();
    $unique = [];
    foreach ($students as $sid => $s) {
        $secId = (string)($s['classSection'] ?? '');
        $secName = $secId;
        if ($secId === '') continue;
        $unique[$secId] = $secName;
    }
    foreach ($unique as $id => $name) {
        $class_sections[] = ['sectionID' => $id, 'sectionName' => $name];
    }
}

// Initialize variables
$errors = [];
$formData = [
    'studentID' => '',
    'rfid' => '',
    'lastname' => '',
    'firstname' => '',
    'middlename' => '',
    'birthdate' => '',
    'address' => '',
    'classSection' => '',
    'parentsname' => '',
    'email' => '',
    'contact_number' => '',
    'gender' => '',
    'emergency_contact' => '',
    'emergency_relationship' => '',
    'sms_notifications_enabled' => false,
    'sms_birthday_enabled' => false
];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate input
    $formData['studentID'] = trim($_POST['studentID']);
    $formData['rfid'] = trim($_POST['rfid']);
    $formData['lastname'] = trim($_POST['lastname']);
    $formData['firstname'] = trim($_POST['firstname']);
    $formData['middlename'] = trim($_POST['middlename']);
    $formData['birthdate'] = $_POST['birthdate'];
    $formData['address'] = trim($_POST['address']);
    $formData['classSection'] = $_POST['classSection'];
    $formData['parentsname'] = trim($_POST['parentsname']);
    $formData['email'] = trim($_POST['email']);
    $formData['contact_number'] = trim($_POST['contact_number']);
    $formData['gender'] = $_POST['gender'];
    $formData['emergency_contact'] = trim($_POST['emergency_contact']);
    $formData['emergency_relationship'] = trim($_POST['emergency_relationship']);
    
    // SMS notification preferences
    $formData['sms_notifications_enabled'] = isset($_POST['sms_notifications_enabled']) ? true : false;
    $formData['sms_birthday_enabled'] = isset($_POST['sms_birthday_enabled']) ? true : false;

    // Validation
    if (empty($formData['studentID'])) {
        $errors['studentID'] = "Student ID is required";
    } elseif (strlen($formData['studentID']) < 3) {
        $errors['studentID'] = "Student ID must be at least 3 characters";
    }

    if (empty($formData['rfid'])) {
        $errors['rfid'] = "RFID is required";
    }

    if (empty($formData['lastname'])) {
        $errors['lastname'] = "Last name is required";
    } elseif (!preg_match("/^[a-zA-Z\s\-'\.]+$/", $formData['lastname'])) {
        $errors['lastname'] = "Last name contains invalid characters";
    }

    if (empty($formData['firstname'])) {
        $errors['firstname'] = "First name is required";
    } elseif (!preg_match("/^[a-zA-Z\s\-'\.]+$/", $formData['firstname'])) {
        $errors['firstname'] = "First name contains invalid characters";
    }

    if (!empty($formData['middlename']) && !preg_match("/^[a-zA-Z\s\-'\.]+$/", $formData['middlename'])) {
        $errors['middlename'] = "Middle name contains invalid characters";
    }

    if (empty($formData['birthdate'])) {
        $errors['birthdate'] = "Birthdate is required";
    } else {
        $birthDate = new DateTime($formData['birthdate']);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
        if ($age < 3 || $age > 100) {
            $errors['birthdate'] = "Please enter a valid birthdate";
        }
    }

    if (empty($formData['address'])) {
        $errors['address'] = "Address is required";
    }

    if (empty($formData['classSection'])) {
        $errors['classSection'] = "Class section is required";
    }

    if (empty($formData['parentsname'])) {
        $errors['parentsname'] = "Parent's name is required";
    }

    if (!empty($formData['email']) && !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Please enter a valid email address";
    }

    // Contact number validation - required for SMS notifications
    if (empty($formData['contact_number'])) {
        $errors['contact_number'] = "Contact number is required for SMS notifications";
    } elseif (!preg_match("/^09[0-9]{9}$/", $formData['contact_number'])) {
        $errors['contact_number'] = "Please enter a valid Philippine mobile number (e.g., 09123456789)";
    }

    if (empty($formData['gender'])) {
        $errors['gender'] = "Gender is required";
    }

    // Duplicate checks (MySQL only). In Firebase-only mode, duplicates are allowed/checked later by index.
    if (empty($errors) && !FIREBASE_ONLY && $mysqli) {
        // Check if student ID already exists
        $checkStmt = $mysqli->prepare("SELECT studentID FROM students WHERE studentID = ?");
        $checkStmt->bind_param("s", $formData['studentID']);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        if ($checkResult->num_rows > 0) {
            $errors['studentID'] = "Student ID already exists";
        }
        $checkStmt->close();

        // Check if RFID already exists
        $checkRfidStmt = $mysqli->prepare("SELECT RFID FROM students WHERE RFID = ?");
        $checkRfidStmt->bind_param("s", $formData['rfid']);
        $checkRfidStmt->execute();
        $checkRfidResult = $checkRfidStmt->get_result();
        if ($checkRfidResult->num_rows > 0) {
            $errors['rfid'] = "RFID already exists";
        }
        $checkRfidStmt->close();
    }

    // Handle picture upload
    $picturePath = null;
    if (!empty($_FILES['picture']['name'])) {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES["picture"]["name"], PATHINFO_EXTENSION));
        $allowed_extensions = array("jpg", "jpeg", "png", "gif");

        if (!in_array($file_extension, $allowed_extensions)) {
            $errors['picture'] = "Only JPG, JPEG, PNG & GIF files are allowed";
        } elseif ($_FILES["picture"]["size"] > 5000000) { // 5MB limit
            $errors['picture'] = "File size must be less than 5MB";
        } else {
        $file_name = time() . "_" . basename($_FILES["picture"]["name"]);
        $target_file = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES["picture"]["tmp_name"], $target_file)) {
            $picturePath = $target_file;
            } else {
                $errors['picture'] = "Error uploading file";
            }
        }
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        // Add columns only in MySQL mode
        if (!FIREBASE_ONLY && $mysqli) {
            $addColumns = [
                "ALTER TABLE students ADD COLUMN IF NOT EXISTS email VARCHAR(100) NULL AFTER parentsname",
                "ALTER TABLE students ADD COLUMN IF NOT EXISTS contact_number VARCHAR(20) NULL AFTER email",
                "ALTER TABLE students ADD COLUMN IF NOT EXISTS gender ENUM('Male', 'Female', 'Other') NULL AFTER contact_number",
                "ALTER TABLE students ADD COLUMN IF NOT EXISTS emergency_contact VARCHAR(100) NULL AFTER gender",
                "ALTER TABLE students ADD COLUMN IF NOT EXISTS emergency_relationship VARCHAR(50) NULL AFTER emergency_contact",
                "ALTER TABLE students ADD COLUMN IF NOT EXISTS sms_notifications_enabled BOOLEAN DEFAULT FALSE AFTER emergency_relationship",
                "ALTER TABLE students ADD COLUMN IF NOT EXISTS sms_birthday_enabled BOOLEAN DEFAULT FALSE AFTER sms_notifications_enabled"
            ];
            foreach ($addColumns as $sql) { $mysqli->query($sql); }
        }
        
        if (FIREBASE_ONLY) {
            // Write directly to Firebase only
            $firebaseStudent = [
                'studentID' => $formData['studentID'],
                'RFID' => $formData['rfid'],
                'lastname' => $formData['lastname'],
                'firstname' => $formData['firstname'],
                'middlename' => $formData['middlename'],
                'birthdate' => $formData['birthdate'],
                'address' => $formData['address'],
                'classSection' => $formData['classSection'],
                'parentsname' => $formData['parentsname'],
                'picturePath' => $picturePath,
                'email' => $formData['email'],
                'contact_number' => $formData['contact_number'],
                'gender' => $formData['gender'],
                'emergency_contact' => $formData['emergency_contact'],
                'emergency_relationship' => $formData['emergency_relationship'],
                'sms_notifications_enabled' => $formData['sms_notifications_enabled'],
                'sms_birthday_enabled' => $formData['sms_birthday_enabled']
            ];
            firebase_sync_student($firebaseStudent);
            firebase_index_rfid($formData['rfid'], $formData['studentID']);
            $success = "Student registered successfully!";
        } else {
            // MySQL insert + Firebase mirror
            $stmt = $mysqli->prepare("INSERT INTO students (studentID, RFID, lastname, firstname, middlename, birthdate, address, classSection, parentsname, picturePath, email, contact_number, gender, emergency_contact, emergency_relationship, sms_notifications_enabled, sms_birthday_enabled) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt) {
                $stmt->bind_param("sssssssssssssssss", 
                    $formData['studentID'], 
                    $formData['rfid'], 
                    $formData['lastname'], 
                    $formData['firstname'], 
                    $formData['middlename'], 
                    $formData['birthdate'], 
                    $formData['address'], 
                    $formData['classSection'], 
                    $formData['parentsname'], 
                    $picturePath,
                    $formData['email'],
                    $formData['contact_number'],
                    $formData['gender'],
                    $formData['emergency_contact'],
                    $formData['emergency_relationship'],
                    $formData['sms_notifications_enabled'],
                    $formData['sms_birthday_enabled']
                );

                if ($stmt->execute()) {
                    $success = "Student registered successfully!";
                    $firebaseStudent = [
                        'studentID' => $formData['studentID'],
                        'RFID' => $formData['rfid'],
                        'lastname' => $formData['lastname'],
                        'firstname' => $formData['firstname'],
                        'middlename' => $formData['middlename'],
                        'birthdate' => $formData['birthdate'],
                        'address' => $formData['address'],
                        'classSection' => $formData['classSection'],
                        'parentsname' => $formData['parentsname'],
                        'picturePath' => $picturePath,
                        'email' => $formData['email'],
                        'contact_number' => $formData['contact_number'],
                        'gender' => $formData['gender'],
                        'emergency_contact' => $formData['emergency_contact'],
                        'emergency_relationship' => $formData['emergency_relationship'],
                        'sms_notifications_enabled' => $formData['sms_notifications_enabled'],
                        'sms_birthday_enabled' => $formData['sms_birthday_enabled']
                    ];
                    firebase_sync_student($firebaseStudent);
                    firebase_index_rfid($formData['rfid'], $formData['studentID']);
                } else {
                    $errors['general'] = "Error: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $errors['general'] = "Database error: " . $mysqli->error;
            }
        }

        // Send/queue registration SMS if enabled
        if ($formData['sms_notifications_enabled'] && !empty($formData['contact_number'])) {
            $studentName = $formData['firstname'] . ' ' . $formData['lastname'];
            $studentId = $formData['studentID'];
            $phoneNumber = $formData['contact_number'];
            if (defined('SMS_VIA_FIREBASE') && SMS_VIA_FIREBASE) {
                $tpl = defined('SMS_REGISTRATION_TEMPLATE') ? SMS_REGISTRATION_TEMPLATE : 'Welcome {STUDENT_NAME}! Registered. Student ID: {STUDENT_ID}';
                $msg = str_replace(['{STUDENT_NAME}','{STUDENT_ID}'], [$studentName, $studentId], $tpl);
                firebase_enqueue_sms($phoneNumber, $msg, [
                    'type' => 'registration',
                    'studentId' => $studentId,
                ]);
                $success .= " Registration SMS queued via Firebase.";
            } else {
                require_once 'semaphore_sms_service.php';
                $smsService = new SemaphoreSMSService();
                $smsResult = $smsService->sendRegistrationSMS($studentName, $studentId, $phoneNumber);
                if ($smsResult['success']) {
                    $success .= " SMS notification sent to contact number.";
                } else {
                    $success .= " Note: SMS notification failed - " . $smsResult['message'];
                }
            }
        }

        // Log the activity (MySQL only)
        if (!FIREBASE_ONLY && $mysqli) {
            $action = "Registered student: {$formData['studentID']} - {$formData['lastname']}, {$formData['firstname']}";
            $logStmt = $mysqli->prepare("INSERT INTO activity_logs (userID, action) VALUES (?, ?)");
            if ($logStmt) {
                $logStmt->bind_param("is", $userID, $action);
                $logStmt->execute();
                $logStmt->close();
            }
        }

        // Clear form data after successful submission
        $formData = [
            'studentID' => '',
            'rfid' => '',
            'lastname' => '',
            'firstname' => '',
            'middlename' => '',
            'birthdate' => '',
            'address' => '',
            'classSection' => '',
            'parentsname' => '',
            'email' => '',
            'contact_number' => '',
            'gender' => '',
            'emergency_contact' => '',
            'emergency_relationship' => '',
            'sms_notifications_enabled' => false,
            'sms_birthday_enabled' => false
        ];
                
        // Clear any uploaded file preview
        if (isset($_FILES['picture']['name'])) {
            unset($_FILES['picture']);
        }
                
        // Set flag to indicate successful registration for JavaScript
        $registrationSuccess = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - RFID Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        html { scrollbar-gutter: stable; }
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background-color: #f8fafc;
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
        
        .card-header {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            border-radius: 12px 12px 0 0 !important;
            padding: 1.5rem;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
        }
        
        .form-label {
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border: none;
            border-radius: 8px;
            padding: 0.75rem 2rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        
        .btn-secondary {
            background: #6b7280;
            border: none;
            border-radius: 8px;
            padding: 0.75rem 2rem;
            font-weight: 500;
        }
        
        .alert {
            border-radius: 8px;
            border: none;
        }
        
        .invalid-feedback {
            font-size: 0.875rem;
            color: #dc3545;
        }
        
        .form-control.is-valid {
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
        }
        
        .form-control.is-invalid {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        
        .form-section {
            background: #f9fafb;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #e5e7eb;
            overflow: hidden;
        }
        
        .section-title {
            color: #374151;
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            margin-top: 0.5rem;
        }
        
        @media (max-width: 992px) { .content{padding:1rem;} }
        
        .progress-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }
        
        .step {
            display: flex;
            align-items: center;
            margin: 0 1rem;
        }
        
        .step-number {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e5e7eb;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-right: 0.5rem;
        }
        
        .step.active .step-number {
            background: #3b82f6;
            color: white;
        }
        
        .step.completed .step-number {
            background: #10b981;
            color: white;
        }
    </style>
</head>
<body>

<div class="layout">
	<?php include __DIR__ . '/navbar.php'; ?>
	<div class="content">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">
                    <i class="fas fa-user-plus me-2"></i>
                    Student Registration
                </h4>
                <p class="mb-0 mt-2 opacity-75">Register new students with comprehensive information</p>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $errors['general']; ?>
                        <button type="button" class="btn-close" data-bs-dismissible="alert"></button>
                    </div>
    <?php endif; ?>

                <form method="post" enctype="multipart/form-data" id="registrationForm">
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h5 class="section-title">
                            <i class="fas fa-info-circle me-2"></i>
                            Basic Information
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Student ID</label>
                                <input type="text" name="studentID" class="form-control <?php echo isset($errors['studentID']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['studentID']); ?>" required>
                                <?php if (isset($errors['studentID'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['studentID']; ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">RFID Number</label>
                                <input type="text" name="rfid" class="form-control <?php echo isset($errors['rfid']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['rfid']); ?>" required>
                                <?php if (isset($errors['rfid'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['rfid']; ?></div>
                                <?php endif; ?>
        </div>
        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Last Name</label>
                                <input type="text" name="lastname" class="form-control <?php echo isset($errors['lastname']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['lastname']); ?>" required>
                                <?php if (isset($errors['lastname'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['lastname']; ?></div>
                                <?php endif; ?>
        </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">First Name</label>
                                <input type="text" name="firstname" class="form-control <?php echo isset($errors['firstname']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['firstname']); ?>" required>
                                <?php if (isset($errors['firstname'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['firstname']; ?></div>
                                <?php endif; ?>
        </div>
                            <div class="col-md-4 mb-3">
            <label class="form-label">Middle Name</label>
                                <input type="text" name="middlename" class="form-control <?php echo isset($errors['middlename']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['middlename']); ?>">
                                <?php if (isset($errors['middlename'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['middlename']; ?></div>
                                <?php endif; ?>
                            </div>
        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Birthdate</label>
                                <input type="date" name="birthdate" class="form-control <?php echo isset($errors['birthdate']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['birthdate']); ?>" required>
                                <?php if (isset($errors['birthdate'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['birthdate']; ?></div>
                                <?php endif; ?>
        </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Gender</label>
                                <select name="gender" class="form-select <?php echo isset($errors['gender']) ? 'is-invalid' : ''; ?>" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?php echo $formData['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo $formData['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo $formData['gender'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                                <?php if (isset($errors['gender'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['gender']; ?></div>
                                <?php endif; ?>
        </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Class Section</label>
                                <select name="classSection" class="form-select <?php echo isset($errors['classSection']) ? 'is-invalid' : ''; ?>" required>
                <option value="">-- Select Section --</option>
                <?php foreach ($class_sections as $section): ?>
                                        <option value="<?php echo $section['sectionID']; ?>" <?php echo $formData['classSection'] == $section['sectionID'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($section['sectionName']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
                                <?php if (isset($errors['classSection'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['classSection']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div class="form-section">
                        <h5 class="section-title">
                            <i class="fas fa-address-book me-2"></i>
                            Contact Information
                        </h5>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label required-field">Complete Address</label>
                                <textarea name="address" class="form-control <?php echo isset($errors['address']) ? 'is-invalid' : ''; ?>" 
                                          rows="3" required><?php echo htmlspecialchars($formData['address']); ?></textarea>
                                <?php if (isset($errors['address'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['address']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['email']); ?>">
                                <?php if (isset($errors['email'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Contact Number</label>
                                <input type="tel" name="contact_number" class="form-control <?php echo isset($errors['contact_number']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['contact_number']); ?>" 
                                       placeholder="09123456789" required>
                                <small class="form-text text-muted">
                                    Enter parent's mobile number in Philippine format (e.g., 09123456789)
                                </small>
                                <?php if (isset($errors['contact_number'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['contact_number']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
        </div>

                    <!-- Parent/Guardian Information -->
                    <div class="form-section">
                        <h5 class="section-title">
                            <i class="fas fa-users me-2"></i>
                            Parent/Guardian Information
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Parent's Name</label>
                                <input type="text" name="parentsname" class="form-control <?php echo isset($errors['parentsname']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($formData['parentsname']); ?>" required>
                                <?php if (isset($errors['parentsname'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['parentsname']; ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Emergency Contact</label>
                                <input type="text" name="emergency_contact" class="form-control" 
                                       value="<?php echo htmlspecialchars($formData['emergency_contact']); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Relationship to Student</label>
                                <input type="text" name="emergency_relationship" class="form-control" 
                                       value="<?php echo htmlspecialchars($formData['emergency_relationship']); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- SMS Notification Preferences -->
                    <div class="form-section">
                        <h5 class="section-title">
                            <i class="fas fa-sms me-2"></i>
                            SMS Notification Preferences
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="sms_notifications_enabled" 
                                           id="sms_notifications_enabled" value="1" 
                                           <?php echo isset($formData['sms_notifications_enabled']) && $formData['sms_notifications_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sms_notifications_enabled">
                                        Enable SMS notifications for attendance
                                    </label>
                                </div>
                                <small class="form-text text-muted">
                                    Parents will receive SMS notifications when students tap their cards for time in/out
                                </small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="sms_birthday_enabled" 
                                           id="sms_birthday_enabled" value="1" 
                                           <?php echo isset($formData['sms_birthday_enabled']) && $formData['sms_birthday_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="sms_birthday_enabled">
                                        Enable birthday SMS notifications
                                    </label>
                                </div>
                                <small class="form-text text-muted">
                                    Send birthday greetings via SMS on student's birthday
                                </small>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> SMS notifications will only be sent to the contact number provided above. 
                            <strong>Contact number is required</strong> and must be in Philippine format (e.g., 09123456789).
                            The system will automatically validate the format and send SMS only to valid numbers.
                        </div>
                    </div>
        </div>

                    <!-- Photo Upload -->
                    <div class="form-section">
                        <h5 class="section-title">
                            <i class="fas fa-camera me-2"></i>
                            Student Photo
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Upload Photo</label>
                                <input type="file" name="picture" class="form-control <?php echo isset($errors['picture']) ? 'is-invalid' : ''; ?>" 
                                       accept="image/*" onchange="previewImage(this)">
                                <small class="form-text text-muted">Accepted formats: JPG, JPEG, PNG, GIF (Max: 5MB)</small>
                                <?php if (isset($errors['picture'])): ?>
                                    <div class="invalid-feedback"><?php echo $errors['picture']; ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div id="imagePreview"></div>
                            </div>
                        </div>
        </div>

                    <!-- Form Actions -->
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <a href="studentslist.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Student List
                        </a>
                        <div>
                            <button type="reset" class="btn btn-outline-secondary me-2">
                                <i class="fas fa-undo me-2"></i>
                                Reset Form
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Register Student
                            </button>
                        </div>
                    </div>
    </form>
            </div>
        </div>
    </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'preview-image';
            preview.appendChild(img);
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Auto-save form data to localStorage
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registrationForm');
    const inputs = form.querySelectorAll('input, select, textarea');
    
    // Check if registration was successful
    <?php if (isset($registrationSuccess) && $registrationSuccess): ?>
        // Clear all saved form data from localStorage
        inputs.forEach(input => {
            localStorage.removeItem('student_reg_' + input.name);
        });
        
        // Clear image preview
        const imagePreview = document.getElementById('imagePreview');
        if (imagePreview) {
            imagePreview.innerHTML = '';
        }
        
        // Reset form to blank
        form.reset();
        
        // Clear any validation classes
        inputs.forEach(input => {
            input.classList.remove('is-valid', 'is-invalid');
        });
    <?php else: ?>
        // Load saved data only if not a successful registration
        inputs.forEach(input => {
            const savedValue = localStorage.getItem('student_reg_' + input.name);
            if (savedValue && !input.value) {
                input.value = savedValue;
            }
        });
    <?php endif; ?>
    
    // Save data on input change
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            localStorage.setItem('student_reg_' + input.name, this.value);
        });
    });
});

// Form validation enhancement
document.getElementById('registrationForm').addEventListener('submit', function(e) {
    const requiredFields = this.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        } else {
            field.classList.remove('is-invalid');
        }
    });
    
    // Special validation for contact number
    const contactNumber = this.querySelector('input[name="contact_number"]');
    if (contactNumber && contactNumber.value.trim()) {
        const phoneRegex = /^09[0-9]{9}$/;
        if (!phoneRegex.test(contactNumber.value.trim())) {
            contactNumber.classList.add('is-invalid');
            isValid = false;
        } else {
            contactNumber.classList.remove('is-invalid');
        }
    }
    
    if (!isValid) {
        e.preventDefault();
        alert('Please fill in all required fields marked with * and ensure contact number is in correct format (09123456789)');
    }
});

// Real-time contact number validation
document.querySelector('input[name="contact_number"]').addEventListener('input', function() {
    const value = this.value.trim();
    if (value) {
        const phoneRegex = /^09[0-9]{9}$/;
        if (phoneRegex.test(value)) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else {
            this.classList.remove('is-valid');
            this.classList.add('is-invalid');
        }
    } else {
        this.classList.remove('is-valid', 'is-invalid');
    }
});
</script>
</body>
</html>