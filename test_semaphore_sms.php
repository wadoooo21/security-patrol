<?php
/**
 * Test Semaphore SMS Service
 * 
 * This script helps you test the Semaphore SMS integration
 * Make sure to configure your API key in sms_config.php first
 */

require_once 'semaphore_sms_service.php';

// Check if API key is configured
$apiKey = defined('621cb78a09adc093a77287904210a371') ? SEMAPHORE_API_KEY : '';
if (empty($apiKey) || $apiKey === '621cb78a09adc093a77287904210a371') {
    echo "<h2>❌ Semaphore SMS Test Failed</h2>";
    echo "<p><strong>Error:</strong> Please configure your Semaphore API key in <code>sms_config.php</code></p>";
    echo "<p>1. Go to <a href='https://semaphore.co' target='_blank'>semaphore.co</a> and create an account</p>";
    echo "<p>2. Get your API key from the dashboard</p>";
    echo "<p>3. Update the <code>SEMAPHORE_API_KEY</code> in <code>sms_config.php</code></p>";
    exit;
}

// Test phone number (replace with your own for testing)
$testPhone = '09123456789'; // Replace with your actual phone number for testing

echo "<h2>🧪 Semaphore SMS Service Test</h2>";
echo "<p><strong>API Key:</strong> " . substr($apiKey, 0, 8) . "...</p>";
echo "<p><strong>Test Phone:</strong> $testPhone</p>";
echo "<hr>";

// Initialize SMS service
$smsService = new SemaphoreSMSService();

// Test 1: Service Status
echo "<h3>1. Service Status</h3>";
$status = $smsService->getServiceStatus();
echo "<pre>" . print_r($status, true) . "</pre>";

// Test 2: Test SMS
echo "<h3>2. Sending Test SMS</h3>";
echo "<p>Sending test SMS to $testPhone...</p>";

$result = $smsService->testSMS($testPhone);
echo "<p><strong>Result:</strong> " . ($result['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
echo "<p><strong>Message:</strong> " . $result['message'] . "</p>";

// Test 3: Registration SMS
echo "<h3>3. Registration SMS Test</h3>";
$regResult = $smsService->sendRegistrationSMS('John Doe', 'STU001', $testPhone);
echo "<p><strong>Result:</strong> " . ($regResult['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
echo "<p><strong>Message:</strong> " . $regResult['message'] . "</p>";

// Test 4: Attendance SMS
echo "<h3>4. Attendance SMS Test</h3>";
$attResult = $smsService->sendAttendanceSMS('John Doe', 'in', '08:30:00', date('Y-m-d'), $testPhone);
echo "<p><strong>Result:</strong> " . ($attResult['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
echo "<p><strong>Message:</strong> " . $attResult['message'] . "</p>";

// Test 5: Birthday SMS
echo "<h3>5. Birthday SMS Test</h3>";
$bdayResult = $smsService->sendBirthdaySMS('John Doe', $testPhone);
echo "<p><strong>Result:</strong> " . ($bdayResult['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
echo "<p><strong>Message:</strong> " . $bdayResult['message'] . "</p>";

echo "<hr>";
echo "<h3>📋 Next Steps</h3>";
echo "<ol>";
echo "<li>Check your phone for the test messages</li>";
echo "<li>If messages are received, your Semaphore integration is working!</li>";
echo "<li>If not, check the <code>actual_sms_debug.log</code> file for error details</li>";
echo "<li>Make sure your Semaphore account has sufficient credits</li>";
echo "</ol>";

echo "<h3>🔧 Configuration</h3>";
echo "<p>To use this in your system:</p>";
echo "<ul>";
echo "<li>Update <code>SEMAPHORE_API_KEY</code> in <code>sms_config.php</code></li>";
echo "<li>Optionally set <code>SEMAPHORE_SENDER_NAME</code> for custom sender name</li>";
echo "<li>Test with real phone numbers in your system</li>";
echo "</ul>";
?>
