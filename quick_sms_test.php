<?php
/**
 * Quick SMS Test
 * Simple test to verify Semaphore SMS is working
 */

require_once 'semaphore_sms_service.php';

// Replace this with your actual phone number
$yourPhone = '09123456789'; // CHANGE THIS TO YOUR ACTUAL PHONE NUMBER

echo "<h2>🧪 Quick SMS Test</h2>";
echo "<p><strong>Testing with phone:</strong> $yourPhone</p>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

if ($yourPhone === '09123456789') {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> Please change the phone number to your actual number!</p>";
    echo "<p>Edit this file and replace '09123456789' with your real phone number.</p>";
    exit;
}

$smsService = new SemaphoreSMSService();

// Test 1: Basic SMS
echo "<h3>Test 1: Basic SMS</h3>";
$result1 = $smsService->testSMS($yourPhone);
echo "<p><strong>Result:</strong> " . ($result1['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
echo "<p><strong>Message:</strong> " . $result1['message'] . "</p>";

// Test 2: Registration SMS
echo "<h3>Test 2: Registration SMS</h3>";
$result2 = $smsService->sendRegistrationSMS('Test Student', 'TEST001', $yourPhone);
echo "<p><strong>Result:</strong> " . ($result2['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
echo "<p><strong>Message:</strong> " . $result2['message'] . "</p>";

// Test 3: Attendance SMS
echo "<h3>Test 3: Attendance SMS</h3>";
$result3 = $smsService->sendAttendanceSMS('Test Student', 'in', date('H:i:s'), date('Y-m-d'), $yourPhone);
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

echo "<h3>🔍 If No SMS Received</h3>";
echo "<ul>";
echo "<li>Check your phone's signal</li>";
echo "<li>Check if the number is correct</li>";
echo "<li>Check spam/junk folder</li>";
echo "<li>Wait a few minutes (SMS can be delayed)</li>";
echo "<li>Check the debug log: <code>actual_sms_debug.log</code></li>";
echo "</ul>";

echo "<h3>📊 Debug Information</h3>";
$status = $smsService->getServiceStatus();
echo "<pre>" . print_r($status, true) . "</pre>";
?>