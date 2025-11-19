<?php
/**
 * Command-line script to update database with email fields
 */

require_once 'config.php';

echo "=== Updating Students Table with Email Fields ===\n\n";

try {
    // Check if email fields already exist
    $result = $mysqli->query("SHOW COLUMNS FROM students LIKE 'email_notifications_enabled'");
    if ($result && $result->num_rows > 0) {
        echo "✅ Email notification fields already exist in the database.\n";
        exit(0);
    }
    
    echo "📝 Adding email notification fields to students table...\n";
    
    // Add email notification fields
    $sql = "ALTER TABLE students 
            ADD COLUMN email_notifications_enabled BOOLEAN DEFAULT FALSE AFTER sms_birthday_enabled,
            ADD COLUMN email_birthday_enabled BOOLEAN DEFAULT FALSE AFTER email_notifications_enabled";
    
    if ($mysqli->query($sql)) {
        echo "✅ Successfully added email notification fields.\n";
    } else {
        throw new Exception("Failed to add email fields: " . $mysqli->error);
    }
    
    // Add indexes for better performance
    echo "📊 Adding indexes for better performance...\n";
    
    $indexes = [
        "CREATE INDEX IF NOT EXISTS idx_student_email_notifications ON students(email_notifications_enabled)",
        "CREATE INDEX IF NOT EXISTS idx_student_email_birthday ON students(email_birthday_enabled)"
    ];
    
    foreach ($indexes as $indexSql) {
        if ($mysqli->query($indexSql)) {
            echo "✅ Index created successfully.\n";
        } else {
            echo "⚠️ Index creation failed (may already exist): " . $mysqli->error . "\n";
        }
    }
    
    // Update existing records with default values
    echo "🔄 Setting default values for existing students...\n";
    
    $updateSql = "UPDATE students SET 
                  email_notifications_enabled = FALSE 
                  WHERE email_notifications_enabled IS NULL";
    
    if ($mysqli->query($updateSql)) {
        echo "✅ Updated email_notifications_enabled for existing students.\n";
    }
    
    $updateSql2 = "UPDATE students SET 
                   email_birthday_enabled = FALSE 
                   WHERE email_birthday_enabled IS NULL";
    
    if ($mysqli->query($updateSql2)) {
        echo "✅ Updated email_birthday_enabled for existing students.\n";
    }
    
    // Verify the changes
    echo "\n=== Verification ===\n";
    $result = $mysqli->query("SHOW COLUMNS FROM students");
    if ($result) {
        echo "Current students table structure:\n";
        while ($row = $result->fetch_assoc()) {
            if (in_array($row['Field'], ['email', 'email_notifications_enabled', 'email_birthday_enabled', 'contact_number', 'sms_notifications_enabled', 'sms_birthday_enabled'])) {
                echo "  - {$row['Field']}: {$row['Type']} (Default: {$row['Default']})\n";
            }
        }
    }
    
    // Show statistics
    echo "\n=== Current Statistics ===\n";
    $stats = $mysqli->query("SELECT 
        COUNT(*) as total_students,
        COUNT(email) as students_with_email,
        SUM(CASE WHEN email_notifications_enabled = 1 THEN 1 ELSE 0 END) as email_notifications_enabled,
        SUM(CASE WHEN sms_notifications_enabled = 1 THEN 1 ELSE 0 END) as sms_notifications_enabled
        FROM students");
    
    if ($stats && $row = $stats->fetch_assoc()) {
        echo "Total Students: {$row['total_students']}\n";
        echo "Students with Email: {$row['students_with_email']}\n";
        echo "Email Notifications Enabled: {$row['email_notifications_enabled']}\n";
        echo "SMS Notifications Enabled: {$row['sms_notifications_enabled']}\n";
    }
    
    echo "\n🎉 Database update completed successfully!\n";
    echo "You can now use the web interface at update_student_emails.php to manage student email settings.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
