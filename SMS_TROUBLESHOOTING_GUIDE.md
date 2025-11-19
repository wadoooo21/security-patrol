# SMS Troubleshooting Guide

## 🚨 Common Issues and Solutions

### 1. **No SMS Received After Student Registration**

**Possible Causes:**
- SMS notifications not enabled for student
- Invalid phone number format
- Semaphore API key not working
- Account not approved or insufficient credits

**Solutions:**
1. **Check Student Registration:**
   - Go to student registration
   - Make sure "Enable SMS notifications for attendance" is checked
   - Verify contact number is in format: 09123456789

2. **Test SMS Manually:**
   - Open `simple_sms_test.php` in browser
   - Change test phone number to your actual number
   - Run the test

3. **Check Semaphore Account:**
   - Go to [semaphore.co](https://semaphore.co)
   - Log in and check your account status
   - Verify you have sufficient credits
   - Check if account is approved

### 2. **No SMS Received After RFID Card Tap**

**Possible Causes:**
- Student doesn't have SMS enabled
- Contact number is invalid
- API key issues
- Network connectivity problems

**Solutions:**
1. **Verify Student Settings:**
   ```sql
   SELECT studentID, firstname, lastname, contact_number, sms_notifications_enabled 
   FROM students 
   WHERE sms_notifications_enabled = 1;
   ```

2. **Check Debug Log:**
   - Open `actual_sms_debug.log`
   - Look for error messages
   - Check if SMS attempts are being made

3. **Test API Key:**
   - Use `quick_sms_test.php` to test
   - Check Semaphore dashboard for usage

### 3. **"API key missing" Error**

**Solution:**
1. Open `sms_config.php`
2. Set your API key:
   ```php
   define('SEMAPHORE_API_KEY', 'your_actual_api_key_here');
   ```

### 4. **"Account not approved" Error**

**Solution:**
1. Go to [semaphore.co](https://semaphore.co)
2. Log in to your account
3. Check account status
4. Add credits if needed
5. Contact Semaphore support if account is not approved

### 5. **SMS Sent but Not Received**

**Possible Causes:**
- Phone number format incorrect
- Network issues
- Phone blocking SMS
- Delayed delivery

**Solutions:**
1. **Check Phone Number Format:**
   - Must be: 09123456789 (11 digits starting with 09)
   - No spaces, dashes, or other characters

2. **Test with Different Numbers:**
   - Try with different phone numbers
   - Test with different networks (Globe, Smart, etc.)

3. **Check Phone Settings:**
   - Ensure SMS is not blocked
   - Check spam/junk folder
   - Verify phone has signal

### 6. **Debug Steps**

1. **Check Configuration:**
   ```php
   // In sms_config.php
   define('SEMAPHORE_ENABLED', true);
   define('SEMAPHORE_API_KEY', 'your_api_key_here');
   ```

2. **Test SMS Service:**
   - Open `simple_sms_test.php`
   - Change phone number to your actual number
   - Run test

3. **Check Debug Log:**
   - Open `actual_sms_debug.log`
   - Look for error messages
   - Check timestamps

4. **Verify Student Data:**
   - Check if students have SMS enabled
   - Verify contact numbers are correct
   - Check if attendance is being recorded

### 7. **Manual Testing**

**Step 1: Test SMS Service**
```php
// Create test_sms.php
<?php
require_once 'semaphore_sms_service.php';
$sms = new SemaphoreSMSService();
$result = $sms->testSMS('09123456789'); // Your actual number
echo $result['success'] ? 'SUCCESS' : 'FAILED: ' . $result['message'];
?>
```

**Step 2: Test Student Registration**
1. Register a new student
2. Enable SMS notifications
3. Use a valid phone number
4. Check if SMS is sent

**Step 3: Test RFID Attendance**
1. Tap RFID card
2. Check debug log
3. Verify SMS is sent

### 8. **Common Error Messages**

| Error | Cause | Solution |
|-------|-------|----------|
| "API key missing" | API key not configured | Set SEMAPHORE_API_KEY in sms_config.php |
| "Account not approved" | Semaphore account not approved | Contact Semaphore support |
| "Invalid phone number" | Wrong phone format | Use format: 09123456789 |
| "Rate limit exceeded" | Too many SMS sent | Wait or increase rate limits |
| "Network error" | Connection issues | Check internet connection |

### 9. **Verification Checklist**

- [ ] API key is configured correctly
- [ ] Semaphore account is approved
- [ ] Account has sufficient credits
- [ ] Phone number format is correct (09123456789)
- [ ] Student has SMS notifications enabled
- [ ] Contact number is provided
- [ ] Debug log shows SMS attempts
- [ ] Test SMS is received

### 10. **Getting Help**

1. **Check Debug Log:**
   - Open `actual_sms_debug.log`
   - Look for error messages
   - Check timestamps

2. **Test Files:**
   - `simple_sms_test.php` - Basic test
   - `quick_sms_test.php` - Quick test
   - `debug_sms_issue.php` - Comprehensive debug

3. **Semaphore Support:**
   - Email: support@semaphore.co
   - Check account status on semaphore.co
   - Verify API key is correct

4. **System Logs:**
   - Check `actual_sms_debug.log`
   - Check backup notification files in `notifications/`
   - Check PHP error logs

---

**Remember:** Always test with your own phone number first before testing with student numbers!
