<?php
/**
 * Simple SMS Test
 * Minimal test to check if SMS is working
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🧪 Simple SMS Test</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Test 1: Check if files exist
echo "<h3>1. File Check</h3>";
$files = [
    'semaphore_sms_service.php',
    'sms_config.php',
    'config.php'
];

foreach ($files as $file) {
    $exists = file_exists($file);
    echo "<p><strong>$file:</strong> " . ($exists ? '✅ EXISTS' : '❌ MISSING') . "</p>";
}

// Test 2: Check configuration
echo "<h3>2. Configuration Check</h3>";
if (file_exists('sms_config.php')) {
    require_once 'sms_config.php';
    
    $apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
    $enabled = defined('SEMAPHORE_ENABLED') ? SEMAPHORE_ENABLED : false;
    
    echo "<p><strong>Semaphore Enabled:</strong> " . ($enabled ? '✅ YES' : '❌ NO') . "</p>";
    echo "<p><strong>API Key:</strong> " . (empty($apiKey) ? '❌ NOT SET' : '✅ SET (' . substr($apiKey, 0, 8) . '...)') . "</p>";
    
    if (empty($apiKey)) {
        echo "<p style='color: red;'><strong>❌ ERROR:</strong> API key is not configured!</p>";
        exit;
    }
} else {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> sms_config.php not found!</p>";
    exit;
}

// Test 3: Test SMS Service
echo "<h3>3. SMS Service Test</h3>";
if (file_exists('semaphore_sms_service.php')) {
    require_once 'semaphore_sms_service.php';
    
    $smsService = new SemaphoreSMSService();
    $status = $smsService->getServiceStatus();
    
    echo "<p><strong>Service Status:</strong></p>";
    echo "<pre>" . print_r($status, true) . "</pre>";
    
    // Test with a phone number
    $testPhone = '09123456789'; // Change this to your actual phone number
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
} else {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> semaphore_sms_service.php not found!</p>";
}

// Test 4: Check debug log
echo "<h3>4. Debug Log Check</h3>";
$logFile = 'actual_sms_debug.log';
if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    $logLines = explode("\n", $logContent);
    $recentLines = array_slice($logLines, -10); // Last 10 lines
    
    echo "<p><strong>Recent log entries:</strong></p>";
    echo "<div style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd; max-height: 200px; overflow-y: auto;'>";
    echo "<pre>" . htmlspecialchars(implode("\n", $recentLines)) . "</pre>";
    echo "</div>";
} else {
    echo "<p><strong>❌ Debug log file not found!</strong></p>";
    echo "<p>This means no SMS attempts have been made yet.</p>";
}

echo "<hr>";
echo "<h3>📋 Next Steps</h3>";
echo "<ol>";
echo "<li>Change the test phone number to your actual number</li>";
echo "<li>Refresh this page to run the test</li>";
echo "<li>Check your phone for the test message</li>";
echo "<li>If test works, try registering a student with SMS enabled</li>";
echo "</ol>";

echo "<h3>🔧 Manual Test</h3>";
echo "<p>You can also test manually by opening <code>quick_sms_test.php</code> in your browser.</p>";
?>
