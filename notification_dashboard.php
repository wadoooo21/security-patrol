<?php
/**
 * Complete Notification Dashboard
 * 
 * View all notifications (SMS, registration, attendance)
 */

require_once 'working_sms_system.php';

$smsService = new WorkingSMSSystem();
$smsNotifications = $smsService->getAllSMSNotifications();

// Get all other notifications
$allFiles = glob('notifications/*.txt');
$allNotifications = [];

foreach ($allFiles as $file) {
    if (strpos($file, 'sms_simple_') === false) { // Skip simple files
        $content = file_get_contents($file);
        $notification = json_decode($content, true);
        if ($notification) {
            $allNotifications[] = $notification;
        }
    }
}

// Sort by timestamp (newest first)
usort($allNotifications, function($a, $b) {
    return strtotime($b['timestamp']) - strtotime($a['timestamp']);
});

echo "<h2>📱 Complete Notification Dashboard</h2>";

// Statistics
$totalNotifications = count($allNotifications);
$smsCount = count($smsNotifications);
$registrationCount = count(array_filter($allNotifications, function($n) { 
    return isset($n['type']) && $n['type'] === 'sms_notification' && strpos($n['message'], 'registered') !== false; 
}));
$attendanceCount = count(array_filter($allNotifications, function($n) { 
    return isset($n['type']) && $n['type'] === 'sms_notification' && strpos($n['message'], 'checked') !== false; 
}));

echo "<div style='display: flex; gap: 20px; margin: 20px 0; flex-wrap: wrap;'>";
echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; border-left: 4px solid #2196f3; flex: 1; min-width: 200px;'>";
echo "<h3 style='margin: 0; color: #2196f3;'>$totalNotifications</h3>";
echo "<p style='margin: 5px 0 0 0;'>Total Notifications</p>";
echo "</div>";

echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 8px; border-left: 4px solid #4caf50; flex: 1; min-width: 200px;'>";
echo "<h3 style='margin: 0; color: #4caf50;'>$registrationCount</h3>";
echo "<p style='margin: 5px 0 0 0;'>Registration SMS</p>";
echo "</div>";

echo "<div style='background: #fff3e0; padding: 20px; border-radius: 8px; border-left: 4px solid #ff9800; flex: 1; min-width: 200px;'>";
echo "<h3 style='margin: 0; color: #ff9800;'>$attendanceCount</h3>";
echo "<p style='margin: 5px 0 0 0;'>Attendance SMS</p>";
echo "</div>";

echo "<div style='background: #f3e5f5; padding: 20px; border-radius: 8px; border-left: 4px solid #9c27b0; flex: 1; min-width: 200px;'>";
echo "<h3 style='margin: 0; color: #9c27b0;'>$smsCount</h3>";
echo "<p style='margin: 5px 0 0 0;'>SMS Notifications</p>";
echo "</div>";
echo "</div>";

// Notifications list
if (!empty($allNotifications)) {
    echo "<h3>📋 Recent Notifications</h3>";
    
    foreach ($allNotifications as $notification) {
        $typeColor = '#2196f3'; // Default blue
        $typeText = 'Notification';
        $icon = '📱';
        
        if (isset($notification['type'])) {
            if ($notification['type'] === 'sms_notification') {
                if (strpos($notification['message'], 'registered') !== false) {
                    $typeColor = '#4caf50';
                    $typeText = 'Registration SMS';
                    $icon = '📝';
                } elseif (strpos($notification['message'], 'checked') !== false) {
                    $typeColor = '#ff9800';
                    $typeText = 'Attendance SMS';
                    $icon = '⏰';
                } else {
                    $typeColor = '#9c27b0';
                    $typeText = 'SMS Notification';
                    $icon = '📱';
                }
            }
        }
        
        echo "<div style='background: #fff; padding: 20px; margin: 10px 0; border-radius: 8px; border-left: 4px solid $typeColor; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>";
        
        echo "<div style='display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;'>";
        echo "<div>";
        echo "<h4 style='margin: 0 0 5px 0; color: #333;'>$icon $typeText</h4>";
        if (isset($notification['phone_number'])) {
            echo "<p style='margin: 0; color: #666; font-size: 14px;'>To: " . htmlspecialchars($notification['phone_number']) . "</p>";
        }
        if (isset($notification['student_name'])) {
            echo "<p style='margin: 0; color: #666; font-size: 14px;'>Student: " . htmlspecialchars($notification['student_name']) . "</p>";
        }
        echo "</div>";
        echo "<div style='text-align: right;'>";
        echo "<span style='background: $typeColor; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;'>$typeText</span>";
        echo "<p style='margin: 5px 0 0 0; color: #666; font-size: 12px;'>" . htmlspecialchars($notification['timestamp']) . "</p>";
        echo "</div>";
        echo "</div>";
        
        echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<p style='margin: 0; color: #666; font-size: 14px;'>" . htmlspecialchars($notification['message']) . "</p>";
        echo "</div>";
        
        if (isset($notification['note'])) {
            echo "<div style='background: #e3f2fd; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
            echo "<p style='margin: 0; color: #2196f3; font-size: 12px;'><strong>Note:</strong> " . htmlspecialchars($notification['note']) . "</p>";
            echo "</div>";
        }
        
        echo "</div>";
    }
} else {
    echo "<div style='background: #f8f9fa; padding: 40px; text-align: center; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3 style='color: #666; margin: 0 0 10px 0;'>No Notifications Yet</h3>";
    echo "<p style='color: #666; margin: 0;'>Notifications will appear here when students register or check attendance.</p>";
    echo "</div>";
}

// Quick actions
echo "<h3>🔧 Quick Actions</h3>";
echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; border-left: 4px solid #2196f3;'>";
echo "<p><strong>Test the system:</strong></p>";
echo "<ul>";
echo "<li><a href='test_working_sms.php' target='_blank'>Test SMS System</a> - Test all SMS functionality</li>";
echo "<li><a href='studentregistration.php' target='_blank'>Register Student</a> - Create a new student with SMS</li>";
echo "<li><a href='attendancereport.php' target='_blank'>View Attendance</a> - Check attendance records</li>";
echo "<li><a href='simple_dashboard.php' target='_blank'>Simple Dashboard</a> - View basic notifications</li>";
echo "</ul>";
echo "</div>";

// Show activity logs
echo "<h3>📝 Activity Logs</h3>";
$logFiles = ['working_sms_debug.log', 'real_sms_debug.log', 'notification_log.txt'];
$allLogs = [];

foreach ($logFiles as $logFile) {
    if (file_exists($logFile)) {
        $log = file_get_contents($logFile);
        $logLines = explode("\n", $log);
        foreach ($logLines as $line) {
            if (trim($line)) {
                $allLogs[] = "[" . basename($logFile) . "] " . $line;
            }
        }
    }
}

if (!empty($allLogs)) {
    $recentLogs = array_slice($allLogs, -20); // Last 20 entries
    
    echo "<div style='background: #f5f5f5; padding: 15px; border-radius: 5px; max-height: 300px; overflow-y: auto;'>";
    echo "<pre style='margin: 0; font-family: monospace; font-size: 12px;'>";
    foreach ($recentLogs as $line) {
        echo htmlspecialchars($line) . "\n";
    }
    echo "</pre>";
    echo "</div>";
} else {
    echo "<p style='color: #666;'>No activity logs found.</p>";
}

echo "<hr>";
echo "<p><em>Dashboard updated at: " . date('Y-m-d H:i:s') . "</em></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
    background-color: #f5f5f5;
}
h2, h3, h4 {
    color: #333;
}
a {
    color: #2196f3;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
ul {
    background-color: #fff;
    padding: 15px;
    border-radius: 5px;
}
</style>
