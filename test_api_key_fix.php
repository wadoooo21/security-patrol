<?php
/**
 * Test API Key Fix
 * Quick test to verify the API key is now being read correctly
 */

require_once 'sms_config.php';
require_once 'semaphore_sms_service.php';

echo "<h2>🔧 API Key Fix Test</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Check if API key is defined
echo "<h3>1. Configuration Check</h3>";
$apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
$enabled = defined('SEMAPHORE_ENABLED') ? SEMAPHORE_ENABLED : false;

echo "<p><strong>Semaphore Enabled:</strong> " . ($enabled ? '✅ YES' : '❌ NO') . "</p>";
echo "<p><strong>API Key Defined:</strong> " . (defined('SEMAPHORE_API_KEY') ? '✅ YES' : '❌ NO') . "</p>";
echo "<p><strong>API Key Value:</strong> " . (empty($apiKey) ? '❌ EMPTY' : '✅ SET (' . substr($apiKey, 0, 8) . '...)') . "</p>";

// Test SMS Service
echo "<h3>2. SMS Service Test</h3>";
$smsService = new SemaphoreSMSService();
$status = $smsService->getServiceStatus();

echo "<p><strong>Service Status:</strong></p>";
echo "<pre>" . print_r($status, true) . "</pre>";

// Test SMS
echo "<h3>3. SMS Test</h3>";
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
        
        $result = $smsService->testSMS($phone);
        echo "<p><strong>Result:</strong> " . ($result['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
        echo "<p><strong>Message:</strong> " . $result['message'] . "</p>";
        
        if ($result['success']) {
            echo "<p style='color: green;'><strong>🎉 SUCCESS!</strong> SMS is now working correctly!</p>";
            echo "<p>Check your phone for the test message.</p>";
        } else {
            echo "<p style='color: red;'><strong>❌ FAILED:</strong> " . $result['message'] . "</p>";
            echo "<p>Check the debug log for more details.</p>";
        }
    }
}

echo "<hr>";
echo "<h3>📋 What Was Fixed</h3>";
echo "<p>The issue was in the <code>semaphore_sms_service.php</code> file:</p>";
echo "<ul>";
echo "<li><strong>Before:</strong> <code>defined('621cb78a09adc093a77287904210a371')</code> ❌</li>";
echo "<li><strong>After:</strong> <code>defined('SEMAPHORE_API_KEY')</code> ✅</li>";
echo "</ul>";
echo "<p>The code was checking if a constant was defined using the wrong syntax.</p>";

echo "<h3>🔧 Next Steps</h3>";
echo "<ol>";
echo "<li>Enter your actual phone number above</li>";
echo "<li>Click 'Send Test SMS'</li>";
echo "<li>Check your phone for the test message</li>";
echo "<li>If test works, try registering a student with SMS enabled</li>";
echo "<li>Test RFID card tapping for attendance</li>";
echo "</ol>";
?>
