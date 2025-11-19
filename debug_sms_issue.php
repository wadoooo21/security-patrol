<?php
/**
 * Debug SMS Issue
 * 
 * This script will help identify why SMS is not working
 */

require_once 'config.php';
require_once 'semaphore_sms_service.php';

echo "<h2>🔍 SMS Debug Report</h2>";
echo "<p><strong>Timestamp:</strong> " . date('Y-m-d H:i:s') . "</p>";
echo "<hr>";

// 1. Check Configuration
echo "<h3>1. Configuration Check</h3>";
$apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
$enabled = defined('SEMAPHORE_ENABLED') ? SEMAPHORE_ENABLED : false;
$senderName = defined('SEMAPHORE_SENDER_NAME') ? SEMAPHORE_SENDER_NAME : 'SEMAPHORE';

echo "<p><strong>Semaphore Enabled:</strong> " . ($enabled ? '✅ YES' : '❌ NO') . "</p>";
echo "<p><strong>API Key:</strong> " . (empty($apiKey) ? '❌ NOT SET' : '✅ SET (' . substr($apiKey, 0, 8) . '...)') . "</p>";
echo "<p><strong>Sender Name:</strong> " . $senderName . "</p>";

if (empty($apiKey)) {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> API key is not configured!</p>";
    exit;
}

// 2. Test SMS Service
echo "<h3>2. SMS Service Test</h3>";
$smsService = new SemaphoreSMSService();
$status = $smsService->getServiceStatus();
echo "<pre>" . print_r($status, true) . "</pre>";

// 3. Test with a real phone number
echo "<h3>3. Live SMS Test</h3>";
echo "<p><strong>⚠️ IMPORTANT:</strong> Replace the phone number below with your actual phone number for testing!</p>";

$testPhone = '09123456789'; // CHANGE THIS TO YOUR ACTUAL PHONE NUMBER
echo "<p><strong>Test Phone:</strong> $testPhone</p>";

if ($testPhone === '09123456789') {
    echo "<p style='color: orange;'><strong>⚠️ WARNING:</strong> Please change the test phone number to your actual number!</p>";
    echo "<p>Edit this file and replace '09123456789' with your real phone number.</p>";
} else {
    echo "<p>Sending test SMS...</p>";
    $result = $smsService->testSMS($testPhone);
    echo "<p><strong>Result:</strong> " . ($result['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
    echo "<p><strong>Message:</strong> " . $result['message'] . "</p>";
}

// 4. Check recent students with SMS enabled
echo "<h3>4. Recent Students with SMS Enabled</h3>";
$sql = "SELECT studentID, firstname, lastname, contact_number, sms_notifications_enabled, sms_birthday_enabled 
        FROM students 
        WHERE sms_notifications_enabled = 1 
        ORDER BY studentID DESC 
        LIMIT 5";

$result = $mysqli->query($sql);
if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Student ID</th><th>Name</th><th>Contact</th><th>SMS Enabled</th><th>Birthday SMS</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['studentID']) . "</td>";
        echo "<td>" . htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) . "</td>";
        echo "<td>" . htmlspecialchars($row['contact_number']) . "</td>";
        echo "<td>" . ($row['sms_notifications_enabled'] ? '✅' : '❌') . "</td>";
        echo "<td>" . ($row['sms_birthday_enabled'] ? '✅' : '❌') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p><strong>❌ No students found with SMS enabled!</strong></p>";
    echo "<p>Make sure to:</p>";
    echo "<ul>";
    echo "<li>Register a student with SMS notifications enabled</li>";
    echo "<li>Provide a valid contact number</li>";
    echo "<li>Check the 'Enable SMS notifications for attendance' checkbox</li>";
    echo "</ul>";
}

// 5. Check recent attendance records
echo "<h3>5. Recent Attendance Records</h3>";
$sql = "SELECT a.studentID, s.firstname, s.lastname, s.contact_number, s.sms_notifications_enabled, 
               a.AMlogin, a.AMlogout, a.PMlogin, a.PMlogout, a.scanDate
        FROM attendance a
        JOIN students s ON a.studentID = s.studentID
        WHERE s.sms_notifications_enabled = 1
        ORDER BY a.scanDate DESC, a.AMlogin DESC
        LIMIT 5";

$result = $mysqli->query($sql);
if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Student</th><th>Date</th><th>AM In</th><th>AM Out</th><th>PM In</th><th>PM Out</th><th>Contact</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) . "</td>";
        echo "<td>" . htmlspecialchars($row['scanDate']) . "</td>";
        echo "<td>" . htmlspecialchars($row['AMlogin'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['AMlogout'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['PMlogin'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['PMlogout'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['contact_number']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p><strong>❌ No recent attendance records found for students with SMS enabled!</strong></p>";
}

// 6. Check debug log
echo "<h3>6. Recent SMS Debug Log</h3>";
$logFile = 'actual_sms_debug.log';
if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    $logLines = explode("\n", $logContent);
    $recentLines = array_slice($logLines, -20); // Last 20 lines
    
    echo "<div style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd; max-height: 300px; overflow-y: auto;'>";
    echo "<pre>" . htmlspecialchars(implode("\n", $recentLines)) . "</pre>";
    echo "</div>";
} else {
    echo "<p><strong>❌ Debug log file not found!</strong></p>";
    echo "<p>This means no SMS attempts have been made yet.</p>";
}

// 7. Check backup notifications
echo "<h3>7. Backup Notifications</h3>";
$notificationsDir = 'notifications/';
if (is_dir($notificationsDir)) {
    $files = glob($notificationsDir . 'sms_*');
    if (count($files) > 0) {
        echo "<p><strong>Found " . count($files) . " backup notification files:</strong></p>";
        $recentFiles = array_slice($files, -5); // Last 5 files
        foreach ($recentFiles as $file) {
            echo "<p><strong>File:</strong> " . basename($file) . "</p>";
            $content = file_get_contents($file);
            $data = json_decode($content, true);
            if ($data) {
                echo "<div style='background: #f9f9f9; padding: 5px; margin: 5px 0; border-left: 3px solid #007cba;'>";
                echo "<p><strong>Phone:</strong> " . htmlspecialchars($data['phone_number'] ?? 'N/A') . "</p>";
                echo "<p><strong>Message:</strong> " . htmlspecialchars($data['message'] ?? 'N/A') . "</p>";
                echo "<p><strong>Time:</strong> " . htmlspecialchars($data['timestamp'] ?? 'N/A') . "</p>";
                echo "<p><strong>Status:</strong> " . htmlspecialchars($data['status'] ?? 'N/A') . "</p>";
                echo "</div>";
            }
        }
    } else {
        echo "<p><strong>✅ No backup notification files found</strong></p>";
    }
} else {
    echo "<p><strong>❌ Notifications directory not found!</strong></p>";
}

// 8. Manual SMS Test
echo "<h3>8. Manual SMS Test</h3>";
echo "<p>If you want to test SMS manually, you can use this form:</p>";
echo "<form method='post' style='background: #f9f9f9; padding: 15px; border: 1px solid #ddd;'>";
echo "<p><label>Phone Number: <input type='text' name='test_phone' value='$testPhone' placeholder='09123456789' required></label></p>";
echo "<p><label>Message: <input type='text' name='test_message' value='Test SMS from RFID System' style='width: 300px;' required></label></p>";
echo "<p><button type='submit' name='send_test'>Send Test SMS</button></p>";
echo "</form>";

if (isset($_POST['send_test'])) {
    $testPhone = $_POST['test_phone'];
    $testMessage = $_POST['test_message'];
    
    echo "<h4>Test Results:</h4>";
    $result = $smsService->sendCustomSMS($testPhone, $testMessage);
    echo "<p><strong>Result:</strong> " . ($result['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
    echo "<p><strong>Message:</strong> " . $result['message'] . "</p>";
}

echo "<hr>";
echo "<h3>📋 Troubleshooting Checklist</h3>";
echo "<ul>";
echo "<li>✅ API key is configured</li>";
echo "<li>✅ Semaphore is enabled</li>";
echo "<li>❓ Test SMS sent successfully</li>";
echo "<li>❓ Students have SMS enabled</li>";
echo "<li>❓ Contact numbers are valid</li>";
echo "<li>❓ Debug log shows activity</li>";
echo "</ul>";

echo "<h3>🔧 Next Steps</h3>";
echo "<ol>";
echo "<li>Change the test phone number to your actual number</li>";
echo "<li>Run the manual SMS test</li>";
echo "<li>Check your phone for the test message</li>";
echo "<li>If test works, try registering a student with SMS enabled</li>";
echo "<li>Check the debug log for any errors</li>";
echo "</ol>";
?>