<?php
/**
 * Check Database Connection and Tables
 */

require_once 'config.php';

echo "<h2>Database Status Check</h2>\n";

// Check database connection
if ($mysqli->connect_error) {
    echo "<div style='color: red; font-weight: bold;'>Database connection failed: " . $mysqli->connect_error . "</div>\n";
    exit;
} else {
    echo "<div style='color: green; font-weight: bold;'>Database connection successful!</div>\n";
}

// Check if students table exists
$tablesQuery = "SHOW TABLES LIKE 'students'";
$result = $mysqli->query($tablesQuery);

if ($result && $result->num_rows > 0) {
    echo "<div style='color: green; font-weight: bold;'>Students table exists!</div>\n";
    
    // Check table structure
    $structureQuery = "DESCRIBE students";
    $structureResult = $mysqli->query($structureQuery);
    
    if ($structureResult) {
        echo "<h3>Students Table Structure:</h3>\n";
        echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>\n";
        
        while ($row = $structureResult->fetch_assoc()) {
            echo "<tr>\n";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>\n";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>\n";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>\n";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>\n";
            echo "<td>" . htmlspecialchars($row['Default']) . "</td>\n";
            echo "<td>" . htmlspecialchars($row['Extra']) . "</td>\n";
            echo "</tr>\n";
        }
        echo "</table>\n";
    }
    
    // Check student count
    $countQuery = "SELECT COUNT(*) as total FROM students";
    $countResult = $mysqli->query($countQuery);
    
    if ($countResult) {
        $count = $countResult->fetch_assoc()['total'];
        echo "<h3>Student Count: $count</h3>\n";
        
        if ($count > 0) {
            // Show all students
            $studentsQuery = "SELECT studentID, firstname, lastname, contact_number, sms_notifications_enabled FROM students LIMIT 10";
            $studentsResult = $mysqli->query($studentsQuery);
            
            if ($studentsResult && $studentsResult->num_rows > 0) {
                echo "<h3>Students in Database:</h3>\n";
                echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
                echo "<tr><th>Student ID</th><th>Name</th><th>Contact Number</th><th>SMS Enabled</th></tr>\n";
                
                while ($row = $studentsResult->fetch_assoc()) {
                    echo "<tr>\n";
                    echo "<td>" . htmlspecialchars($row['studentID']) . "</td>\n";
                    echo "<td>" . htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) . "</td>\n";
                    echo "<td>" . htmlspecialchars($row['contact_number']) . "</td>\n";
                    echo "<td>" . ($row['sms_notifications_enabled'] ? 'YES' : 'NO') . "</td>\n";
                    echo "</tr>\n";
                }
                echo "</table>\n";
            }
        }
    }
    
    // Check attendance table
    $attendanceQuery = "SHOW TABLES LIKE 'attendance'";
    $attendanceResult = $mysqli->query($attendanceQuery);
    
    if ($attendanceResult && $attendanceResult->num_rows > 0) {
        echo "<div style='color: green; font-weight: bold;'>Attendance table exists!</div>\n";
        
        // Check recent attendance
        $recentAttendanceQuery = "SELECT COUNT(*) as total FROM attendance WHERE date >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
        $recentResult = $mysqli->query($recentAttendanceQuery);
        
        if ($recentResult) {
            $recentCount = $recentResult->fetch_assoc()['total'];
            echo "<h3>Recent Attendance Records (Last 24 hours): $recentCount</h3>\n";
        }
    } else {
        echo "<div style='color: red; font-weight: bold;'>Attendance table does not exist!</div>\n";
    }
    
} else {
    echo "<div style='color: red; font-weight: bold;'>Students table does not exist!</div>\n";
}

// Check all tables
echo "<h3>All Tables in Database:</h3>\n";
$allTablesQuery = "SHOW TABLES";
$allTablesResult = $mysqli->query($allTablesQuery);

if ($allTablesResult && $allTablesResult->num_rows > 0) {
    echo "<ul>\n";
    while ($row = $allTablesResult->fetch_assoc()) {
        $tableName = array_values($row)[0];
        echo "<li>" . htmlspecialchars($tableName) . "</li>\n";
    }
    echo "</ul>\n";
} else {
    echo "<p>No tables found in database.</p>\n";
}
?>
