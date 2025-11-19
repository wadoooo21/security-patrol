<?php
/**
 * Direct SMS Test
 * Test SMS directly using the API key without the service class
 */

echo "<h2>🧪 Direct SMS Test</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Load configuration
require_once 'sms_config.php';

// Check if API key is defined
if (!defined('SEMAPHORE_API_KEY') || empty(SEMAPHORE_API_KEY)) {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> SEMAPHORE_API_KEY is not defined or empty!</p>";
    exit;
}

$apiKey = SEMAPHORE_API_KEY;
$senderName = defined('SEMAPHORE_SENDER_NAME') ? SEMAPHORE_SENDER_NAME : 'SEMAPHORE';

echo "<h3>1. Configuration</h3>";
echo "<p><strong>API Key:</strong> " . substr($apiKey, 0, 8) . "...</p>";
echo "<p><strong>Sender Name:</strong> $senderName</p>";

// Test phone number
$testPhone = '09123456789'; // CHANGE THIS TO YOUR ACTUAL PHONE NUMBER

echo "<h3>2. SMS Test</h3>";
echo "<p><strong>⚠️ IMPORTANT:</strong> Change the phone number below to your actual number!</p>";

echo "<form method='post' style='background: #f9f9f9; padding: 15px; border: 1px solid #ddd;'>";
echo "<p><label><strong>Your Phone Number:</strong><br>";
echo "<input type='text' name='phone' value='$testPhone' placeholder='09123456789' required style='width: 200px; padding: 5px;'></label></p>";
echo "<p><button type='submit' name='send_test' style='background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer;'>Send Direct SMS</button></p>";
echo "</form>";

if (isset($_POST['send_test'])) {
    $phone = $_POST['phone'];
    
    if (empty($phone)) {
        echo "<p style='color: red;'><strong>❌ ERROR:</strong> Please enter a phone number!</p>";
    } elseif ($phone === '09123456789') {
        echo "<p style='color: orange;'><strong>⚠️ WARNING:</strong> Please change the phone number to your actual number!</p>";
    } else {
        echo "<p><strong>Sending SMS to:</strong> $phone</p>";
        
        // Format phone number
        $formattedPhone = $phone;
        if (preg_match('/^09(\d{9})$/', $phone, $matches)) {
            $formattedPhone = '+63' . $matches[1];
        }
        
        echo "<p><strong>Formatted Phone:</strong> $formattedPhone</p>";
        
        // Send SMS directly
        $apiUrl = 'https://api.semaphore.co/api/v4/messages';
        $message = 'Direct SMS test from RFID Attendance System. If you receive this, SMS is working!';
        
        $postData = [
            'apikey' => $apiKey,
            'number' => $formattedPhone,
            'message' => $message,
            'sendername' => $senderName
        ];
        
        echo "<p><strong>Post Data:</strong></p>";
        echo "<pre>" . print_r($postData, true) . "</pre>";
        
        // Make cURL request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        echo "<h4>Response Details</h4>";
        echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
        echo "<p><strong>Response:</strong> " . htmlspecialchars($response) . "</p>";
        
        if ($error) {
            echo "<p style='color: red;'><strong>❌ cURL Error:</strong> $error</p>";
        } else {
            if ($httpCode == 200) {
                echo "<p style='color: green;'><strong>✅ SUCCESS!</strong> SMS sent successfully!</p>";
                echo "<p>Check your phone for the test message.</p>";
            } else {
                echo "<p style='color: red;'><strong>❌ FAILED!</strong> HTTP Code: $httpCode</p>";
                echo "<p>Response: " . htmlspecialchars($response) . "</p>";
            }
        }
    }
}

echo "<hr>";
echo "<h3>📋 What This Test Does</h3>";
echo "<p>This test bypasses the SMS service class and sends SMS directly to Semaphore API.</p>";
echo "<p>If this works, the issue is in the SMS service class.</p>";
echo "<p>If this fails, the issue is with the API key or Semaphore account.</p>";

echo "<h3>🔧 Troubleshooting</h3>";
echo "<ul>";
echo "<li>Make sure your phone number is in format: 09123456789</li>";
echo "<li>Check that your Semaphore account is approved</li>";
echo "<li>Verify you have sufficient credits</li>";
echo "<li>Check the response for specific error messages</li>";
echo "</ul>";
?>
