<?php
/**
 * Phone Number Format Validator
 * Validates Philippine mobile number format
 */

echo "<h2>📱 Phone Number Format Validator</h2>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

function validatePhoneNumber($phone) {
    $phone = trim($phone);
    
    // Remove all non-digits
    $digits = preg_replace('/\D/', '', $phone);
    
    // Check if it's exactly 11 digits starting with 09
    if (preg_match('/^09(\d{9})$/', $digits, $matches)) {
        return [
            'valid' => true,
            'formatted' => '+63' . $matches[1],
            'original' => $phone,
            'digits' => $digits
        ];
    }
    
    return [
        'valid' => false,
        'error' => 'Invalid format. Must be 09123456789 (11 digits starting with 09)',
        'original' => $phone,
        'digits' => $digits
    ];
}

echo "<h3>Test Phone Number Format</h3>";
echo "<p>Enter a phone number to validate its format:</p>";

echo "<form method='post' style='background: #f9f9f9; padding: 15px; border: 1px solid #ddd; border-radius: 5px;'>";
echo "<p><label><strong>Phone Number:</strong><br>";
echo "<input type='text' name='phone' placeholder='09123456789' required style='width: 200px; padding: 5px; border: 1px solid #ddd; border-radius: 3px;'></label></p>";
echo "<p><button type='submit' name='validate' style='background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer; border-radius: 3px;'>Validate Format</button></p>";
echo "</form>";

if (isset($_POST['validate'])) {
    $phone = $_POST['phone'];
    
    if (empty($phone)) {
        echo "<p style='color: red;'><strong>❌ ERROR:</strong> Please enter a phone number!</p>";
    } else {
        $result = validatePhoneNumber($phone);
        
        echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>📱 Validation Result</h4>";
        echo "<p><strong>Original:</strong> " . htmlspecialchars($result['original']) . "</p>";
        echo "<p><strong>Digits Only:</strong> " . htmlspecialchars($result['digits']) . "</p>";
        
        if ($result['valid']) {
            echo "<div style='background: #d4edda; padding: 10px; border: 1px solid #28a745; border-radius: 3px; margin: 10px 0;'>";
            echo "<p style='color: #155724; margin: 0;'><strong>✅ VALID FORMAT</strong></p>";
            echo "</div>";
            echo "<p><strong>Formatted for SMS:</strong> " . $result['formatted'] . "</p>";
            echo "<p><strong>Length:</strong> " . strlen($result['digits']) . " digits</p>";
        } else {
            echo "<div style='background: #f8d7da; padding: 10px; border: 1px solid #dc3545; border-radius: 3px; margin: 10px 0;'>";
            echo "<p style='color: #721c24; margin: 0;'><strong>❌ INVALID FORMAT</strong></p>";
            echo "</div>";
            echo "<p style='color: #721c24;'><strong>Error:</strong> " . $result['error'] . "</p>";
        }
        echo "</div>";
    }
}

echo "<hr>";
echo "<h3>📋 Valid Phone Number Formats</h3>";
echo "<div style='background: #e7f3ff; padding: 15px; border: 1px solid #007cba; border-radius: 5px;'>";
echo "<h4>✅ Correct Formats:</h4>";
echo "<ul>";
echo "<li><strong>09123456789</strong> - 11 digits starting with 09</li>";
echo "<li><strong>0912 345 6789</strong> - With spaces (will be cleaned)</li>";
echo "<li><strong>0912-345-6789</strong> - With dashes (will be cleaned)</li>";
echo "</ul>";

echo "<h4>❌ Invalid Formats:</h4>";
echo "<ul>";
echo "<li><strong>9123456789</strong> - Missing 0 at start</li>";
echo "<li><strong>0912345678</strong> - Only 10 digits</li>";
echo "<li><strong>091234567890</strong> - 12 digits (too long)</li>";
echo "<li><strong>+639123456789</strong> - International format not supported</li>";
echo "<li><strong>639123456789</strong> - Missing + and 0</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 15px; border: 1px solid #ffc107; border-radius: 5px; margin-top: 10px;'>";
echo "<h4>💡 Tips for SMS Success:</h4>";
echo "<ul>";
echo "<li>Use exactly <strong>09123456789</strong> format</li>";
echo "<li>No spaces, dashes, or special characters</li>";
echo "<li>Must be 11 digits total</li>";
echo "<li>Must start with 09</li>";
echo "<li>Test with different phone numbers</li>";
echo "</ul>";
echo "</div>";
?>
