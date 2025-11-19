<?php
/**
 * File-Based Notifications Service
 * 
 * Simple file-based notifications that work without email server setup
 * Creates notification files that can be viewed in a web interface
 */

// Helper function for logging
function logFileNotificationActivity($message, $level = 'INFO') {
    $logFile = 'file_notifications_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] [$level] $message\n", FILE_APPEND);
}

class FileNotifications {
    private $notificationsDir = 'notifications';
    private $adminEmail = 'admin@yourschool.com'; // For display purposes

    public function __construct() {
        // Create notifications directory if it doesn't exist
        if (!file_exists($this->notificationsDir)) {
            mkdir($this->notificationsDir, 0755, true);
        }
    }

    public function sendNotification($toEmail, $subject, $message, $studentId = null) {
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            logFileNotificationActivity("Invalid email address: $toEmail", 'ERROR');
            return ['success' => false, 'message' => 'Invalid email address.'];
        }

        // Create notification file
        $notificationId = uniqid('notif_', true);
        $filename = $this->notificationsDir . '/' . $notificationId . '.json';
        
        $notificationData = [
            'id' => $notificationId,
            'to_email' => $toEmail,
            'subject' => $subject,
            'message' => $message,
            'student_id' => $studentId,
            'created_at' => date('Y-m-d H:i:s'),
            'status' => 'pending',
            'type' => 'notification'
        ];

        $success = file_put_contents($filename, json_encode($notificationData, JSON_PRETTY_PRINT));

        if ($success) {
            logFileNotificationActivity("Notification created successfully for $toEmail (ID: $notificationId)", 'INFO');
            return ['success' => true, 'message' => 'Notification created successfully.', 'notification_id' => $notificationId];
        } else {
            logFileNotificationActivity("Failed to create notification for $toEmail", 'ERROR');
            return ['success' => false, 'message' => 'Failed to create notification.'];
        }
    }

    public function sendRegistrationNotification($studentName, $studentId, $parentEmail) {
        $subject = "Student Registration Confirmation - $studentName";
        $message = "
        <h2>Welcome to Our School!</h2>
        <p>Dear Parent/Guardian,</p>
        <p>We are pleased to confirm that <strong>$studentName</strong> has been successfully registered in our attendance system.</p>
        <p><strong>Student Details:</strong></p>
        <ul>
            <li><strong>Name:</strong> $studentName</li>
            <li><strong>Student ID:</strong> $studentId</li>
            <li><strong>Registration Date:</strong> " . date('Y-m-d H:i:s') . "</li>
        </ul>
        <p>You will receive notifications for attendance updates. If you have any questions, please contact the school office.</p>
        <p>Thank you for choosing our school!</p>
        <p><em>School Administration</em></p>
        ";
        return $this->sendNotification($parentEmail, $subject, $message, $studentId);
    }

    public function sendAttendanceNotification($studentName, $mode, $time, $date, $parentEmail) {
        $action = ($mode === 'in') ? 'checked IN' : 'checked OUT';
        $greeting = ($mode === 'in') ? 'Good morning' : 'Good afternoon';
        $subject = "Attendance Update - $studentName $action";
        
        $message = "
        <h2>Attendance Notification</h2>
        <p>Dear Parent/Guardian,</p>
        <p>$greeting! We would like to inform you that <strong>$studentName</strong> has successfully $action.</p>
        <p><strong>Attendance Details:</strong></p>
        <ul>
            <li><strong>Student:</strong> $studentName</li>
            <li><strong>Action:</strong> $action</li>
            <li><strong>Time:</strong> $time</li>
            <li><strong>Date:</strong> $date</li>
        </ul>
        <p>Thank you for your attention.</p>
        <p><em>School Administration</em></p>
        ";
        return $this->sendNotification($parentEmail, $subject, $message);
    }

    public function sendBirthdayNotification($studentName, $parentEmail) {
        $subject = "Happy Birthday - $studentName";
        $message = "
        <h2>🎉 Happy Birthday!</h2>
        <p>Dear Parent/Guardian,</p>
        <p>We would like to wish <strong>$studentName</strong> a very happy birthday! 🎂</p>
        <p>May this special day be filled with joy, laughter, and wonderful memories.</p>
        <p>Happy Birthday, $studentName! 🎉</p>
        <p><em>School Administration</em></p>
        ";
        return $this->sendNotification($parentEmail, $subject, $message);
    }

    public function getAllNotifications($limit = 50) {
        $notifications = [];
        $files = glob($this->notificationsDir . '/*.json');
        
        // Sort by creation time (newest first)
        usort($files, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        
        $count = 0;
        foreach ($files as $file) {
            if ($count >= $limit) break;
            
            $content = file_get_contents($file);
            $notification = json_decode($content, true);
            
            if ($notification) {
                $notifications[] = $notification;
                $count++;
            }
        }
        
        return $notifications;
    }

    public function getNotificationById($notificationId) {
        $filename = $this->notificationsDir . '/' . $notificationId . '.json';
        
        if (file_exists($filename)) {
            $content = file_get_contents($filename);
            return json_decode($content, true);
        }
        
        return null;
    }

    public function markAsRead($notificationId) {
        $filename = $this->notificationsDir . '/' . $notificationId . '.json';
        
        if (file_exists($filename)) {
            $content = file_get_contents($filename);
            $notification = json_decode($content, true);
            
            if ($notification) {
                $notification['status'] = 'read';
                $notification['read_at'] = date('Y-m-d H:i:s');
                
                file_put_contents($filename, json_encode($notification, JSON_PRETTY_PRINT));
                return true;
            }
        }
        
        return false;
    }

    public function deleteNotification($notificationId) {
        $filename = $this->notificationsDir . '/' . $notificationId . '.json';
        
        if (file_exists($filename)) {
            return unlink($filename);
        }
        
        return false;
    }
}
?>
