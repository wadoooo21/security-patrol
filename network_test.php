<?php
/**
 * Network Connectivity Test
 * 
 * This script tests various network connectivity issues that might prevent SMS from working.
 */

echo "<h2>🌐 Network Connectivity Test</h2>";
echo "<div style='background: #f9f9f9; padding: 20px; border-radius: 8px; margin: 20px 0;'>";

// Test 1: Check if cURL is available
echo "<h3>1. cURL Extension Check</h3>";
if (function_exists('curl_init')) {
    echo "<p style='color: green;'>✅ cURL is available</p>";
} else {
    echo "<p style='color: red;'>❌ cURL is not available - this is required for SMS</p>";
    exit;
}

// Test 2: Check if allow_url_fopen is enabled
echo "<h3>2. URL Functions Check</h3>";
if (ini_get('allow_url_fopen')) {
    echo "<p style='color: green;'>✅ allow_url_fopen is enabled</p>";
} else {
    echo "<p style='color: orange;'>⚠️ allow_url_fopen is disabled (not critical for cURL)</p>";
}

// Test 3: Test basic internet connectivity
echo "<h3>3. Basic Internet Connectivity Test</h3>";
$testUrl = 'https://www.google.com';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $testUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($response && $httpCode == 200) {
    echo "<p style='color: green;'>✅ Basic internet connectivity works</p>";
} else {
    echo "<p style='color: red;'>❌ Basic internet connectivity failed</p>";
    echo "<p>Error: $error</p>";
}

// Test 4: Test Brevo API connectivity specifically
echo "<h3>4. Brevo API Connectivity Test</h3>";
$brevoUrl = 'https://api.brevo.com/v3/transactionalSMS/sms';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $brevoUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'api-key: xsmtpsib-c9c976fed04ea5f54c223cb3ac2ae8b4dee33601f26050b32edd265dbb0b6e7f-GNXxhrvQLwJtzOq'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
$info = curl_getinfo($ch);
curl_close($ch);

if ($error) {
    echo "<p style='color: red;'>❌ Brevo API connection failed</p>";
    echo "<p><strong>Error:</strong> $error</p>";
    echo "<p><strong>Error Code:</strong> " . curl_errno($ch) . "</p>";
} else {
    echo "<p style='color: green;'>✅ Brevo API is reachable</p>";
    echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
}

echo "<p><strong>Connection Info:</strong></p>";
echo "<ul>";
echo "<li>Total Time: " . $info['total_time'] . " seconds</li>";
echo "<li>DNS Lookup Time: " . $info['namelookup_time'] . " seconds</li>";
echo "<li>Connect Time: " . $info['connect_time'] . " seconds</li>";
echo "</ul>";

// Test 5: Test with different DNS servers
echo "<h3>5. DNS Resolution Test</h3>";
$dnsServers = [
    '8.8.8.8' => 'Google DNS',
    '1.1.1.1' => 'Cloudflare DNS',
    '208.67.222.222' => 'OpenDNS'
];

foreach ($dnsServers as $dns => $name) {
    $result = gethostbyname('api.brevo.com');
    if ($result !== 'api.brevo.com') {
        echo "<p style='color: green;'>✅ DNS resolution works: api.brevo.com → $result</p>";
        break;
    } else {
        echo "<p style='color: red;'>❌ DNS resolution failed with $name</p>";
    }
}

// Test 6: Check firewall/proxy settings
echo "<h3>6. Server Environment Check</h3>";
echo "<p><strong>PHP Version:</strong> " . PHP_VERSION . "</p>";
echo "<p><strong>Server Software:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "<p><strong>Operating System:</strong> " . PHP_OS . "</p>";

// Check if we're behind a proxy
$proxyVars = ['HTTP_PROXY', 'HTTPS_PROXY', 'http_proxy', 'https_proxy'];
$proxyFound = false;
foreach ($proxyVars as $var) {
    if (getenv($var)) {
        echo "<p><strong>Proxy detected:</strong> $var = " . getenv($var) . "</p>";
        $proxyFound = true;
    }
}
if (!$proxyFound) {
    echo "<p>No proxy environment variables detected</p>";
}

echo "</div>";

echo "<h3>🔧 Troubleshooting Steps</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;'>";
echo "<h4>If DNS resolution fails:</h4>";
echo "<ol>";
echo "<li><strong>Check your internet connection</strong> - Make sure your server can access the internet</li>";
echo "<li><strong>Check DNS settings</strong> - Try using Google DNS (8.8.8.8) or Cloudflare DNS (1.1.1.1)</li>";
echo "<li><strong>Check firewall</strong> - Ensure outbound HTTPS (port 443) is allowed</li>";
echo "<li><strong>Check proxy settings</strong> - If behind a corporate firewall, configure proxy settings</li>";
echo "</ol>";

echo "<h4>If you're using XAMPP locally:</h4>";
echo "<ol>";
echo "<li><strong>Check Windows Firewall</strong> - Allow XAMPP through Windows Firewall</li>";
echo "<li><strong>Check Antivirus</strong> - Some antivirus software blocks outbound connections</li>";
echo "<li><strong>Try different network</strong> - Test from a different internet connection</li>";
echo "<li><strong>Check ISP restrictions</strong> - Some ISPs block certain API endpoints</li>";
echo "</ol>";
echo "</div>";

echo "<h3>🚀 Alternative Solutions</h3>";
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; border-left: 4px solid #17a2b8;'>";
echo "<p>If the network issue persists, you can:</p>";
echo "<ul>";
echo "<li><strong>Use a different SMS provider</strong> - Try Twilio, Nexmo, or local SMS gateways</li>";
echo "<li><strong>Use email notifications instead</strong> - Modify the system to send emails</li>";
echo "<li><strong>Deploy to a cloud server</strong> - Use services like Heroku, DigitalOcean, or AWS</li>";
echo "<li><strong>Contact your hosting provider</strong> - They may have network restrictions</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<p><em>Network test completed at: " . date('Y-m-d H:i:s') . "</em></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 900px;
    margin: 0 auto;
    padding: 20px;
    background-color: #f5f5f5;
}
h2, h3, h4 {
    color: #333;
}
ul, ol {
    background-color: #fff;
    padding: 15px;
    border-radius: 5px;
}
</style>
