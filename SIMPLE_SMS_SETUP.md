# Simple SMS Setup Guide - Step by Step

## What This Does
When students tap their RFID cards (time in/out), parents will automatically receive SMS messages on their phones.

## Step 1: Test if SMS is Working (Easiest Way)

1. **Open your web browser**
2. **Go to**: `http://localhost/your-project-folder/test_sms_notifications.php`
3. **Change the phone number** in the file:
   - Open `test_sms_notifications.php` in a text editor
   - Find this line: `$testPhoneNumber = '09123456789';`
   - Change it to YOUR phone number: `$testPhoneNumber = '09123456789';` (use your actual number)
4. **Save the file**
5. **Refresh the browser page**
6. **Check your phone** - you should receive test SMS messages

## Step 2: If SMS is NOT Working (Need to Setup Provider)

### Option A: Use Textbelt (FREE - No Setup Needed)
1. **Open** `sms_config.php` in a text editor
2. **Find this line**: `define('TEXTBELT_ENABLED', true);`
3. **Make sure it says**: `define('TEXTBELT_ENABLED', true);`
4. **Save the file**
5. **Test again** using Step 1

### Option B: Use SMSGlobal (FREE - 100 SMS per month)
1. **Go to**: https://www.smsglobal.com
2. **Sign up** for a free account
3. **Get your username and password** from SMSGlobal
4. **Open** `sms_config.php` in a text editor
5. **Find these lines**:
   ```php
   define('SMS_GLOBAL_USERNAME', 'your_username_here');
   define('SMS_GLOBAL_PASSWORD', 'your_password_here');
   define('SMS_GLOBAL_ENABLED', false);
   ```
6. **Change them to**:
   ```php
   define('SMS_GLOBAL_USERNAME', 'your_actual_username');
   define('SMS_GLOBAL_PASSWORD', 'your_actual_password');
   define('SMS_GLOBAL_ENABLED', true);
   ```
7. **Save the file**
8. **Test again** using Step 1

## Step 3: Test with Real Student Registration

1. **Go to your student registration page**
2. **Register a test student** with these details:
   - Student ID: `TEST-001`
   - RFID: `1234567890`
   - Name: `Test Student`
   - Contact Number: **YOUR PHONE NUMBER** (09123456789 format)
   - **Check the box** "Enable SMS notifications for attendance"
3. **Click Register**
4. **Check your phone** - you should receive a registration SMS

## Step 4: Test RFID Card Tapping

1. **Go to your RFID scanner page**
2. **Tap the RFID card** you just registered
3. **Check your phone** - you should receive a time-in SMS
4. **Tap the card again** - you should receive a time-out SMS

## Troubleshooting (If Nothing Works)

### Check These Files:
1. **Open** `actual_sms_debug.log` - look for error messages
2. **Check** `notifications/` folder - if SMS fails, backup files are created here

### Common Problems:
- **Wrong phone number format**: Must be exactly 11 digits starting with 09 (e.g., 09123456789)
- **SMS provider not configured**: Make sure at least one provider is enabled
- **No internet connection**: SMS providers need internet to work

### Quick Fix:
If nothing works, the system will create backup notification files in the `notifications/` folder. You can check these files to see what messages would have been sent.

## What Happens When Students Tap Cards:

### Time In (Morning):
**SMS Message**: "Good morning [Student Name]! You have successfully checked IN at [Time] on [Date]. Have a great day!"

### Time Out (Afternoon):
**SMS Message**: "Good afternoon [Student Name]! You have successfully checked OUT at [Time] on [Date]. Stay safe!"

## Cost Information:
- **Textbelt**: FREE (1 SMS per day per number)
- **SMSGlobal**: FREE (100 SMS per month)
- **ClickSend**: FREE (100 SMS per month)
- **Backup files**: FREE (no cost)

## Need Help?
1. **Check the logs**: Look at `actual_sms_debug.log`
2. **Test with your phone**: Use the test script first
3. **Start simple**: Use Textbelt first (no setup needed)
4. **Check backup files**: Look in `notifications/` folder

## Summary:
1. Test with `test_sms_notifications.php`
2. Configure SMS provider in `sms_config.php` if needed
3. Register a test student with your phone number
4. Test RFID card tapping
5. Check your phone for SMS messages

That's it! The system will now automatically send SMS notifications to parents when students tap their RFID cards.
