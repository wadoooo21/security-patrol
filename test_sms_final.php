<?php
/**
 * Final SMS Test
 * Test SMS with your actual API key
 */

require_once 'sms_config.php';
require_once 'semaphore_sms_service.php';

echo "<h2>🧪 Final SMS Test</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Check configuration
$apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
$enabled = defined('SEMAPHORE_ENABLED') ? SEMAPHORE_ENABLED : false;

echo "<h3>1. Configuration Status</h3>";
echo "<p><strong>Semaphore Enabled:</strong> " . ($enabled ? '✅ YES' : '❌ NO') . "</p>";
echo "<p><strong>API Key:</strong> " . (empty($apiKey) ? '❌ NOT SET' : '✅ SET (' . substr($apiKey, 0, 8) . '...)') . "</p>";

if (empty($apiKey)) {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> API key is not configured!</p>";
    exit;
}

// Test SMS Service
echo "<h3>2. SMS Service Test</h3>";
$smsService = new SemaphoreSMSService();
$status = $smsService->getServiceStatus();

echo "<p><strong>Service Status:</strong></p>";
echo "<pre>" . print_r($status, true) . "</pre>";

// Test SMS
echo "<h3>3. Send Test SMS</h3>";
echo "<p><strong>⚠️ IMPORTANT:</strong> Enter your actual phone number below!</p>";

$testPhone = '09123456789'; // CHANGE THIS TO YOUR ACTUAL PHONE NUMBER

echo "<form method='post' style='background: #f9f9f9; padding: 15px; border: 1px solid #ddd;'>";
echo "<p><label><strong>Your Phone Number:</strong><br>";
echo "<input type='text' name='phone' value='$testPhone' placeholder='09123456789' required style='width: 200px; padding: 5px;'></label></p>";
echo "<p><button type='submit' name='send_test' style='background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer;'>Send Test SMS</button></p>";
echo "</form>";

if (isset($_POST['send_test'])) {
    $phone = $_POST['phone'];
    
    if (empty($phone)) {
        echo "<p style='color: red;'><strong>❌ ERROR:</strong> Please enter a phone number!</p>";
    } elseif ($phone === '09123456789') {
        echo "<p style='color: orange;'><strong>⚠️ WARNING:</strong> Please change the phone number to your actual number!</p>";
    } else {
        echo "<p><strong>Sending test SMS to:</strong> $phone</p>";
        
        // Test 1: Basic SMS
        echo "<h4>Test 1: Basic SMS</h4>";
        $result1 = $smsService->testSMS($phone);
        echo "<p><strong>Result:</strong> " . ($result1['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
        echo "<p><strong>Message:</strong> " . $result1['message'] . "</p>";
        
        // Test 2: Registration SMS
        echo "<h4>Test 2: Registration SMS</h4>";
        $result2 = $smsService->sendRegistrationSMS('Test Student', 'TEST001', $phone);
        echo "<p><strong>Result:</strong> " . ($result2['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
        echo "<p><strong>Message:</strong> " . $result2['message'] . "</p>";
        
        // Test 3: Attendance SMS
        echo "<h4>Test 3: Attendance SMS</h4>";
        $result3 = $smsService->sendAttendanceSMS('Test Student', 'in', date('H:i:s'), date('Y-m-d'), $phone);
        echo "<p><strong>Result:</strong> " . ($result3['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
        echo "<p><strong>Message:</strong> " . $result3['message'] . "</p>";
        
        echo "<hr>";
        echo "<h3>📱 Check Your Phone</h3>";
        echo "<p>You should receive 3 SMS messages:</p>";
        echo "<ol>";
        echo "<li>Test SMS from RFID Attendance System</li>";
        echo "<li>Welcome message for Test Student</li>";
        echo "<li>Attendance check-in message</li>";
        echo "</ol>";
        
        // Show debug log
        echo "<h3>Debug Log (Last 10 lines)</h3>";
        $logFile = 'actual_sms_debug.log';
        if (file_exists($logFile)) {
            $logContent = file_get_contents($logFile);
            $logLines = explode("\n", $logContent);
            $recentLines = array_slice($logLines, -10);
            echo "<div style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd; max-height: 200px; overflow-y: auto;'>";
            echo "<pre>" . htmlspecialchars(implode("\n", $recentLines)) . "</pre>";
            echo "</div>";
        } else {
            echo "<p><strong>❌ Debug log file not found!</strong></p>";
        }
    }
}

echo "<hr>";
echo "<h3>📋 Next Steps</h3>";
echo "<ol>";
echo "<li>Enter your actual phone number above</li>";
echo "<li>Click 'Send Test SMS'</li>";
echo "<li>Check your phone for the test messages</li>";
echo "<li>If test works, try registering a student with SMS enabled</li>";
echo "<li>Test RFID card tapping for attendance</li>";
echo "</ol>";

echo "<h3>🔧 If Still Not Working</h3>";
echo "<ul>";
echo "<li>Check your Semaphore account status at <a href='https://semaphore.co' target='_blank'>semaphore.co</a></li>";
echo "<li>Verify you have sufficient credits</li>";
echo "<li>Check if your account is approved</li>";
echo "<li>Contact Semaphore support if needed</li>";
echo "</ul>";
?>
