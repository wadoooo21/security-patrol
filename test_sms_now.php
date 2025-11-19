<?php
/**
 * Test SMS Now
 * Quick test to verify SMS is working
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🧪 Test SMS Now</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Step 1: Check if files exist
echo "<h3>Step 1: File Check</h3>";
$requiredFiles = [
    'semaphore_sms_service.php',
    'sms_config.php',
    'config.php'
];

$allFilesExist = true;
foreach ($requiredFiles as $file) {
    $exists = file_exists($file);
    echo "<p><strong>$file:</strong> " . ($exists ? '✅ EXISTS' : '❌ MISSING') . "</p>";
    if (!$exists) $allFilesExist = false;
}

if (!$allFilesExist) {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> Some required files are missing!</p>";
    exit;
}

// Step 2: Load configuration
echo "<h3>Step 2: Configuration Check</h3>";
require_once 'sms_config.php';

$apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
$enabled = defined('SEMAPHORE_ENABLED') ? SEMAPHORE_ENABLED : false;

echo "<p><strong>Semaphore Enabled:</strong> " . ($enabled ? '✅ YES' : '❌ NO') . "</p>";
echo "<p><strong>API Key:</strong> " . (empty($apiKey) ? '❌ NOT SET' : '✅ SET (' . substr($apiKey, 0, 8) . '...)') . "</p>";

if (empty($apiKey)) {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> API key is not configured!</p>";
    echo "<p>Please set your API key in sms_config.php</p>";
    exit;
}

// Step 3: Test SMS Service
echo "<h3>Step 3: SMS Service Test</h3>";
require_once 'semaphore_sms_service.php';

$smsService = new SemaphoreSMSService();
$status = $smsService->getServiceStatus();

echo "<p><strong>Service Status:</strong></p>";
echo "<pre>" . print_r($status, true) . "</pre>";

// Step 4: Manual SMS Test
echo "<h3>Step 4: Manual SMS Test</h3>";
echo "<p><strong>⚠️ IMPORTANT:</strong> Change the phone number below to your actual number!</p>";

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
        echo "<p>You should receive 3 SMS messages. If you don't receive them:</p>";
        echo "<ul>";
        echo "<li>Check your phone's signal</li>";
        echo "<li>Check spam/junk folder</li>";
        echo "<li>Wait a few minutes (SMS can be delayed)</li>";
        echo "<li>Check the debug log: <code>actual_sms_debug.log</code></li>";
        echo "</ul>";
        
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
echo "<li>If test fails, check the debug log for errors</li>";
echo "</ol>";

echo "<h3>🔧 Troubleshooting</h3>";
echo "<ul>";
echo "<li>Make sure your phone number is in format: 09123456789</li>";
echo "<li>Check that your Semaphore account is approved</li>";
echo "<li>Verify you have sufficient credits in your Semaphore account</li>";
echo "<li>Check the debug log for specific error messages</li>";
echo "</ul>";
?>
