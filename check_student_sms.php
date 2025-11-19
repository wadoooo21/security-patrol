<?php
/**
 * Check Student SMS Settings
 */

require_once 'config.php';

echo "<h2>Student SMS Settings Check</h2>\n";

// Get all students with their SMS settings
$query = "SELECT studentID, firstname, lastname, contact_number, sms_notifications_enabled, sms_birthday_enabled FROM students ORDER BY studentID";
$result = $mysqli->query($query);

if ($result && $result->num_rows > 0) {
    echo "<h3>All Students SMS Settings:</h3>\n";
    echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
    echo "<tr><th>Student ID</th><th>Name</th><th>Contact Number</th><th>SMS Enabled</th><th>Birthday SMS</th><th>Status</th></tr>\n";
    
    while ($row = $result->fetch_assoc()) {
        $status = '';
        if (empty($row['contact_number'])) {
            $status = '<span style="color: red;">NO PHONE</span>';
        } elseif (!$row['sms_notifications_enabled']) {
            $status = '<span style="color: orange;">SMS DISABLED</span>';
        } else {
            $status = '<span style="color: green;">READY</span>';
        }
        
        echo "<tr>\n";
        echo "<td>" . htmlspecialchars($row['studentID']) . "</td>\n";
        echo "<td>" . htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) . "</td>\n";
        echo "<td>" . htmlspecialchars($row['contact_number']) . "</td>\n";
        echo "<td>" . ($row['sms_notifications_enabled'] ? 'YES' : 'NO') . "</td>\n";
        echo "<td>" . ($row['sms_birthday_enabled'] ? 'YES' : 'NO') . "</td>\n";
        echo "<td>$status</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
} else {
    echo "<p>No students found in database.</p>\n";
}

// Check recent attendance records
echo "<h3>Recent Attendance Records:</h3>\n";
$attendanceQuery = "SELECT s.studentID, s.firstname, s.lastname, s.contact_number, s.sms_notifications_enabled, a.* 
                   FROM students s 
                   LEFT JOIN attendance a ON s.studentID = a.studentID 
                   WHERE a.date >= DATE_SUB(NOW(), INTERVAL 1 DAY)
                   ORDER BY a.date DESC, a.time DESC 
                   LIMIT 10";
$attendanceResult = $mysqli->query($attendanceQuery);

if ($attendanceResult && $attendanceResult->num_rows > 0) {
    echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
    echo "<tr><th>Student</th><th>Date</th><th>Time</th><th>Type</th><th>SMS Status</th></tr>\n";
    
    while ($row = $attendanceResult->fetch_assoc()) {
        $smsStatus = '';
        if (empty($row['contact_number'])) {
            $smsStatus = '<span style="color: red;">NO PHONE</span>';
        } elseif (!$row['sms_notifications_enabled']) {
            $smsStatus = '<span style="color: orange;">SMS DISABLED</span>';
        } else {
            $smsStatus = '<span style="color: green;">SMS ENABLED</span>';
        }
        
        echo "<tr>\n";
        echo "<td>" . htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) . "</td>\n";
        echo "<td>" . htmlspecialchars($row['date']) . "</td>\n";
        echo "<td>" . htmlspecialchars($row['time']) . "</td>\n";
        echo "<td>" . htmlspecialchars($row['type']) . "</td>\n";
        echo "<td>$smsStatus</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
} else {
    echo "<p>No recent attendance records found.</p>\n";
}

// Test SMS for a specific student
echo "<h3>Test SMS for Specific Student:</h3>\n";
echo "<form method='post'>\n";
echo "Student ID: <input type='text' name='test_student_id' placeholder='Enter Student ID'><br><br>\n";
echo "<input type='submit' name='test_sms' value='Test SMS for this Student'>\n";
echo "</form>\n";

if (isset($_POST['test_sms']) && !empty($_POST['test_student_id'])) {
    $studentId = $_POST['test_student_id'];
    
    $stmt = $mysqli->prepare("SELECT studentID, firstname, lastname, contact_number, sms_notifications_enabled FROM students WHERE studentID = ?");
    $stmt->bind_param("s", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo "<h4>Testing SMS for: " . htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) . "</h4>\n";
        
        if (empty($row['contact_number'])) {
            echo "<div style='color: red; font-weight: bold;'>ERROR: No contact number found!</div>\n";
        } elseif (!$row['sms_notifications_enabled']) {
            echo "<div style='color: red; font-weight: bold;'>ERROR: SMS notifications are disabled for this student!</div>\n";
        } else {
            // Test SMS
            require_once 'working_sms_final.php';
            $smsService = new WorkingSMSFinal();
            $testResult = $smsService->testSMS($row['contact_number']);
            
            if ($testResult['success']) {
                echo "<div style='color: green; font-weight: bold;'>SUCCESS: " . $testResult['message'] . "</div>\n";
            } else {
                echo "<div style='color: red; font-weight: bold;'>FAILED: " . $testResult['message'] . "</div>\n";
            }
        }
    } else {
        echo "<div style='color: red; font-weight: bold;'>Student not found!</div>\n";
    }
}
?>
