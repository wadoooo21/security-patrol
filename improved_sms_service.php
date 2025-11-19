<?php
/**
 * Improved SMS Service with Better Error Handling
 * Handles Semaphore approval issues and provides better fallbacks
 */

require_once 'sms_config.php';

class ImprovedSMSService {
    
    private $logFile = 'actual_sms_debug.log';
    
    public function __construct() {
        // Ensure notifications directory exists
        if (!is_dir('notifications')) {
            mkdir('notifications', 0777, true);
        }
    }
    
    /**
     * Send SMS with improved error handling and fallbacks
     */
    public function sendSMS($phoneNumber, $message) {
        $formattedPhone = $this->formatPhoneNumber($phoneNumber);
        
        $this->log("Attempting to send SMS to: $formattedPhone");
        $this->log("Message: $message");
        
        // Try multiple providers in order of preference
        $providers = $this->getAvailableProviders();
        
        foreach ($providers as $provider) {
            $result = $this->tryProvider($provider, $formattedPhone, $message);
            if ($result['success']) {
                return $result;
            }
        }
        
        // If all providers fail, create backup notification
        $this->createBackupNotification($formattedPhone, $message);
        return [
            'success' => false, 
            'message' => 'All SMS providers failed. Backup notification created.'
        ];
    }
    
    /**
     * Get available SMS providers in order of preference
     */
    private function getAvailableProviders() {
        $providers = [];
        
        // Check Semaphore first (if account is approved)
        if (SEMAPHORE_ENABLED && !empty(SEMAPHORE_API_KEY)) {
            $providers[] = 'semaphore';
        }
        
        // Check Globe Labs (free for Globe subscribers)
        if (defined('GLOBE_SMS_ENABLED') && GLOBE_SMS_ENABLED && !empty(GLOBE_SMS_ACCESS_TOKEN)) {
            $providers[] = 'globe';
        }
        
        // Check Smart Communications
        if (defined('SMART_SMS_ENABLED') && SMART_SMS_ENABLED && !empty(SMART_SMS_ACCESS_TOKEN)) {
            $providers[] = 'smart';
        }
        
        // Check SMSGlobal
        if (SMS_GLOBAL_ENABLED && !empty(SMS_GLOBAL_USERNAME) && !empty(SMS_GLOBAL_PASSWORD)) {
            $providers[] = 'smsglobal';
        }
        
        // Check ClickSend
        if (CLICKSEND_ENABLED && !empty(CLICKSEND_API_KEY)) {
            $providers[] = 'clicksend';
        }
        
        // Textbelt as last resort (may not work for Philippines)
        if (TEXTBELT_ENABLED) {
            $providers[] = 'textbelt';
        }
        
        return $providers;
    }
    
    /**
     * Try sending via specific provider
     */
    private function tryProvider($provider, $phoneNumber, $message) {
        switch ($provider) {
            case 'semaphore':
                return $this->sendViaSemaphore($phoneNumber, $message);
            case 'globe':
                return $this->sendViaGlobe($phoneNumber, $message);
            case 'smart':
                return $this->sendViaSmart($phoneNumber, $message);
            case 'smsglobal':
                return $this->sendViaSMSGlobal($phoneNumber, $message);
            case 'clicksend':
                return $this->sendViaClickSend($phoneNumber, $message);
            case 'textbelt':
                return $this->sendViaTextbelt($phoneNumber, $message);
            default:
                return ['success' => false, 'message' => 'Unknown provider'];
        }
    }
    
    /**
     * Send via Semaphore with better error handling
     */
    private function sendViaSemaphore($phoneNumber, $message) {
        $apiUrl = 'https://api.semaphore.co/api/v4/messages';
        
        $postData = [
            'apikey' => SEMAPHORE_API_KEY,
            'number' => $phoneNumber,
            'message' => $message
        ];
        
        if (defined('SEMAPHORE_SENDER_NAME') && !empty(SEMAPHORE_SENDER_NAME)) {
            $postData['sendername'] = SEMAPHORE_SENDER_NAME;
        }
        
        $response = $this->makeCurlRequest($apiUrl, $postData);
        
        if ($response['http_code'] == 200) {
            $this->log("SMS sent successfully via Semaphore to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via Semaphore'];
        } elseif ($response['http_code'] == 403) {
            $this->log("Semaphore account not approved. Please top-up or wait for approval.", 'WARNING');
            return ['success' => false, 'message' => 'Semaphore account not approved. Please contact support or use alternative provider.'];
        } else {
            $this->log("Semaphore failed with HTTP code: {$response['http_code']}, Response: " . substr($response['body'], 0, 200), 'ERROR');
            return ['success' => false, 'message' => 'Semaphore API error'];
        }
    }
    
    /**
     * Send via Globe Labs SMS API
     */
    private function sendViaGlobe($phoneNumber, $message) {
        // Globe Labs SMS API implementation
        $apiUrl = 'https://devapi.globelabs.com.ph/smsmessaging/v1/outbound/requests';
        
        $postData = [
            'outboundSMSMessageRequest' => [
                'address' => [$phoneNumber],
                'senderAddress' => '2158', // Globe Labs sender ID
                'outboundSMSTextMessage' => [
                    'message' => $message
                ]
            ]
        ];
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . GLOBE_SMS_ACCESS_TOKEN
        ];
        
        $response = $this->makeCurlRequest($apiUrl, $postData, $headers);
        
        if ($response['http_code'] == 200) {
            $this->log("SMS sent successfully via Globe Labs to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via Globe Labs'];
        } else {
            $this->log("Globe Labs failed with HTTP code: {$response['http_code']}", 'ERROR');
            return ['success' => false, 'message' => 'Globe Labs API error'];
        }
    }
    
    /**
     * Send via Smart Communications SMS API
     */
    private function sendViaSmart($phoneNumber, $message) {
        // Smart Communications SMS API implementation
        $apiUrl = 'https://api.smart.com.ph/sms/messages';
        
        $postData = [
            'to' => $phoneNumber,
            'message' => $message,
            'from' => 'SmartSMS'
        ];
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . SMART_SMS_ACCESS_TOKEN
        ];
        
        $response = $this->makeCurlRequest($apiUrl, $postData, $headers);
        
        if ($response['http_code'] == 200) {
            $this->log("SMS sent successfully via Smart Communications to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via Smart Communications'];
        } else {
            $this->log("Smart Communications failed with HTTP code: {$response['http_code']}", 'ERROR');
            return ['success' => false, 'message' => 'Smart Communications API error'];
        }
    }
    
    /**
     * Send via SMSGlobal
     */
    private function sendViaSMSGlobal($phoneNumber, $message) {
        $apiUrl = 'https://api.smsglobal.com/v2/sms';
        
        $postData = [
            'destination' => $phoneNumber,
            'message' => $message
        ];
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(SMS_GLOBAL_USERNAME . ':' . SMS_GLOBAL_PASSWORD)
        ];
        
        $response = $this->makeCurlRequest($apiUrl, $postData, $headers);
        
        if ($response['http_code'] == 200) {
            $this->log("SMS sent successfully via SMSGlobal to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via SMSGlobal'];
        } else {
            $this->log("SMSGlobal failed with HTTP code: {$response['http_code']}", 'ERROR');
            return ['success' => false, 'message' => 'SMSGlobal API error'];
        }
    }
    
    /**
     * Send via ClickSend
     */
    private function sendViaClickSend($phoneNumber, $message) {
        $apiUrl = 'https://rest.clicksend.com/v3/sms/send';
        
        $postData = [
            'messages' => [
                [
                    'source' => 'php',
                    'body' => $message,
                    'to' => $phoneNumber
                ]
            ]
        ];
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(CLICKSEND_API_KEY . ':')
        ];
        
        $response = $this->makeCurlRequest($apiUrl, $postData, $headers);
        
        if ($response['http_code'] == 200) {
            $this->log("SMS sent successfully via ClickSend to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via ClickSend'];
        } else {
            $this->log("ClickSend failed with HTTP code: {$response['http_code']}", 'ERROR');
            return ['success' => false, 'message' => 'ClickSend API error'];
        }
    }
    
    /**
     * Send via Textbelt
     */
    private function sendViaTextbelt($phoneNumber, $message) {
        $apiUrl = 'https://textbelt.com/text';
        
        $postData = [
            'phone' => $phoneNumber,
            'message' => $message,
            'key' => 'textbelt'
        ];
        
        $response = $this->makeCurlRequest($apiUrl, $postData);
        
        if ($response['http_code'] == 200) {
            $responseData = json_decode($response['body'], true);
            if (isset($responseData['success']) && $responseData['success']) {
                $this->log("SMS sent successfully via Textbelt to $phoneNumber");
                return ['success' => true, 'message' => 'SMS sent via Textbelt'];
            } else {
                $errorMessage = $responseData['error'] ?? 'Unknown Textbelt error';
                $this->log("Textbelt failed: $errorMessage", 'ERROR');
                return ['success' => false, 'message' => 'Textbelt error: ' . $errorMessage];
            }
        } else {
            $this->log("Textbelt failed with HTTP code: {$response['http_code']}", 'ERROR');
            return ['success' => false, 'message' => 'Textbelt API error'];
        }
    }
    
    /**
     * Make cURL request with proper error handling
     */
    private function makeCurlRequest($url, $postData, $headers = []) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        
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
     * Format phone number for international format
     */
    private function formatPhoneNumber($phoneNumber) {
        $digitsOnly = preg_replace('/\D/', '', $phoneNumber);
        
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
     * Create backup notification file
     */
    private function createBackupNotification($phoneNumber, $message) {
        $notification = [
            'type' => 'sms_backup',
            'phone_number' => $phoneNumber,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s'),
            'status' => 'backup_created',
            'note' => 'All SMS providers failed - backup notification created'
        ];
        
        $filename = 'notifications/sms_backup_' . time() . '_' . uniqid() . '.txt';
        file_put_contents($filename, json_encode($notification, JSON_PRETTY_PRINT));
        
        $this->log("Backup notification created for $phoneNumber");
    }
    
    /**
     * Log activity
     */
    private function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] [$level] $message\n";
        file_put_contents($this->logFile, $logMessage, FILE_APPEND);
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
    
    /**
     * Test SMS functionality
     */
    public function testSMS($phoneNumber) {
        $testMessage = "Test SMS from RFID Attendance System. If you receive this, SMS notifications are working correctly!";
        return $this->sendSMS($phoneNumber, $testMessage);
    }
    
    /**
     * Get service status
     */
    public function getServiceStatus() {
        $providers = $this->getAvailableProviders();
        return [
            'available_providers' => $providers,
            'total_providers' => count($providers),
            'backup_enabled' => SMS_BACKUP_ENABLED
        ];
    }
}
?>
