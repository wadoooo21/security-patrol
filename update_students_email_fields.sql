-- Update students table to add email notification fields
-- Run this script to add email-related columns for SMTP notifications

USE ams;

-- Add email notification fields to students table
ALTER TABLE students 
ADD COLUMN IF NOT EXISTS email_notifications_enabled BOOLEAN DEFAULT FALSE AFTER sms_birthday_enabled,
ADD COLUMN IF NOT EXISTS email_birthday_enabled BOOLEAN DEFAULT FALSE AFTER email_notifications_enabled;

-- Add indexes for better performance on email fields
CREATE INDEX IF NOT EXISTS idx_student_email_notifications ON students(email_notifications_enabled);
CREATE INDEX IF NOT EXISTS idx_student_email_birthday ON students(email_birthday_enabled);

-- Update existing records to set default values
UPDATE students SET email_notifications_enabled = FALSE WHERE email_notifications_enabled IS NULL;
UPDATE students SET email_birthday_enabled = FALSE WHERE email_birthday_enabled IS NULL;

-- Verify the changes
DESCRIBE students;

-- Show current email-related columns
SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = 'ams' 
AND TABLE_NAME = 'students' 
AND COLUMN_NAME IN ('email', 'email_notifications_enabled', 'email_birthday_enabled', 'contact_number', 'sms_notifications_enabled', 'sms_birthday_enabled')
ORDER BY ORDINAL_POSITION;
