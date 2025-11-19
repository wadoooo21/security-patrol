<?php
/**
 * SMS Configuration File
 * 
 * Configure your SMS provider credentials here.
 * This file is included by actual_sms_service.php
 */

// SMS Provider Configuration
// Uncomment and configure the providers you want to use

// SMSGlobal Configuration
define('SMS_GLOBAL_USERNAME', 'your_username_here');
define('SMS_GLOBAL_PASSWORD', 'your_password_here');
define('SMS_GLOBAL_ENABLED', false); // Set to true when configured

// ClickSend Configuration  
define('CLICKSEND_API_KEY', '621cb78a09adc093a77287904210a371');
define('CLICKSEND_ENABLED', false); // Set to true when configured

// Textbelt Configuration (Free tier - no setup needed)
define('TEXTBELT_ENABLED', true); // Always enabled for free tier

// SMS Settings
define('SMS_TIMEOUT', 30); // Timeout in seconds
define('SMS_RETRY_ATTEMPTS', 3); // Number of retry attempts
define('SMS_BACKUP_ENABLED', true); // Enable backup file notifications
// Use Firebase queue for SMS (handled by Cloud Functions or external worker)
define('SMS_VIA_FIREBASE', true); // Set to true to enqueue SMS in Firebase

// Semaphore Configuration (Philippines)
define('SEMAPHORE_ENABLED', true); // Set to true to use Semaphore
define('SEMAPHORE_API_KEY', '621cb78a09adc093a77287904210a371'); // Replace with your actual Semaphore API key
define('SEMAPHORE_SENDER_NAME', 'SEMAPHORE'); // Optional sender name registered in Semaphore

// Alternative SMS Providers for Philippines
// Globe Labs SMS API (Free for Globe subscribers)
define('GLOBE_SMS_ENABLED', false); // Set to true if you have Globe Labs account
define('GLOBE_SMS_ACCESS_TOKEN', 'your_globe_access_token_here');

// Smart Communications SMS API
define('SMART_SMS_ENABLED', false); // Set to true if you have Smart account
define('SMART_SMS_ACCESS_TOKEN', 'your_smart_access_token_here');

// Phone Number Settings
define('DEFAULT_COUNTRY_CODE', '+63'); // Philippines
define('PHONE_NUMBER_PATTERN', '/^09[0-9]{9}$/'); // Philippine mobile pattern

// Logging Settings
define('SMS_LOG_ENABLED', true);
define('SMS_LOG_FILE', 'actual_sms_debug.log');

// Notification Settings
define('NOTIFICATION_BACKUP_DIR', 'notifications/');
define('NOTIFICATION_BACKUP_PREFIX', 'sms_backup_');

// Message Templates
define('SMS_REGISTRATION_TEMPLATE', 'Welcome {STUDENT_NAME}! You have been successfully registered in our attendance system. Student ID: {STUDENT_ID}. For any queries, contact the school office.');
define('SMS_ATTENDANCE_IN_TEMPLATE', 'Good morning {STUDENT_NAME}! You have successfully checked IN at {TIME} on {DATE}. Have a great day!');
define('SMS_ATTENDANCE_OUT_TEMPLATE', 'Good afternoon {STUDENT_NAME}! You have successfully checked OUT at {TIME} on {DATE}. Stay safe!');
define('SMS_BIRTHDAY_TEMPLATE', 'Happy Birthday {STUDENT_NAME}! 🎉 Wishing you a wonderful day filled with joy and happiness!');

// Rate Limiting (to prevent spam)
define('SMS_RATE_LIMIT_ENABLED', true);
define('SMS_RATE_LIMIT_PER_HOUR', 10); // Max SMS per phone number per hour
define('SMS_RATE_LIMIT_PER_DAY', 50); // Max SMS per phone number per day

// Development/Testing Settings
define('SMS_TEST_MODE', false); // Set to true to log SMS instead of sending
define('SMS_TEST_PHONE', '09123456789'); // Test phone number for development

// Provider Priority (order of preference)
define('SMS_PROVIDER_PRIORITY', [
    'Semaphore',
    'SMSGlobal',
    'Textbelt', 
    'ClickSend'
]);

// Error Messages
define('SMS_ERROR_NO_PROVIDERS', 'No SMS providers are configured or enabled');
define('SMS_ERROR_INVALID_PHONE', 'Invalid phone number format');
define('SMS_ERROR_RATE_LIMIT', 'Rate limit exceeded for this phone number');
define('SMS_ERROR_PROVIDER_FAILED', 'SMS provider failed to send message');

// Success Messages
define('SMS_SUCCESS_SENT', 'SMS sent successfully');
define('SMS_SUCCESS_BACKUP', 'SMS failed but backup notification created');

// Configuration Validation
function validateSMSConfig() {
    $errors = [];
    
    if (SMS_GLOBAL_ENABLED && (empty(SMS_GLOBAL_USERNAME) || empty(SMS_GLOBAL_PASSWORD))) {
        $errors[] = 'SMSGlobal is enabled but credentials are not configured';
    }
    
    if (CLICKSEND_ENABLED && empty(CLICKSEND_API_KEY)) {
        $errors[] = 'ClickSend is enabled but API key is not configured';
    }
    
    if (!TEXTBELT_ENABLED && !SMS_GLOBAL_ENABLED && !CLICKSEND_ENABLED) {
        // If none of the legacy flags are enabled, ensure Semaphore is available
        if (!SEMAPHORE_ENABLED) {
            $errors[] = 'No SMS providers are enabled';
        }
    }
    
    return $errors;
}

// Get enabled providers
function getEnabledSMSProviders() {
    $providers = [];
    
    if (SMS_GLOBAL_ENABLED) {
        $providers[] = 'SMSGlobal';
    }
    
    if (TEXTBELT_ENABLED) {
        $providers[] = 'Textbelt';
    }
    
    if (CLICKSEND_ENABLED) {
        $providers[] = 'ClickSend';
    }
    
    return $providers;
}

// Configuration status
function getSMSConfigStatus() {
    return [
        'sms_global' => SMS_GLOBAL_ENABLED,
        'textbelt' => TEXTBELT_ENABLED,
        'clicksend' => CLICKSEND_ENABLED,
        'backup_enabled' => SMS_BACKUP_ENABLED,
        'test_mode' => SMS_TEST_MODE,
        'enabled_providers' => getEnabledSMSProviders(),
        'config_errors' => validateSMSConfig()
    ];
}
?>
