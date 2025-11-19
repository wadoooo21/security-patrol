<?php
/**
 * Test SMS Delivery Status
 * Send SMS and check delivery status
 */

require_once 'sms_config.php';
require_once 'semaphore_sms_service.php';

echo "<h2>📱 SMS Delivery Test</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Test phone number
$testPhone = '09123456789'; // CHANGE THIS TO YOUR ACTUAL PHONE NUMBER

echo "<h3>1. Send Test SMS</h3>";
echo "<p><strong>⚠️ IMPORTANT:</strong> Enter your actual phone number below!</p>";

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
        
        $smsService = new SemaphoreSMSService();
        $result = $smsService->testSMS($phone);
        
        echo "<h4>SMS Send Result</h4>";
        echo "<p><strong>Success:</strong> " . ($result['success'] ? '✅ YES' : '❌ NO') . "</p>";
        echo "<p><strong>Message:</strong> " . $result['message'] . "</p>";
        
        if ($result['success']) {
            echo "<p style='color: green;'><strong>✅ SMS sent successfully!</strong></p>";
            echo "<p>Now let's check the delivery status...</p>";
            
            // Wait a moment and check delivery status
            echo "<h4>Checking Delivery Status</h4>";
            echo "<p>Please wait while we check the delivery status...</p>";
            
            // Check recent messages to see delivery status
            $apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
            $messagesUrl = 'https://api.semaphore.co/api/v4/messages';
            $query = http_build_query(['apikey' => $apiKey, 'limit' => 10]);
            $url = $messagesUrl . '?' . $query;
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if (!$error && $httpCode == 200) {
                $messages = json_decode($response, true);
                if (is_array($messages) && count($messages) > 0) {
                    echo "<p><strong>Recent Messages:</strong></p>";
                    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
                    echo "<tr><th>Time</th><th>Recipient</th><th>Status</th><th>Network</th><th>Message</th></tr>";
                    
                    $found = false;
                    foreach ($messages as $msg) {
                        if (isset($msg['recipient']) && strpos($msg['recipient'], substr($phone, -9)) !== false) {
                            $found = true;
                            echo "<tr style='background: #ffffcc;'>";
                        } else {
                            echo "<tr>";
                        }
                        echo "<td>" . htmlspecialchars($msg['created_at'] ?? 'N/A') . "</td>";
                        echo "<td>" . htmlspecialchars($msg['recipient'] ?? 'N/A') . "</td>";
                        echo "<td><strong>" . htmlspecialchars($msg['status'] ?? 'N/A') . "</strong></td>";
                        echo "<td>" . htmlspecialchars($msg['network'] ?? 'N/A') . "</td>";
                        echo "<td>" . htmlspecialchars(substr($msg['message'] ?? 'N/A', 0, 30) . '...') . "</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                    
                    if (!$found) {
                        echo "<p style='color: orange;'><strong>⚠️ Your message not found in recent messages.</strong></p>";
                        echo "<p>This could mean:</p>";
                        echo "<ul>";
                        echo "<li>The message is still being processed</li>";
                        echo "<li>There's a delay in the system</li>";
                        echo "<li>The phone number format is incorrect</li>";
                        echo "</ul>";
                    }
                } else {
                    echo "<p><strong>No recent messages found.</strong></p>";
                }
            } else {
                echo "<p style='color: red;'><strong>❌ Failed to check delivery status:</strong> " . ($error ?: "HTTP $httpCode") . "</p>";
            }
            
            echo "<hr>";
            echo "<h4>📱 What to Check</h4>";
            echo "<ol>";
            echo "<li><strong>Check your phone</strong> for the test message</li>";
            echo "<li><strong>Wait 1-5 minutes</strong> - SMS can be delayed</li>";
            echo "<li><strong>Check spam/junk folder</strong> on your phone</li>";
            echo "<li><strong>Try a different phone number</strong> if possible</li>";
            echo "<li><strong>Check your network</strong> - some networks block SMS</li>";
            echo "</ol>";
            
            echo "<h4>🔧 If Still No SMS</h4>";
            echo "<ul>";
            echo "<li>Go to <a href='https://semaphore.co' target='_blank'>semaphore.co</a> and check your account</li>";
            echo "<li>Verify you have sufficient credits</li>";
            echo "<li>Check if your account is approved</li>";
            echo "<li>Try with a different phone number/network</li>";
            echo "<li>Contact Semaphore support if needed</li>";
            echo "</ul>";
        } else {
            echo "<p style='color: red;'><strong>❌ SMS failed to send:</strong> " . $result['message'] . "</p>";
        }
    }
}

echo "<hr>";
echo "<h3>📋 Common Reasons for No SMS Delivery</h3>";
echo "<ul>";
echo "<li><strong>Account Not Approved:</strong> New Semaphore accounts need approval</li>";
echo "<li><strong>No Credits:</strong> Insufficient credits in your account</li>";
echo "<li><strong>Wrong Phone Format:</strong> Must be exactly 09123456789</li>";
echo "<li><strong>Network Issues:</strong> Some networks block or delay SMS</li>";
echo "<li><strong>Rate Limiting:</strong> Too many SMS sent too quickly</li>";
echo "<li><strong>Phone Blocking:</strong> Phone may be blocking SMS</li>";
echo "</ul>";
?>
