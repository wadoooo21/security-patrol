# SMS Notification Setup Guide

## Current Issues Identified

Based on the log analysis, your SMS system has the following issues:

1. **Semaphore Account Not Approved**: Your Semaphore account needs approval or top-up
2. **Textbelt Disabled for Philippines**: Free SMS disabled due to abuse
3. **Twilio Configuration Issues**: Authentication problems

## Solutions

### Option 1: Fix Semaphore Account (Recommended)

1. **Check Semaphore Account Status**:
   - Log into your Semaphore account at https://semaphore.co
   - Check if your account is approved
   - If not approved, contact support at rex@semaphore.co
   - Or top-up your account with credits

2. **Verify API Key**:
   - Ensure your API key `621cb78a09adc093a77287904210a371` is correct
   - Generate a new API key if needed

### Option 2: Alternative SMS Providers

#### Globe Labs SMS (Free for Globe Subscribers)
1. Register at https://developer.globelabs.com.ph/
2. Get your access token
3. Update `sms_config.php`:
   ```php
   define('GLOBE_SMS_ENABLED', true);
   define('GLOBE_SMS_ACCESS_TOKEN', 'your_globe_access_token_here');
   ```

#### Smart Communications SMS
1. Register at https://smart.com.ph/business/sms-api
2. Get your access token
3. Update `sms_config.php`:
   ```php
   define('SMART_SMS_ENABLED', true);
   define('SMART_SMS_ACCESS_TOKEN', 'your_smart_access_token_here');
   ```

#### SMSGlobal (Free Tier Available)
1. Register at https://www.smsglobal.com/
2. Get your username and password
3. Update `sms_config.php`:
   ```php
   define('SMS_GLOBAL_ENABLED', true);
   define('SMS_GLOBAL_USERNAME', 'your_username');
   define('SMS_GLOBAL_PASSWORD', 'your_password');
   ```

#### ClickSend (Free Tier Available)
1. Register at https://www.clicksend.com/
2. Get your API key
3. Update `sms_config.php`:
   ```php
   define('CLICKSEND_ENABLED', true);
   define('CLICKSEND_API_KEY', 'your_api_key');
   ```

### Option 3: Use Backup Notifications

The system already creates backup notification files in the `notifications/` directory when SMS fails. You can:

1. Check the `notifications/` directory for backup files
2. Manually send these messages via other means
3. Set up email notifications as backup

## Testing Your Setup

1. **Run the test script**:
   ```
   http://your-domain/test_semaphore_sms.php
   ```

2. **Check the logs**:
   - View `actual_sms_debug.log` for detailed error messages
   - Check `notifications/` directory for backup files

3. **Test with a real phone number**:
   - Update the test script with your actual phone number
   - Run the test to see if SMS is received

## Quick Fix for Immediate Use

If you need SMS working immediately:

1. **Use Globe Labs** (if you have a Globe number):
   - Register at https://developer.globelabs.com.ph/
   - Get free access token
   - Update configuration

2. **Use SMSGlobal**:
   - Register for free account
   - Get 100 free SMS per month
   - Update configuration

3. **Use backup notifications**:
   - The system already creates backup files
   - You can manually send these messages
   - Or set up email notifications

## Configuration Priority

The system tries providers in this order:
1. Semaphore (if approved)
2. Globe Labs (if configured)
3. Smart Communications (if configured)
4. SMSGlobal (if configured)
5. ClickSend (if configured)
6. Textbelt (may not work for Philippines)
7. Backup notification files

## Monitoring

- Check `actual_sms_debug.log` regularly
- Monitor the `notifications/` directory for backup files
- Test SMS functionality periodically

## Support

If you need help:
1. Check the logs for specific error messages
2. Verify your provider account status
3. Test with a simple message first
4. Contact the SMS provider support if needed

## Firebase Realtime Database (Optional Integration)

1. Install dependencies in project root:

```bash
composer install
```

If Composer isn't initialized yet:

```bash
composer require kreait/firebase-php
```

2. Configure credentials:
- Copy `firebase_env.sample.php` to `firebase_env.php` and edit values:
  - `FIREBASE_CREDENTIALS` absolute path to your service account JSON
  - `FIREBASE_DATABASE_URL` your database URL
- Alternatively, set environment variables at the web server level.

3. Test the connection:
- Visit `check_firebase.php` in your browser or run `php check_firebase.php`.
- You should see a successful write/read log.

4. What the app mirrors to Firebase:
- Student registration: writes to `students/{studentID}`
- Attendance events: appends under `attendanceEvents/{studentID}` and updates `attendance/{studentID}/{YYYY-MM-DD}`

> Note: If Firebase isn't configured, the app continues to work with MySQL; Firebase writes are skipped gracefully.