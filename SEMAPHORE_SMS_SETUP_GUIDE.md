# Semaphore SMS Integration Setup Guide

This guide will help you set up Semaphore SMS notifications for your RFID Attendance System.

## 🚀 Quick Setup

### 1. Get Your Semaphore API Key

1. Go to [semaphore.co](https://semaphore.co)
2. Create an account or log in
3. Navigate to your dashboard
4. Find your API key in the API section
5. Copy the API key

### 2. Configure Your System

1. Open `sms_config.php`
2. Replace `YOUR_SEMAPHORE_API_KEY_HERE` with your actual API key:
   ```php
   define('SEMAPHORE_API_KEY', '621cb78a09adc093a77287904210a371');
   ```

3. Optionally set a custom sender name:
   ```php
   define('SEMAPHORE_SENDER_NAME', 'YOUR_SCHOOL_NAME');
   ```

### 3. Test the Integration

1. Open `test_semaphore_sms.php` in your browser
2. Replace the test phone number with your own
3. Run the test to verify everything works

## 📱 How It Works

### Student Registration
- When a student is registered with SMS notifications enabled
- A welcome SMS is sent to the parent's contact number
- Message: "Welcome [Student Name]! You have been successfully registered..."

### RFID Card Tapping
- When a student taps their RFID card for attendance
- An SMS is sent to the parent's contact number
- Messages vary based on time in/out:
  - **Time In**: "Good morning [Student Name]! You have successfully checked IN..."
  - **Time Out**: "Good afternoon [Student Name]! You have successfully checked OUT..."

### Birthday Notifications
- If birthday SMS is enabled for a student
- A birthday message is sent on their birthday
- Message: "Happy Birthday [Student Name]! 🎉 Wishing you a wonderful day..."

## 🔧 Configuration Options

### SMS Configuration (`sms_config.php`)

```php
// Semaphore Configuration
define('SEMAPHORE_ENABLED', true);
define('SEMAPHORE_API_KEY', 'your_api_key_here');
define('SEMAPHORE_SENDER_NAME', 'SEMAPHORE'); // Optional

// Rate Limiting
define('SMS_RATE_LIMIT_ENABLED', true);
define('SMS_RATE_LIMIT_PER_HOUR', 10);
define('SMS_RATE_LIMIT_PER_DAY', 50);
```

### Student Registration Settings

In the student registration form, parents can choose:
- ✅ Enable SMS notifications for attendance
- ✅ Enable birthday SMS notifications
- 📱 Contact number (required for SMS)

## 📊 Monitoring and Logs

### Debug Logs
- All SMS attempts are logged in `actual_sms_debug.log`
- Check this file if SMS is not working

### Backup Notifications
- If SMS fails, backup notification files are created in `notifications/` folder
- These can be used to manually send messages later

## 🛠️ Troubleshooting

### Common Issues

1. **"API key missing" error**
   - Check that `SEMAPHORE_API_KEY` is set in `sms_config.php`
   - Make sure the API key is correct

2. **"Account not approved" error**
   - Your Semaphore account needs to be approved
   - Add credits to your account
   - Contact Semaphore support if needed

3. **SMS not received**
   - Check the phone number format (should be 09123456789)
   - Verify the number is active
   - Check `actual_sms_debug.log` for errors

4. **Rate limit exceeded**
   - Too many SMS sent to the same number
   - Wait for the rate limit to reset
   - Adjust rate limits in configuration

### Testing Steps

1. **Test API Key**: Run `test_semaphore_sms.php`
2. **Test Registration**: Register a test student with SMS enabled
3. **Test Attendance**: Tap RFID card and check for SMS
4. **Check Logs**: Monitor `actual_sms_debug.log` for issues

## 💰 Semaphore Pricing

- **Free Tier**: Limited messages per month
- **Paid Plans**: Start from $0.50 per message
- **Bulk Discounts**: Available for high volume

## 🔒 Security Notes

- Keep your API key secure
- Don't commit API keys to version control
- Use environment variables for production
- Monitor usage to avoid unexpected charges

## 📞 Support

- **Semaphore Support**: [support@semaphore.co](mailto:support@semaphore.co)
- **Documentation**: [semaphore.co/docs](https://semaphore.co/docs)
- **API Reference**: [semaphore.co/api](https://semaphore.co/api)

## 🎯 Best Practices

1. **Test First**: Always test with your own phone number
2. **Monitor Usage**: Keep track of SMS usage and costs
3. **Backup Plan**: Keep backup notification files for failed SMS
4. **Rate Limiting**: Implement rate limits to prevent spam
5. **Error Handling**: Always handle SMS failures gracefully

## 📋 Checklist

- [ ] Semaphore account created
- [ ] API key obtained and configured
- [ ] Test SMS sent successfully
- [ ] Student registration SMS working
- [ ] RFID attendance SMS working
- [ ] Birthday SMS working (if enabled)
- [ ] Rate limits configured
- [ ] Error handling tested
- [ ] Logs being generated
- [ ] Backup notifications working

---

**Need Help?** Check the logs first, then contact support with specific error messages.
