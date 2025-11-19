<?php
require_once 'config.php';

echo "=== QUICK STUDENT CHECK ===\n";

// Check student count
$countQuery = "SELECT COUNT(*) as total FROM students";
$countResult = $mysqli->query($countQuery);
$count = $countResult->fetch_assoc()['total'];
echo "Total students: $count\n\n";

if ($count > 0) {
    // Get all students with SMS info
    $query = "SELECT studentID, firstname, lastname, contact_number, sms_notifications_enabled FROM students";
    $result = $mysqli->query($query);
    
    echo "=== STUDENTS LIST ===\n";
    while ($row = $result->fetch_assoc()) {
        echo "ID: " . $row['studentID'] . "\n";
        echo "Name: " . $row['firstname'] . " " . $row['lastname'] . "\n";
        echo "Phone: " . $row['contact_number'] . "\n";
        echo "SMS Enabled: " . ($row['sms_notifications_enabled'] ? 'YES' : 'NO') . "\n";
        echo "---\n";
    }
    
    // Check recent attendance
    echo "\n=== RECENT ATTENDANCE ===\n";
    $attendanceQuery = "SELECT s.studentID, s.firstname, s.lastname, s.contact_number, s.sms_notifications_enabled, a.date, a.time, a.type 
                       FROM students s 
                       LEFT JOIN attendance a ON s.studentID = a.studentID 
                       WHERE a.date >= DATE_SUB(NOW(), INTERVAL 1 DAY)
                       ORDER BY a.date DESC, a.time DESC 
                       LIMIT 5";
    $attendanceResult = $mysqli->query($attendanceQuery);
    
    if ($attendanceResult && $attendanceResult->num_rows > 0) {
        while ($row = $attendanceResult->fetch_assoc()) {
            echo "Student: " . $row['firstname'] . " " . $row['lastname'] . "\n";
            echo "Phone: " . $row['contact_number'] . "\n";
            echo "SMS Enabled: " . ($row['sms_notifications_enabled'] ? 'YES' : 'NO') . "\n";
            echo "Attendance: " . $row['date'] . " " . $row['time'] . " (" . $row['type'] . ")\n";
            echo "---\n";
        }
    } else {
        echo "No recent attendance records found.\n";
    }
} else {
    echo "No students found in database.\n";
    echo "Please register a student first.\n";
}
?>
