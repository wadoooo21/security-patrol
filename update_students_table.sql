-- Update students table to add new fields for enhanced registration
-- Run this script to add the missing columns

USE ams;

-- Add new columns to students table
ALTER TABLE students 
ADD COLUMN email VARCHAR(100) NULL AFTER parentsname,
ADD COLUMN contact_number VARCHAR(20) NULL AFTER email,
ADD COLUMN gender ENUM('Male', 'Female', 'Other') NULL AFTER contact_number,
ADD COLUMN emergency_contact VARCHAR(100) NULL AFTER gender,
ADD COLUMN emergency_relationship VARCHAR(50) NULL AFTER emergency_contact;

-- Update existing records to set default values if needed
UPDATE students SET gender = 'Other' WHERE gender IS NULL;

-- Add indexes for better performance
CREATE INDEX idx_student_email ON students(email);
CREATE INDEX idx_student_contact ON students(contact_number);
CREATE INDEX idx_student_gender ON students(gender);

-- Verify the changes
DESCRIBE students;
