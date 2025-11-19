<?php
/**
 * Register Test Student with SMS Enabled
 */

require_once 'config.php';
require_once __DIR__ . '/firebase_helpers.php';

echo "<h2>Register Test Student</h2>\n";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $studentID = $_POST['studentID'];
    $rfid = $_POST['rfid'];
    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $contact_number = $_POST['contact_number'];
    $sms_enabled = isset($_POST['sms_enabled']) ? 1 : 0;
    
    // Validate phone number format
    if (!preg_match("/^09[0-9]{9}$/", $contact_number)) {
        echo "<div style='color: red; font-weight: bold;'>Invalid phone number format. Use 09XXXXXXXXX format.</div>\n";
    } else {
        if (FIREBASE_ONLY) {
            firebase_sync_student([
                'studentID' => $studentID,
                'RFID' => $rfid,
                'firstname' => $firstname,
                'lastname' => $lastname,
                'contact_number' => $contact_number,
                'sms_notifications_enabled' => (bool)$sms_enabled,
                'sms_birthday_enabled' => (bool)$sms_enabled,
            ]);
            firebase_index_rfid($rfid, $studentID);
            echo "<div style='color: green; font-weight: bold;'>Student registered successfully (Firebase)!</div>\n";
        } else {
            // Insert student
            $stmt = $mysqli->prepare("INSERT INTO students (studentID, RFID, firstname, lastname, contact_number, sms_notifications_enabled, sms_birthday_enabled) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssii", $studentID, $rfid, $firstname, $lastname, $contact_number, $sms_enabled, $sms_enabled);
            
            if ($stmt->execute()) {
                echo "<div style='color: green; font-weight: bold;'>Student registered successfully!</div>\n";
                
                // Mirror to Firebase
                firebase_sync_student([
                    'studentID' => $studentID,
                    'RFID' => $rfid,
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'contact_number' => $contact_number,
                    'sms_notifications_enabled' => (bool)$sms_enabled,
                    'sms_birthday_enabled' => (bool)$sms_enabled,
                ]);
                firebase_index_rfid($rfid, $studentID);
                
                // Send registration SMS if enabled
                if ($sms_enabled) {
                    require_once 'working_sms_final.php';
                    $smsService = new WorkingSMSFinal();
                    $result = $smsService->sendRegistrationSMS($firstname . ' ' . $lastname, $studentID, $contact_number);
                    
                    if ($result['success']) {
                        echo "<div style='color: green; font-weight: bold;'>Registration SMS sent successfully!</div>\n";
                    } else {
                        echo "<div style='color: orange; font-weight: bold;'>Registration SMS failed: " . $result['message'] . "</div>\n";
                    }
                }
            } else {
                echo "<div style='color: red; font-weight: bold;'>Error registering student: " . $mysqli->error . "</div>\n";
            }
        }
    }
}

echo "<form method='post'>\n";
echo "<table border='0' cellpadding='5'>\n";
echo "<tr><td>Student ID:</td><td><input type='text' name='studentID' value='TEST001' required></td></tr>\n";
echo "<tr><td>RFID:</td><td><input type='text' name='rfid' value='RFID123456' required></td></tr>\n";
echo "<tr><td>First Name:</td><td><input type='text' name='firstname' value='John' required></td></tr>\n";
echo "<tr><td>Last Name:</td><td><input type='text' name='lastname' value='Doe' required></td></tr>\n";
echo "<tr><td>Contact Number:</td><td><input type='text' name='contact_number' value='09123456789' placeholder='09123456789' required></td></tr>\n";
echo "<tr><td>SMS Notifications:</td><td><input type='checkbox' name='sms_enabled' checked> Enable SMS notifications</td></tr>\n";
echo "<tr><td colspan='2'><input type='submit' value='Register Student'></td></tr>\n";
echo "</table>\n";
echo "</form>\n";

echo "<h3>Instructions:</h3>\n";
echo "<ul>\n";
echo "<li>Use your actual phone number in the Contact Number field</li>\n";
echo "<li>Make sure to check 'Enable SMS notifications'</li>\n";
echo "<li>After registration, you should receive a welcome SMS</li>\n";
echo "<li>Then you can test attendance by scanning the RFID</li>\n";
echo "</ul>\n";
?>
