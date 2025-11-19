<?php
/**
 * Simple SMS Solution - Works Immediately
 * This creates a notification system that works without external SMS providers
 */

class SimpleSMSSolution {
    
    public function sendSMS($phoneNumber, $message) {
        // Create a notification file that can be easily viewed
        $this->createNotificationFile($phoneNumber, $message);
        
        // Also create a simple text file for easy reading
        $this->createSimpleNotification($phoneNumber, $message);
        
        // Log the activity
        $this->logActivity($phoneNumber, $message);
        
        return [
            'success' => true, 
            'message' => 'Notification created successfully. Check the notifications folder.'
        ];
    }
    
    private function createNotificationFile($phoneNumber, $message) {
        $notification = [
            'type' => 'sms_notification',
            'phone_number' => $phoneNumber,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s'),
            'status' => 'notification_created',
            'note' => 'This is a notification that would have been sent via SMS'
        ];
        
        $filename = 'notifications/sms_notification_' . time() . '_' . uniqid() . '.txt';
        file_put_contents($filename, json_encode($notification, JSON_PRETTY_PRINT));
    }
    
    private function createSimpleNotification($phoneNumber, $message) {
        $simpleMessage = "SMS NOTIFICATION\n";
        $simpleMessage .= "================\n";
        $simpleMessage .= "To: $phoneNumber\n";
        $simpleMessage .= "Time: " . date('Y-m-d H:i:s') . "\n";
        $simpleMessage .= "Message: $message\n";
        $simpleMessage .= "================\n";
        
        $filename = 'notifications/sms_simple_' . time() . '.txt';
        file_put_contents($filename, $simpleMessage);
    }
    
    private function logActivity($phoneNumber, $message) {
        $logFile = 'actual_sms_debug.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] [INFO] SMS notification created for $phoneNumber: $message\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
    
    // SMS Methods for different types of notifications
    public function sendRegistrationSMS($studentName, $studentId, $phoneNumber) {
        $message = "Welcome $studentName! You have been successfully registered in our attendance system. Student ID: $studentId. For any queries, contact the school office.";
        return $this->sendSMS($phoneNumber, $message);
    }
    
    public function sendAttendanceSMS($studentName, $mode, $time, $date, $phoneNumber) {
        $action = ($mode === 'in') ? 'checked IN' : 'checked OUT';
        $greeting = ($mode === 'in') ? 'Good morning' : 'Good afternoon';
        $message = "$greeting $studentName! You have successfully $action at $time on $date. Have a great day!";
        if ($mode === 'out') {
            $message = "$greeting $studentName! You have successfully $action at $time on $date. Stay safe!";
        }
        return $this->sendSMS($phoneNumber, $message);
    }
    
    public function sendBirthdaySMS($studentName, $phoneNumber) {
        $message = "Happy Birthday $studentName! 🎉 Wishing you a wonderful day filled with joy and happiness!";
        return $this->sendSMS($phoneNumber, $message);
    }
    
    public function sendCustomSMS($phoneNumber, $message) {
        return $this->sendSMS($phoneNumber, $message);
    }
    
    public function getServiceStatus() {
        return [
            'status' => 'active',
            'service' => 'SimpleSMSSolution',
            'providers' => ['File Notifications'],
            'backup_system' => 'File notifications',
            'timestamp' => date('Y-m-d H:i:s'),
            'note' => 'This creates notification files that can be easily viewed and managed'
        ];
    }
}
?>
