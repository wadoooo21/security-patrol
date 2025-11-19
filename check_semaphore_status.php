<?php
/**
 * Check Semaphore Account Status
 * This will help diagnose why SMS is sent but not received
 */

require_once 'sms_config.php';

echo "<h2>🔍 Semaphore Account Status Check</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Check API key
$apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
if (empty($apiKey)) {
    echo "<p style='color: red;'><strong>❌ ERROR:</strong> API key not configured!</p>";
    exit;
}

echo "<h3>1. API Key Status</h3>";
echo "<p><strong>API Key:</strong> " . substr($apiKey, 0, 8) . "...</p>";

// Check account status via Semaphore API
echo "<h3>2. Account Status Check</h3>";

$apiUrl = 'https://api.semaphore.co/api/v4/account';
$query = http_build_query(['apikey' => $apiKey]);
$url = $apiUrl . '?' . $query;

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
    echo "<p><strong>Response:</strong></p>";
    echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd; max-height: 300px; overflow-y: auto;'>";
    echo htmlspecialchars($response);
    echo "</pre>";
    
    if ($httpCode == 200) {
        $data = json_decode($response, true);
        if ($data) {
            echo "<h4>Account Details:</h4>";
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
            
            // Check if account is approved
            if (isset($data['status']) && $data['status'] !== 'approved') {
                echo "<p style='color: orange;'><strong>⚠️ WARNING:</strong> Account status is not 'approved'. This may prevent SMS delivery.</p>";
            }
            
            // Check credits
            if (isset($data['credit']) && $data['credit'] <= 0) {
                echo "<p style='color: red;'><strong>❌ ERROR:</strong> No credits remaining. Add credits to send SMS.</p>";
            }
        }
    } else {
        echo "<p style='color: red;'><strong>❌ API Error:</strong> HTTP $httpCode</p>";
    }
}

// Check recent messages
echo "<h3>3. Recent Messages Check</h3>";

$messagesUrl = 'https://api.semaphore.co/api/v4/messages';
$query = http_build_query(['apikey' => $apiKey, 'limit' => 5]);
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

if ($error) {
    echo "<p style='color: red;'><strong>❌ cURL Error:</strong> $error</p>";
} else {
    echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
    if ($httpCode == 200) {
        $messages = json_decode($response, true);
        if (is_array($messages) && count($messages) > 0) {
            echo "<p><strong>Recent Messages:</strong></p>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Time</th><th>Recipient</th><th>Status</th><th>Message</th></tr>";
            foreach ($messages as $msg) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($msg['created_at'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($msg['recipient'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($msg['status'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars(substr($msg['message'] ?? 'N/A', 0, 50) . '...') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p><strong>No recent messages found.</strong></p>";
        }
    } else {
        echo "<p style='color: red;'><strong>❌ Failed to fetch messages:</strong> HTTP $httpCode</p>";
    }
}

echo "<hr>";
echo "<h3>🔧 Troubleshooting Steps</h3>";
echo "<ol>";
echo "<li><strong>Check Account Status:</strong> Go to <a href='https://semaphore.co' target='_blank'>semaphore.co</a> and log in</li>";
echo "<li><strong>Verify Credits:</strong> Make sure you have sufficient credits</li>";
echo "<li><strong>Check Approval:</strong> Ensure your account is approved (not pending)</li>";
echo "<li><strong>Phone Number Format:</strong> Use format 09123456789 (11 digits, no spaces)</li>";
echo "<li><strong>Network Issues:</strong> Try different phone numbers/networks</li>";
echo "<li><strong>Wait Time:</strong> SMS can take 1-5 minutes to arrive</li>";
echo "<li><strong>Check Spam:</strong> Look in spam/junk folder</li>";
echo "</ol>";

echo "<h3>📱 Common Issues</h3>";
echo "<ul>";
echo "<li><strong>Account Not Approved:</strong> New accounts need approval</li>";
echo "<li><strong>No Credits:</strong> Add credits to your account</li>";
echo "<li><strong>Wrong Phone Format:</strong> Must be 09123456789</li>";
echo "<li><strong>Network Blocking:</strong> Some networks block SMS</li>";
echo "<li><strong>Rate Limiting:</strong> Too many SMS sent too quickly</li>";
echo "</ul>";
?>
