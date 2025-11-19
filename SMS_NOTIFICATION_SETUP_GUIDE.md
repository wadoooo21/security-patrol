# SMS Notification Setup Guide

## Overview
Your RFID Attendance System now includes SMS notifications that will automatically send messages to parents/guardians when students tap their RFID cards for time in/out. This guide will help you set up and configure the SMS notification system.

## Features
- ✅ **Automatic SMS notifications** when students tap their RFID cards
- ✅ **Registration SMS** sent when new students are registered
- ✅ **Birthday SMS** notifications (optional)
- ✅ **Multiple SMS providers** for reliability
- ✅ **Backup notification system** (file-based) if SMS fails
- ✅ **Contact number validation** (Philippine format)
- ✅ **User preferences** for enabling/disabling notifications

## How It Works

### 1. Student Registration
When registering a new student:
- **Contact Number** is required (Philippine format: 09123456789)
- **SMS Notifications** can be enabled/disabled
- **Birthday SMS** can be enabled/disabled
- Registration SMS is automatically sent if notifications are enabled

### 2. RFID Card Tapping
When a student taps their RFID card:
- System records attendance (time in/out)
- If SMS notifications are enabled, sends SMS to parent's contact number
- SMS includes student name, action (in/out), time, and date

### 3. SMS Message Examples
- **Time In**: "Good morning John Doe! You have successfully checked IN at 07:30:15 on 2025-01-15. Have a great day!"
- **Time Out**: "Good afternoon John Doe! You have successfully checked OUT at 16:45:30 on 2025-01-15. Stay safe!"
- **Registration**: "Welcome John Doe! You have been successfully registered in our attendance system. Student ID: 12345. For any queries, contact the school office."

## Setup Instructions

### Step 1: Configure SMS Providers (Optional)
The system includes multiple SMS providers for reliability. You can configure them in `actual_sms_service.php`:

#### Option A: SMSGlobal (Recommended)
1. Sign up at [smsglobal.com](https://www.smsglobal.com)
2. Get your username and password
3. Update `actual_sms_service.php` lines 68-69:
```php
$username = 'your_smsglobal_username';
$password = 'your_smsglobal_password';
```

#### Option B: ClickSend
1. Sign up at [clicksend.com](https://www.clicksend.com)
2. Get your API key
3. Update `actual_sms_service.php` line 150:
```php
$apiKey = 'your_clicksend_api_key';
```

#### Option C: Textbelt (Free Tier)
- No configuration needed - uses free tier
- Limited to 1 SMS per day per number

### Step 2: Test SMS Functionality
1. Go to your student registration page
2. Register a test student with your phone number
3. Check if you receive the registration SMS
4. Test RFID tapping to verify attendance SMS

### Step 3: Monitor SMS Activity
- Check `actual_sms_debug.log` for SMS activity logs
- Check `notifications/` folder for backup notifications if SMS fails
- Monitor the attendance system for SMS status in responses

## Database Schema
The system automatically adds these columns to your `students` table:
- `contact_number` - Parent's mobile number
- `sms_notifications_enabled` - Enable/disable attendance SMS
- `sms_birthday_enabled` - Enable/disable birthday SMS
- `email` - Parent's email (optional)
- `gender` - Student's gender
- `emergency_contact` - Emergency contact info
- `emergency_relationship` - Relationship to student

## File Structure
```
├── working_sms_final.php          # Main SMS service interface
├── actual_sms_service.php         # SMS provider implementations
├── studentregistration.php        # Registration form with SMS options
├── processrfid.php               # RFID processing with SMS integration
├── notifications/                # Backup notification files
└── actual_sms_debug.log          # SMS activity logs
```

## Troubleshooting

### SMS Not Sending
1. **Check logs**: Look at `actual_sms_debug.log`
2. **Verify contact number**: Must be in Philippine format (09123456789)
3. **Check SMS provider**: Ensure credentials are correct
4. **Backup notifications**: Check `notifications/` folder for backup files

### Contact Number Issues
- Must be exactly 11 digits starting with 09
- Examples: 09123456789, 09987654321
- Invalid formats will be rejected during registration

### Database Issues
- Run the database update scripts if needed:
  - `update_students_table.sql`
  - `update_students_email_fields.sql`

## Cost Considerations
- **SMSGlobal**: Free tier (100 SMS/month), then paid
- **ClickSend**: Free tier (100 SMS/month), then paid
- **Textbelt**: Free tier (1 SMS/day per number)
- **Backup system**: Free (file-based notifications)

## Security Notes
- Contact numbers are validated and formatted securely
- SMS credentials should be kept secure
- Consider using environment variables for production
- Regular backup of notification logs recommended

## Support
If you encounter issues:
1. Check the debug logs first
2. Verify SMS provider credentials
3. Test with a simple registration
4. Check database connectivity
5. Review the notification backup files

## Future Enhancements
- Email notifications (already implemented)
- WhatsApp integration
- Push notifications
- Custom message templates
- Bulk SMS capabilities
- SMS delivery reports

---

**Note**: This system is designed to work with Philippine mobile numbers. For international numbers, you may need to modify the phone number formatting in `actual_sms_service.php`.
