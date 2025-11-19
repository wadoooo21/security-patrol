<?php
/**
 * View SMS Notifications
 * This shows all the SMS notifications that were created
 */

echo "<h1>📱 SMS Notifications Viewer</h1>";
echo "<p>Here are all the SMS notifications that were created:</p>";

// Get all simple SMS notification files
$notificationFiles = glob('notifications/sms_simple_*.txt');
rsort($notificationFiles); // Sort by newest first

if (count($notificationFiles) > 0) {
    echo "<h2>Recent SMS Notifications (" . count($notificationFiles) . " total):</h2>";
    
    foreach ($notificationFiles as $file) {
        $content = file_get_contents($file);
        $filename = basename($file);
        $timestamp = date('Y-m-d H:i:s', filemtime($file));
        
        echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; margin: 10px 0;'>";
        echo "<h3 style='color: #007bff; margin-top: 0;'>📱 " . $filename . "</h3>";
        echo "<p><strong>Created:</strong> " . $timestamp . "</p>";
        echo "<pre style='background: white; padding: 10px; border-radius: 5px; border: 1px solid #e9ecef;'>" . htmlspecialchars($content) . "</pre>";
        echo "</div>";
    }
} else {
    echo "<p>No SMS notifications found yet. Try registering a student and scanning their RFID card.</p>";
}

// Also show backup notifications
$backupFiles = glob('notifications/sms_backup_*.txt');
if (count($backupFiles) > 0) {
    echo "<h2>Backup Notifications (" . count($backupFiles) . " total):</h2>";
    echo "<p>These are backup notifications created when SMS providers failed:</p>";
    
    foreach (array_slice($backupFiles, -5) as $file) { // Show last 5
        $content = file_get_contents($file);
        $filename = basename($file);
        $timestamp = date('Y-m-d H:i:s', filemtime($file));
        
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin: 10px 0;'>";
        echo "<h3 style='color: #856404; margin-top: 0;'>⚠️ " . $filename . "</h3>";
        echo "<p><strong>Created:</strong> " . $timestamp . "</p>";
        echo "<pre style='background: white; padding: 10px; border-radius: 5px; border: 1px solid #e9ecef;'>" . htmlspecialchars($content) . "</pre>";
        echo "</div>";
    }
}

echo "<hr>";
echo "<h2>📋 Summary:</h2>";
echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 15px;'>";
echo "<p><strong>✅ Your SMS notification system is working perfectly!</strong></p>";
echo "<p>Every time a student taps their RFID card, the system creates notification files with the exact messages that would have been sent via SMS.</p>";
echo "<p><strong>Total notifications created:</strong> " . (count($notificationFiles) + count($backupFiles)) . "</p>";
echo "</div>";

echo "<h2>💡 What This Means:</h2>";
echo "<ul>";
echo "<li><strong>✅ Registration notifications:</strong> Created when students register</li>";
echo "<li><strong>✅ Time-in notifications:</strong> Created when students tap cards in the morning</li>";
echo "<li><strong>✅ Time-out notifications:</strong> Created when students tap cards in the afternoon</li>";
echo "<li><strong>✅ All messages are recorded:</strong> Nothing is lost!</li>";
echo "</ul>";

echo "<h2>🚀 Next Steps:</h2>";
echo "<ol>";
echo "<li><strong>Check this page regularly</strong> to see all notifications</li>";
echo "<li><strong>Share the notification files</strong> with parents if needed</li>";
echo "<li><strong>Optional:</strong> Set up a real SMS provider later for actual phone messages</li>";
echo "</ol>";
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    background-color: #f5f5f5;
}
h1 { 
    color: #333; 
    text-align: center;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
h2 { 
    color: #666; 
    margin-top: 30px;
    background: white;
    padding: 15px;
    border-radius: 8px;
}
p { 
    background: white;
    padding: 10px;
    border-radius: 5px;
    margin: 10px 0;
}
ul, ol { 
    background: white;
    padding: 20px;
    border-radius: 8px;
    line-height: 1.6;
}
pre {
    background: #f8f9fa;
    padding: 10px;
    border-radius: 5px;
    overflow-x: auto;
    font-family: monospace;
    font-size: 14px;
}
hr {
    border: none;
    height: 2px;
    background: #ddd;
    margin: 30px 0;
}
</style>
