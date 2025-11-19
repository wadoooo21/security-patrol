<?php
/**
 * Comprehensive SMS Debug
 * Complete troubleshooting for SMS delivery issues
 */

require_once 'sms_config.php';
require_once 'semaphore_sms_service.php';

echo "<h2>🔍 Comprehensive SMS Debug</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Step 1: Check configuration
echo "<h3>1. Configuration Check</h3>";
$apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
$enabled = defined('SEMAPHORE_ENABLED') ? SEMAPHORE_ENABLED : false;

echo "<p><strong>Semaphore Enabled:</strong> " . ($enabled ? '✅ YES' : '❌ NO') . "</p>";
echo "<p><strong>API Key:</strong> " . (empty($apiKey) ? '❌ NOT SET' : '✅ SET (' . substr($apiKey, 0, 8) . '...)') . "</p>";

if (empty($apiKey)) {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> API key not configured!</p>";
    exit;
}

// Step 2: Check account status
echo "<h3>2. Account Status Check</h3>";
$accountUrl = 'https://api.semaphore.co/api/v4/account';
$query = http_build_query(['apikey' => $apiKey]);
$url = $accountUrl . '?' . $query;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo "<p style='color: red;'><strong>❌ cURL Error:</strong> $error</p>";
} else {
    echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
    if ($httpCode == 200) {
        $data = json_decode($response, true);
        if ($data) {
            echo "<div style='background: #f0f8ff; padding: 15px; border: 1px solid #007cba; border-radius: 5px;'>";
            echo "<h4>📊 Account Information</h4>";
            echo "<ul>";
            if (isset($data['credit'])) {
                echo "<li><strong>Credits:</strong> " . $data['credit'] . "</li>";
            }
            if (isset($data['status'])) {
                echo "<li><strong>Status:</strong> " . $data['status'] . "</li>";
            }
            if (isset($data['account_name'])) {
                echo "<li><strong>Account Name:</strong> " . $data['account_name'] . "</li>";
            }
            if (isset($data['account_id'])) {
                echo "<li><strong>Account ID:</strong> " . $data['account_id'] . "</li>";
            }
            echo "</ul>";
            echo "</div>";
            
            // Check for issues
            $issues = [];
            if (isset($data['status']) && $data['status'] !== 'approved') {
                $issues[] = "Account status is '" . $data['status'] . "' (should be 'approved')";
            }
            if (isset($data['credit']) && $data['credit'] <= 0) {
                $issues[] = "No credits remaining (" . $data['credit'] . ")";
            }
            
            if (!empty($issues)) {
                echo "<div style='background: #fff3cd; padding: 15px; border: 1px solid #ffc107; border-radius: 5px;'>";
                echo "<h4>⚠️ Account Issues Found</h4>";
                echo "<ul>";
                foreach ($issues as $issue) {
                    echo "<li style='color: #856404;'>" . $issue . "</li>";
                }
                echo "</ul>";
                echo "</div>";
            } else {
                echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #28a745; border-radius: 5px;'>";
                echo "<h4>✅ Account Status OK</h4>";
                echo "<p>Your account appears to be in good standing.</p>";
                echo "</div>";
            }
        }
    } else {
        echo "<p style='color: red;'><strong>❌ Failed to get account info:</strong> HTTP $httpCode</p>";
        echo "<p>Response: " . htmlspecialchars($response) . "</p>";
    }
}

// Step 3: Test SMS sending
echo "<h3>3. SMS Test</h3>";
echo "<p><strong>⚠️ IMPORTANT:</strong> Enter your actual phone number below!</p>";

$testPhone = '09123456789'; // CHANGE THIS TO YOUR ACTUAL PHONE NUMBER

echo "<form method='post' style='background: #f9f9f9; padding: 15px; border: 1px solid #ddd; border-radius: 5px;'>";
echo "<p><label><strong>Your Phone Number:</strong><br>";
echo "<input type='text' name='phone' value='$testPhone' placeholder='09123456789' required style='width: 200px; padding: 5px; border: 1px solid #ddd; border-radius: 3px;'></label></p>";
echo "<p><button type='submit' name='send_test' style='background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer; border-radius: 3px;'>Send Test SMS</button></p>";
echo "</form>";

if (isset($_POST['send_test'])) {
    $phone = $_POST['phone'];
    
    if (empty($phone)) {
        echo "<p style='color: red;'><strong>❌ ERROR:</strong> Please enter a phone number!</p>";
    } elseif ($phone === '09123456789') {
        echo "<p style='color: orange;'><strong>⚠️ WARNING:</strong> Please change the phone number to your actual number!</p>";
    } else {
        echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px;'>";
        echo "<h4>📱 Sending Test SMS</h4>";
        echo "<p><strong>Phone:</strong> $phone</p>";
        
        $smsService = new SemaphoreSMSService();
        $result = $smsService->testSMS($phone);
        
        echo "<p><strong>Send Result:</strong> " . ($result['success'] ? '✅ SUCCESS' : '❌ FAILED') . "</p>";
        echo "<p><strong>Message:</strong> " . $result['message'] . "</p>";
        
        if ($result['success']) {
            echo "<div style='background: #d4edda; padding: 10px; border: 1px solid #28a745; border-radius: 3px; margin: 10px 0;'>";
            echo "<p style='color: #155724; margin: 0;'><strong>✅ SMS sent successfully!</strong></p>";
            echo "</div>";
            
            // Check delivery status
            echo "<h4>📊 Checking Delivery Status</h4>";
            echo "<p>Checking recent messages for delivery status...</p>";
            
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
                    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
                    echo "<tr style='background: #f8f9fa;'>";
                    echo "<th style='padding: 8px; border: 1px solid #dee2e6;'>Time</th>";
                    echo "<th style='padding: 8px; border: 1px solid #dee2e6;'>Recipient</th>";
                    echo "<th style='padding: 8px; border: 1px solid #dee2e6;'>Status</th>";
                    echo "<th style='padding: 8px; border: 1px solid #dee2e6;'>Network</th>";
                    echo "<th style='padding: 8px; border: 1px solid #dee2e6;'>Message</th>";
                    echo "</tr>";
                    
                    $found = false;
                    foreach ($messages as $msg) {
                        $isRecent = isset($msg['recipient']) && strpos($msg['recipient'], substr($phone, -9)) !== false;
                        if ($isRecent) $found = true;
                        
                        $rowStyle = $isRecent ? "background: #fff3cd;" : "";
                        $statusStyle = isset($msg['status']) && $msg['status'] === 'Sent' ? "color: green; font-weight: bold;" : "color: orange;";
                        
                        echo "<tr style='$rowStyle'>";
                        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>" . htmlspecialchars($msg['created_at'] ?? 'N/A') . "</td>";
                        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>" . htmlspecialchars($msg['recipient'] ?? 'N/A') . "</td>";
                        echo "<td style='padding: 8px; border: 1px solid #dee2e6; $statusStyle'>" . htmlspecialchars($msg['status'] ?? 'N/A') . "</td>";
                        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>" . htmlspecialchars($msg['network'] ?? 'N/A') . "</td>";
                        echo "<td style='padding: 8px; border: 1px solid #dee2e6;'>" . htmlspecialchars(substr($msg['message'] ?? 'N/A', 0, 30) . '...') . "</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                    
                    if (!$found) {
                        echo "<div style='background: #fff3cd; padding: 10px; border: 1px solid #ffc107; border-radius: 3px; margin: 10px 0;'>";
                        echo "<p style='color: #856404; margin: 0;'><strong>⚠️ Your message not found in recent messages.</strong></p>";
                        echo "</div>";
                    }
                } else {
                    echo "<p><strong>No recent messages found.</strong></p>";
                }
            } else {
                echo "<p style='color: red;'><strong>❌ Failed to check delivery status:</strong> " . ($error ?: "HTTP $httpCode") . "</p>";
            }
        } else {
            echo "<div style='background: #f8d7da; padding: 10px; border: 1px solid #dc3545; border-radius: 3px; margin: 10px 0;'>";
            echo "<p style='color: #721c24; margin: 0;'><strong>❌ SMS failed to send:</strong> " . $result['message'] . "</p>";
            echo "</div>";
        }
        echo "</div>";
    }
}

echo "<hr>";
echo "<h3>🔧 Troubleshooting Guide</h3>";
echo "<div style='background: #e7f3ff; padding: 15px; border: 1px solid #007cba; border-radius: 5px;'>";
echo "<h4>📋 If SMS is sent but not received:</h4>";
echo "<ol>";
echo "<li><strong>Check your phone:</strong> Look for the test message</li>";
echo "<li><strong>Wait 1-5 minutes:</strong> SMS delivery can be delayed</li>";
echo "<li><strong>Check spam/junk folder:</strong> Some phones filter SMS</li>";
echo "<li><strong>Try different phone number:</strong> Test with friend/family</li>";
echo "<li><strong>Check network:</strong> Some networks block SMS</li>";
echo "<li><strong>Verify phone format:</strong> Must be exactly 09123456789</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 15px; border: 1px solid #ffc107; border-radius: 5px; margin-top: 10px;'>";
echo "<h4>⚠️ Common Issues:</h4>";
echo "<ul>";
echo "<li><strong>Account not approved:</strong> New accounts need approval</li>";
echo "<li><strong>No credits:</strong> Add credits to your account</li>";
echo "<li><strong>Wrong phone format:</strong> Use 09123456789 (11 digits)</li>";
echo "<li><strong>Network blocking:</strong> Some networks block SMS</li>";
echo "<li><strong>Rate limiting:</strong> Too many SMS sent too quickly</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background: #d1ecf1; padding: 15px; border: 1px solid #17a2b8; border-radius: 5px; margin-top: 10px;'>";
echo "<h4>📞 Need Help?</h4>";
echo "<p>If you're still having issues:</p>";
echo "<ul>";
echo "<li>Go to <a href='https://semaphore.co' target='_blank'>semaphore.co</a> and check your account</li>";
echo "<li>Contact Semaphore support</li>";
echo "<li>Try with different phone numbers/networks</li>";
echo "<li>Check if your phone is blocking SMS</li>";
echo "</ul>";
echo "</div>";
?>
