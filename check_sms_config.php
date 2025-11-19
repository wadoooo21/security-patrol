<?php
/**
 * SMS Configuration Checker
 * 
 * This script checks your SMS configuration and displays the current settings.
 */

require_once 'brevo_sms_config.php';

echo "<h2>SMS Configuration Status</h2>";
echo "<div style='background: #f9f9f9; padding: 20px; border-radius: 8px; margin: 20px 0;'>";

// Check API Key
echo "<h3>🔑 API Key Status</h3>";
if (defined('BREVO_SMS_API_KEY') && BREVO_SMS_API_KEY !== 'YOUR_BREVO_SMS_API_KEY_HERE') {
    $apiKey = BREVO_SMS_API_KEY;
    $maskedKey = substr($apiKey, 0, 10) . '...' . substr($apiKey, -10);
    echo "<p style='color: green;'>✅ API Key is configured: <code>$maskedKey</code></p>";
} else {
    echo "<p style='color: red;'>❌ API Key is not configured properly</p>";
}

// Check SMS Status
echo "<h3>📱 SMS Status</h3>";
if (SMS_ENABLED) {
    echo "<p style='color: green;'>✅ SMS notifications are ENABLED</p>";
} else {
    echo "<p style='color: orange;'>⚠️ SMS notifications are DISABLED</p>";
}

// Check Debug Mode
echo "<h3>🐛 Debug Mode</h3>";
if (SMS_DEBUG) {
    echo "<p style='color: blue;'>ℹ️ Debug mode is ENABLED (logs will be saved to sms_debug.log)</p>";
} else {
    echo "<p style='color: gray;'>ℹ️ Debug mode is DISABLED</p>";
}

// Check Sender Name
echo "<h3>📤 Sender Name</h3>";
echo "<p>Current sender name: <strong>" . BREVO_SMS_SENDER_NAME . "</strong></p>";

// Check Rate Limits
echo "<h3>⏱️ Rate Limits</h3>";
echo "<p>Hourly limit: <strong>" . SMS_RATE_LIMIT_PER_HOUR . " SMS per student</strong></p>";
echo "<p>Daily limit: <strong>" . SMS_RATE_LIMIT_PER_DAY . " SMS per student</strong></p>";

// Check API URL
echo "<h3>🌐 API Endpoint</h3>";
echo "<p>Brevo SMS API URL: <code>" . BREVO_SMS_API_URL . "</code></p>";

echo "</div>";

// Test phone number validation
echo "<h3>📞 Phone Number Validation Test</h3>";
$testNumbers = [
    '09123456789' => 'Valid Philippine number',
    '0912345678' => 'Too short',
    '08123456789' => 'Wrong prefix (should start with 09)',
    '+639123456789' => 'With country code',
    '091234567890' => 'Too long'
];

echo "<table border='1' cellpadding='10' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
echo "<tr style='background: #f0f0f0;'><th>Phone Number</th><th>Description</th><th>Validation Result</th></tr>";

foreach ($testNumbers as $number => $description) {
    $isValid = validatePhilippinePhoneNumber($number);
    $formatted = formatPhoneNumberForSMS($number);
    $status = $isValid ? '✅ Valid' : '❌ Invalid';
    $color = $isValid ? 'green' : 'red';
    
    echo "<tr>";
    echo "<td><code>$number</code></td>";
    echo "<td>$description</td>";
    echo "<td style='color: $color;'>$status</td>";
    echo "</tr>";
}

echo "</table>";

// Check if SMS service class exists
echo "<h3>🔧 SMS Service Class</h3>";
if (file_exists('sms_service.php')) {
    echo "<p style='color: green;'>✅ SMS Service class file exists</p>";
} else {
    echo "<p style='color: red;'>❌ SMS Service class file not found</p>";
}

// Check if debug log file exists
echo "<h3>📝 Debug Log</h3>";
if (file_exists('sms_debug.log')) {
    $logSize = filesize('sms_debug.log');
    echo "<p style='color: green;'>✅ Debug log file exists (Size: " . number_format($logSize) . " bytes)</p>";
    if ($logSize > 0) {
        echo "<p><a href='sms_debug.log' target='_blank'>View Debug Log</a></p>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ Debug log file not found (will be created when first SMS is sent)</p>";
}

echo "<h3>🚀 Ready to Test?</h3>";
echo "<p>If everything looks good above, you can:</p>";
echo "<ul>";
echo "<li><a href='test_sms.php'>Run SMS Test Script</a> (sends actual SMS messages)</li>";
echo "<li>Register a new student with SMS enabled</li>";
echo "<li>Test attendance tapping with RFID cards</li>";
echo "</ul>";

echo "<hr>";
echo "<p><em>Configuration checked at: " . date('Y-m-d H:i:s') . "</em></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 900px;
    margin: 0 auto;
    padding: 20px;
    background-color: #f5f5f5;
}
h2, h3 {
    color: #333;
}
table {
    margin: 15px 0;
    background: white;
    border-radius: 5px;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
th, td {
    text-align: left;
    padding: 12px;
}
th {
    background-color: #f8f9fa;
    font-weight: bold;
}
code {
    background-color: #f1f1f1;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: monospace;
}
ul {
    background-color: #fff;
    padding: 15px;
    border-radius: 5px;
    border-left: 4px solid #007cba;
}
a {
    color: #007cba;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
</style>
