<?php
/**
 * Notifications Dashboard
 * 
 * View and manage all file-based notifications
 */

require_once 'file_notifications.php';

$notificationService = new FileNotifications();

// Handle actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $notificationId = $_GET['id'] ?? '';
    
    switch ($action) {
        case 'mark_read':
            if ($notificationService->markAsRead($notificationId)) {
                echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px; border-left: 4px solid #4caf50; margin: 20px 0;'>";
                echo "<h4>✅ Notification marked as read!</h4>";
                echo "</div>";
            }
            break;
            
        case 'delete':
            if ($notificationService->deleteNotification($notificationId)) {
                echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px; border-left: 4px solid #4caf50; margin: 20px 0;'>";
                echo "<h4>✅ Notification deleted!</h4>";
                echo "</div>";
            }
            break;
    }
}

// Get all notifications
$notifications = $notificationService->getAllNotifications(100);

echo "<h2>📁 Notifications Dashboard</h2>";
echo "<p>View and manage all system notifications.</p>";

// Statistics
$totalNotifications = count($notifications);
$unreadNotifications = count(array_filter($notifications, function($n) { return $n['status'] === 'pending'; }));
$readNotifications = count(array_filter($notifications, function($n) { return $n['status'] === 'read'; }));

echo "<div style='display: flex; gap: 20px; margin: 20px 0;'>";
echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; border-left: 4px solid #2196f3; flex: 1;'>";
echo "<h3 style='margin: 0; color: #2196f3;'>$totalNotifications</h3>";
echo "<p style='margin: 5px 0 0 0;'>Total Notifications</p>";
echo "</div>";

echo "<div style='background: #fff3e0; padding: 20px; border-radius: 8px; border-left: 4px solid #ff9800; flex: 1;'>";
echo "<h3 style='margin: 0; color: #ff9800;'>$unreadNotifications</h3>";
echo "<p style='margin: 5px 0 0 0;'>Unread</p>";
echo "</div>";

echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 8px; border-left: 4px solid #4caf50; flex: 1;'>";
echo "<h3 style='margin: 0; color: #4caf50;'>$readNotifications</h3>";
echo "<p style='margin: 5px 0 0 0;'>Read</p>";
echo "</div>";
echo "</div>";

// Notifications list
if (!empty($notifications)) {
    echo "<h3>📋 All Notifications</h3>";
    
    foreach ($notifications as $notification) {
        $statusColor = $notification['status'] === 'read' ? '#4caf50' : '#ff9800';
        $statusText = $notification['status'] === 'read' ? 'Read' : 'Unread';
        
        echo "<div style='background: #fff; padding: 20px; margin: 10px 0; border-radius: 8px; border-left: 4px solid $statusColor; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>";
        
        echo "<div style='display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;'>";
        echo "<div>";
        echo "<h4 style='margin: 0 0 5px 0; color: #333;'>" . htmlspecialchars($notification['subject']) . "</h4>";
        echo "<p style='margin: 0; color: #666; font-size: 14px;'>To: " . htmlspecialchars($notification['to_email']) . "</p>";
        echo "</div>";
        echo "<div style='text-align: right;'>";
        echo "<span style='background: $statusColor; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;'>$statusText</span>";
        echo "<p style='margin: 5px 0 0 0; color: #666; font-size: 12px;'>" . htmlspecialchars($notification['created_at']) . "</p>";
        echo "</div>";
        echo "</div>";
        
        echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<p style='margin: 0; color: #666; font-size: 14px;'>" . htmlspecialchars($notification['message']) . "</p>";
        echo "</div>";
        
        echo "<div style='display: flex; gap: 10px; margin-top: 15px;'>";
        if ($notification['status'] === 'pending') {
            echo "<a href='?action=mark_read&id=" . $notification['id'] . "' style='background: #2196f3; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-size: 14px;'>Mark as Read</a>";
        }
        echo "<a href='?action=delete&id=" . $notification['id'] . "' style='background: #f44336; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-size: 14px;' onclick='return confirm(\"Are you sure you want to delete this notification?\")'>Delete</a>";
        echo "<span style='color: #666; font-size: 12px; padding: 8px 0;'>ID: " . htmlspecialchars($notification['id']) . "</span>";
        echo "</div>";
        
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
echo "<li><a href='test_file_notifications.php' target='_blank'>Run Notification Test</a> - Test all notification types</li>";
echo "<li><a href='studentregistration.php' target='_blank'>Register Student</a> - Create a new student with notifications</li>";
echo "<li><a href='attendancereport.php' target='_blank'>View Attendance</a> - Check attendance records</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<p><em>Dashboard updated at: " . date('Y-m-d H:i:s') . "</em></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1200px;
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
