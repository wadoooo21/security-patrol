<?php
/**
 * Semaphore SMS Service
 * 
 * A dedicated SMS service using Semaphore API for Philippine mobile numbers
 * Handles registration, attendance, and birthday SMS notifications
 */

require_once 'sms_config.php';

class SemaphoreSMSService {
    
    private $apiKey;
    private $senderName;
    private $apiUrl = 'https://api.semaphore.co/api/v4/messages';
    private $logFile = 'actual_sms_debug.log';
    
    public function __construct() {
        $this->apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
        $this->senderName = defined('SEMAPHORE_SENDER_NAME') ? SEMAPHORE_SENDER_NAME : 'SEMAPHORE';
        
        // Ensure notifications directory exists
        if (!is_dir('notifications')) {
            mkdir('notifications', 0777, true);
        }
    }
    
    /**
     * Send SMS via Semaphore API
     */
    public function sendSMS($phoneNumber, $message) {
        $formattedPhone = $this->formatPhoneNumber($phoneNumber);
        
        $this->log("Attempting to send SMS to: $formattedPhone");
        $this->log("Message: $message");
        
        if (empty($this->apiKey)) {
            $this->log("Semaphore API key is not configured", 'ERROR');
            return ['success' => false, 'message' => 'Semaphore API key missing'];
        }
        
        $postData = [
            'apikey' => $this->apiKey,
            'number' => $formattedPhone,
            'message' => $message,
            'sendername' => $this->senderName
        ];
        
        $response = $this->makeCurlRequest($this->apiUrl, $postData);
        
        if ($response['http_code'] == 200) {
            $this->log("SMS sent successfully via Semaphore to $formattedPhone");
            return ['success' => true, 'message' => 'SMS sent via Semaphore'];
        } elseif ($response['http_code'] == 403) {
            $this->log("Semaphore account not approved or insufficient credits", 'WARNING');
            return ['success' => false, 'message' => 'Semaphore account not approved or insufficient credits'];
        } else {
            $this->log("Semaphore failed with HTTP code: {$response['http_code']}, Response: " . substr($response['body'], 0, 200), 'ERROR');
            return ['success' => false, 'message' => 'Semaphore API error: ' . $response['body']];
        }
    }
    
    /**
     * Send registration SMS
     */
    public function sendRegistrationSMS($studentName, $studentId, $phoneNumber) {
        $message = "Welcome $studentName! You have been successfully registered in our attendance system. Student ID: $studentId. For any queries, contact the school office.";
        return $this->sendSMS($phoneNumber, $message);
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
        $message = "Happy Birthday $studentName! 🎉 Wishing you a wonderful day filled with joy and happiness!";
        return $this->sendSMS($phoneNumber, $message);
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
        $testMessage = "Test SMS from RFID Attendance System. If you receive this, SMS notifications are working correctly!";
        return $this->sendSMS($phoneNumber, $testMessage);
    }
    
    /**
     * Format phone number for international format
     */
    private function formatPhoneNumber($phoneNumber) {
        $digitsOnly = preg_replace('/\D/', '', $phoneNumber);
        
        // Handle Philippine mobile numbers
        if (preg_match('/^09(\d{9})$/', $digitsOnly, $matches)) {
            return '+63' . $matches[1];
        }
        if (preg_match('/^639(\d{9})$/', $digitsOnly, $matches)) {
            return '+' . $digitsOnly;
        }
        if (preg_match('/^\+639(\d{9})$/', $digitsOnly)) {
            return $digitsOnly;
        }
        
        return $phoneNumber;
    }
    
    /**
     * Make cURL request to Semaphore API
     */
    private function makeCurlRequest($url, $postData) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        
        $body = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            $this->log("cURL Error: $error", 'ERROR');
            return ['http_code' => 0, 'body' => '', 'error' => $error];
        }
        
        return ['http_code' => $httpCode, 'body' => $body, 'error' => null];
    }
    
    /**
     * Log activity
     */
    private function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] [$level] $message\n";
        file_put_contents($this->logFile, $logMessage, FILE_APPEND);
    }
    
    /**
     * Get service status
     */
    public function getServiceStatus() {
        return [
            'api_key_configured' => !empty($this->apiKey),
            'sender_name' => $this->senderName,
            'api_url' => $this->apiUrl,
            'log_file' => $this->logFile
        ];
    }
}
?>
