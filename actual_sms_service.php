<?php
/**
 * Actual SMS Service - Sends Real SMS Messages
 * 
 * Using multiple SMS providers for reliability
 */

// Include configuration file
require_once 'sms_config.php';

// Helper function for logging
function logActualSMSActivity($message, $level = 'INFO') {
    $logFile = 'actual_sms_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] [$level] $message\n", FILE_APPEND);
}

// Helper function to format phone numbers
function formatPhoneForActualSMS($phoneNumber) {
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

class ActualSMSService {
    
    public function sendSMS($phoneNumber, $message) {
        $formattedPhone = formatPhoneForActualSMS($phoneNumber);
        
        logActualSMSActivity("Attempting to send SMS to: $formattedPhone");
        logActualSMSActivity("Message: $message");
        
        // Try multiple SMS providers for better reliability
        // Method 0: Using Semaphore API (Philippines)
        $result0 = $this->sendViaSemaphore($formattedPhone, $message);
        if ($result0['success']) {
            return $result0;
        }
        
        // Method 1: Using SMSGlobal API (Free tier available)
        $result1 = $this->sendViaSMSGlobal($formattedPhone, $message);
        if ($result1['success']) {
            return $result1;
        }
        
        // Method 2: Using Textbelt API
        $result2 = $this->sendViaTextbelt($formattedPhone, $message);
        if ($result2['success']) {
            return $result2;
        }
        
        // Method 3: Using ClickSend API (Free tier available)
        $result3 = $this->sendViaClickSend($formattedPhone, $message);
        if ($result3['success']) {
            return $result3;
        }
        
        // If all methods fail, create a notification file as backup
        $this->createBackupNotification($formattedPhone, $message);
        return ['success' => false, 'message' => 'All SMS providers failed. Notification file created as backup.'];
    }
    
    private function sendViaSemaphore($phoneNumber, $message) {
        if (!defined('SEMAPHORE_ENABLED') || !SEMAPHORE_ENABLED) {
            return ['success' => false, 'message' => 'Semaphore is not enabled'];
        }
        
        $apiKey = defined('SEMAPHORE_API_KEY') ? SEMAPHORE_API_KEY : '';
        if (empty($apiKey)) {
            logActualSMSActivity('Semaphore API key is not configured', 'ERROR');
            return ['success' => false, 'message' => 'Semaphore API key missing'];
        }
        
        $apiUrl = 'https://api.semaphore.co/api/v4/messages';
        
        $postData = [
            'apikey' => $apiKey,
            'number' => $phoneNumber,
            'message' => $message
        ];
        
        if (defined('SEMAPHORE_SENDER_NAME') && !empty(SEMAPHORE_SENDER_NAME)) {
            $postData['sendername'] = SEMAPHORE_SENDER_NAME;
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            logActualSMSActivity("Semaphore cURL Error: $error", 'ERROR');
            return ['success' => false, 'message' => 'Semaphore network error'];
        }
        
        if ($httpCode == 200) {
            logActualSMSActivity("SMS sent successfully via Semaphore to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via Semaphore'];
        }
        
        // Parse possible error body for diagnostics
        logActualSMSActivity("Semaphore failed with HTTP code: $httpCode, Response: " . substr((string)$response, 0, 500), 'ERROR');
        return ['success' => false, 'message' => 'Semaphore API error'];
    }
    
    private function sendViaSMSGlobal($phoneNumber, $message) {
        // Check if SMSGlobal is enabled
        if (!SMS_GLOBAL_ENABLED) {
            return ['success' => false, 'message' => 'SMSGlobal is not enabled'];
        }
        
        // SMSGlobal API (Free tier: 100 SMS per month)
        $apiUrl = 'https://api.smsglobal.com/v2/sms';
        $username = SMS_GLOBAL_USERNAME;
        $password = SMS_GLOBAL_PASSWORD;
        
        $postData = [
            'destination' => $phoneNumber,
            'message' => $message
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($username . ':' . $password)
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            logActualSMSActivity("SMSGlobal cURL Error: $error", 'ERROR');
            return ['success' => false, 'message' => 'SMSGlobal network error'];
        }
        
        if ($httpCode == 200) {
            logActualSMSActivity("SMS sent successfully via SMSGlobal to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via SMSGlobal'];
        } else {
            logActualSMSActivity("SMSGlobal failed with HTTP code: $httpCode", 'ERROR');
            return ['success' => false, 'message' => 'SMSGlobal API error'];
        }
    }
    
    private function sendViaTextbelt($phoneNumber, $message) {
        // Check if Textbelt is enabled
        if (!TEXTBELT_ENABLED) {
            return ['success' => false, 'message' => 'Textbelt is not enabled'];
        }
        
        // Textbelt API (Free tier available)
        $apiUrl = 'https://textbelt.com/text';
        
        $postData = [
            'phone' => $phoneNumber,
            'message' => $message,
            'key' => 'textbelt'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            logActualSMSActivity("Textbelt cURL Error: $error", 'ERROR');
            return ['success' => false, 'message' => 'Textbelt network error'];
        }
        
        $responseData = json_decode($response, true);
        
        if (isset($responseData['success']) && $responseData['success']) {
            logActualSMSActivity("SMS sent successfully via Textbelt to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via Textbelt'];
        } else {
            $errorMessage = $responseData['error'] ?? 'Unknown Textbelt error';
            logActualSMSActivity("Textbelt failed: $errorMessage", 'ERROR');
            return ['success' => false, 'message' => 'Textbelt error: ' . $errorMessage];
        }
    }
    
    private function sendViaClickSend($phoneNumber, $message) {
        // Check if ClickSend is enabled
        if (!CLICKSEND_ENABLED) {
            return ['success' => false, 'message' => 'ClickSend is not enabled'];
        }
        
        // ClickSend API (Free tier: 100 SMS per month)
        $apiUrl = 'https://rest.clicksend.com/v3/sms/send';
        $apiKey = CLICKSEND_API_KEY;
        
        $postData = [
            'messages' => [
                [
                    'source' => 'php',
                    'body' => $message,
                    'to' => $phoneNumber
                ]
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($apiKey . ':')
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            logActualSMSActivity("ClickSend cURL Error: $error", 'ERROR');
            return ['success' => false, 'message' => 'ClickSend network error'];
        }
        
        if ($httpCode == 200) {
            logActualSMSActivity("SMS sent successfully via ClickSend to $phoneNumber");
            return ['success' => true, 'message' => 'SMS sent via ClickSend'];
        } else {
            logActualSMSActivity("ClickSend failed with HTTP code: $httpCode", 'ERROR');
            return ['success' => false, 'message' => 'ClickSend API error'];
        }
    }
    
    private function createBackupNotification($phoneNumber, $message) {
        // Create backup notification file
        $notification = [
            'type' => 'sms_backup',
            'phone_number' => $phoneNumber,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s'),
            'status' => 'backup_created',
            'note' => 'SMS providers failed - backup notification created'
        ];
        
        $filename = 'notifications/sms_backup_' . time() . '_' . uniqid() . '.txt';
        file_put_contents($filename, json_encode($notification, JSON_PRETTY_PRINT));
        
        logActualSMSActivity("Backup notification created for $phoneNumber");
    }
    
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
}
?>
