<?php
/**
 * Working SMS Final Service
 * 
 * This is a wrapper that uses the Semaphore SMS service
 * but falls back to the improved SMS service if needed
 */

require_once 'semaphore_sms_service.php';
require_once 'improved_sms_service.php';

class WorkingSMSFinal {
    
    private $semaphoreService;
    private $improvedService;
    
    public function __construct() {
        $this->semaphoreService = new SemaphoreSMSService();
        $this->improvedService = new ImprovedSMSService();
    }
    
    /**
     * Send SMS with fallback
     */
    public function sendSMS($phoneNumber, $message) {
        // Try Semaphore first
        $result = $this->semaphoreService->sendSMS($phoneNumber, $message);
        
        if ($result['success']) {
            return $result;
        }
        
        // Fallback to improved service
        return $this->improvedService->sendSMS($phoneNumber, $message);
    }
    
    /**
     * Send registration SMS
     */
    public function sendRegistrationSMS($studentName, $studentId, $phoneNumber) {
        return $this->sendSMS($phoneNumber, "Welcome $studentName! You have been successfully registered in our attendance system. Student ID: $studentId. For any queries, contact the school office.");
    }
    
    /**
     * Send attendance SMS
     */
    public function sendAttendanceSMS($studentName, $mode, $time, $date, $phoneNumber) {
        $action = ($mode === 'in') ? 'checked IN' : 'checked OUT';
        $greeting = ($mode === 'in') ? 'Good morning' : 'Good afternoon';
        $message = "$greeting $studentName! You have successfully $action at $time on $date. Have a great day!";
        if ($mode === 'out') {
            $message = "$greeting $studentName! You have successfully $action at $time on $date. Stay safe!";
        }
        return $this->sendSMS($phoneNumber, $message);
    }
    
    /**
     * Send birthday SMS
     */
    public function sendBirthdaySMS($studentName, $phoneNumber) {
        return $this->sendSMS($phoneNumber, "Happy Birthday $studentName! 🎉 Wishing you a wonderful day filled with joy and happiness!");
    }
    
    /**
     * Send custom SMS
     */
    public function sendCustomSMS($phoneNumber, $message) {
        return $this->sendSMS($phoneNumber, $message);
    }
    
    /**
     * Test SMS functionality
     */
    public function testSMS($phoneNumber) {
        return $this->sendSMS($phoneNumber, "Test SMS from RFID Attendance System. If you receive this, SMS notifications are working correctly!");
    }
}
?>
