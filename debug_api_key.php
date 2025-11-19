<?php
/**
 * Debug API Key
 * Simple script to check if the API key is being read correctly
 */

echo "<h2>🔍 API Key Debug</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Step 1: Check if config file exists
echo "<h3>1. File Check</h3>";
if (file_exists('sms_config.php')) {
    echo "<p>✅ sms_config.php exists</p>";
} else {
    echo "<p>❌ sms_config.php not found</p>";
    exit;
}

// Step 2: Load config
echo "<h3>2. Loading Configuration</h3>";
require_once 'sms_config.php';

// Step 3: Check constants
echo "<h3>3. Constant Check</h3>";
echo "<p><strong>SEMAPHORE_ENABLED:</strong> " . (defined('SEMAPHORE_ENABLED') ? (SEMAPHORE_ENABLED ? '✅ TRUE' : '❌ FALSE') : '❌ NOT DEFINED') . "</p>";
echo "<p><strong>SEMAPHORE_API_KEY:</strong> " . (defined('SEMAPHORE_API_KEY') ? '✅ DEFINED' : '❌ NOT DEFINED') . "</p>";
echo "<p><strong>SEMAPHORE_SENDER_NAME:</strong> " . (defined('SEMAPHORE_SENDER_NAME') ? '✅ DEFINED' : '❌ NOT DEFINED') . "</p>";

// Step 4: Show actual values
echo "<h3>4. Actual Values</h3>";
if (defined('SEMAPHORE_API_KEY')) {
    $apiKey = SEMAPHORE_API_KEY;
    echo "<p><strong>API Key:</strong> " . (empty($apiKey) ? '❌ EMPTY' : '✅ SET (' . substr($apiKey, 0, 8) . '...)') . "</p>";
} else {
    echo "<p><strong>API Key:</strong> ❌ NOT DEFINED</p>";
}

if (defined('SEMAPHORE_SENDER_NAME')) {
    $senderName = SEMAPHORE_SENDER_NAME;
    echo "<p><strong>Sender Name:</strong> " . $senderName . "</p>";
} else {
    echo "<p><strong>Sender Name:</strong> ❌ NOT DEFINED</p>";
}

// Step 5: Test SMS Service
echo "<h3>5. SMS Service Test</h3>";
if (file_exists('semaphore_sms_service.php')) {
    echo "<p>✅ semaphore_sms_service.php exists</p>";
    
    require_once 'semaphore_sms_service.php';
    $smsService = new SemaphoreSMSService();
    $status = $smsService->getServiceStatus();
    
    echo "<p><strong>Service Status:</strong></p>";
    echo "<pre>" . print_r($status, true) . "</pre>";
} else {
    echo "<p>❌ semaphore_sms_service.php not found</p>";
}

// Step 6: Manual API Key Test
echo "<h3>6. Manual API Key Test</h3>";
if (defined('SEMAPHORE_API_KEY') && !empty(SEMAPHORE_API_KEY)) {
    $apiKey = SEMAPHORE_API_KEY;
    echo "<p><strong>API Key Length:</strong> " . strlen($apiKey) . " characters</p>";
    echo "<p><strong>API Key Preview:</strong> " . substr($apiKey, 0, 8) . "...</p>";
    
    // Test if it's the correct format
    if (strlen($apiKey) === 32) {
        echo "<p>✅ API Key length looks correct (32 characters)</p>";
    } else {
        echo "<p>⚠️ API Key length is " . strlen($apiKey) . " characters (expected 32)</p>";
    }
} else {
    echo "<p>❌ API Key is not defined or empty</p>";
}

echo "<hr>";
echo "<h3>📋 Summary</h3>";
echo "<ul>";
echo "<li>Config file: " . (file_exists('sms_config.php') ? '✅' : '❌') . "</li>";
echo "<li>SEMAPHORE_ENABLED: " . (defined('SEMAPHORE_ENABLED') && SEMAPHORE_ENABLED ? '✅' : '❌') . "</li>";
echo "<li>SEMAPHORE_API_KEY: " . (defined('SEMAPHORE_API_KEY') && !empty(SEMAPHORE_API_KEY) ? '✅' : '❌') . "</li>";
echo "<li>SMS Service: " . (file_exists('semaphore_sms_service.php') ? '✅' : '❌') . "</li>";
echo "</ul>";

echo "<h3>🔧 If Still Not Working</h3>";
echo "<p>Check the <code>sms_config.php</code> file and make sure:</p>";
echo "<ul>";
echo "<li><code>define('SEMAPHORE_ENABLED', true);</code></li>";
echo "<li><code>define('SEMAPHORE_API_KEY', 'your_actual_api_key_here');</code></li>";
echo "<li><code>define('SEMAPHORE_SENDER_NAME', 'SEMAPHORE');</code></li>";
echo "</ul>";
?>
