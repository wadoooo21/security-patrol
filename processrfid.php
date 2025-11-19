<?php
header('Content-Type: application/json');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/firebase_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$rfid = isset($_POST['rfid']) ? trim($_POST['rfid']) : '';
if ($rfid === '') {
    echo json_encode(['status' => 'error', 'message' => 'Missing RFID']);
    exit;
}

// Generate unique request ID for debugging
$requestId = uniqid('req_', true);
error_log("DEBUG: Processing RFID request $requestId for RFID: $rfid");

// Find student by RFID (Firebase-first when FIREBASE_ONLY)
$student = null;
if (FIREBASE_ONLY) {
    $student = firebase_find_student_by_rfid($rfid);
} else {
    if ($stmt = $mysqli->prepare("SELECT studentID, lastname, firstname, middlename, birthdate, picturePath, contact_number, sms_notifications_enabled, sms_birthday_enabled FROM students WHERE RFID = ? LIMIT 1")) {
        $stmt->bind_param('s', $rfid);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows === 1) {
            $student = $res->fetch_assoc();
        }
        $stmt->close();
    }
    if (!$student) {
        // fallback to Firebase if not found in MySQL
        $student = firebase_find_student_by_rfid($rfid);
    }
}

if (!$student) {
    echo json_encode(['status' => 'error', 'message' => 'Student not found for provided RFID.']);
    exit;
}

$studentId = $student['studentID'];
$fullName = trim($student['lastname'] . ', ' . $student['firstname'] . ' ' . ($student['middlename'] ?? ''));
$picture = $student['picturePath'];

// Determine birthday (month-day match)
$isBirthday = false;
if (!empty($student['birthdate'])) {
    $isBirthday = (date('m-d') === date('m-d', strtotime($student['birthdate'])));
}

$now = new DateTime('now');
$serverIso = $now->format(DateTime::ATOM);
$today = $now->format('Y-m-d');
$currentTime = $now->format('H:i:s');

// Attendance logic
$mode = 'in';
if (FIREBASE_ONLY) {
    $daily = firebase_get_daily_attendance($studentId, $today);
    if (empty($daily)) {
        $mode = 'in';
        firebase_add_attendance_event($studentId, $rfid, $mode, $currentTime, $today);
    } else {
        // Emulate the same sequence using Firebase only
        if (empty($daily['AMlogin'])) {
            $mode = 'in';
        } elseif (empty($daily['AMlogout'])) {
            $mode = 'out';
        } elseif (empty($daily['PMlogin'])) {
            $mode = 'in';
        } elseif (empty($daily['PMlogout'])) {
            $mode = 'out';
        } else {
            echo json_encode([
                'status' => 'success',
                'name' => $fullName,
                'picture' => $picture,
                'birthday' => $isBirthday,
                'mode' => 'limit_reached',
                'message' => 'Daily attendance limit reached. Please scan your card tomorrow.',
                'timestamp' => $serverIso
            ]);
            exit;
        }
        firebase_add_attendance_event($studentId, $rfid, $mode, $currentTime, $today);
    }
} else {
    // Original MySQL path with Firebase mirroring
    if ($stmt = $mysqli->prepare("SELECT attendanceID, AMlogin, AMlogout, PMlogin, PMlogout FROM attendance WHERE studentID = ? AND scanDate = ? LIMIT 1")) {
        $stmt->bind_param('ss', $studentId, $today);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $attendanceId = $row['attendanceID'] ?? null;
        if ($attendanceId === null) {
            $AMlogin = $currentTime; $AMlogout = null; $PMlogin = null; $PMlogout = null; $mode = 'in';
            $ins = $mysqli->prepare("INSERT INTO attendance (studentID, RFID, AMlogin, AMlogout, PMlogin, PMlogout, scanDate) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param('sssssss', $studentId, $rfid, $AMlogin, $AMlogout, $PMlogin, $PMlogout, $today);
            $ok = $ins->execute();
            $ins->close();
            if (!$ok) { echo json_encode(['status' => 'error', 'message' => 'Failed to record attendance.']); exit; }
            firebase_add_attendance_event($studentId, $rfid, $mode, $currentTime, $today);
        } else {
            if (empty($row['AMlogin'])) {
                $upd = $mysqli->prepare("UPDATE attendance SET AMlogin = ? WHERE attendanceID = ?");
                $upd->bind_param('si', $currentTime, $attendanceId);
                $mode = 'in';
            } elseif (empty($row['AMlogout'])) {
                $upd = $mysqli->prepare("UPDATE attendance SET AMlogout = ? WHERE attendanceID = ?");
                $upd->bind_param('si', $currentTime, $attendanceId);
                $mode = 'out';
            } elseif (empty($row['PMlogin'])) {
                $upd = $mysqli->prepare("UPDATE attendance SET PMlogin = ? WHERE attendanceID = ?");
                $upd->bind_param('si', $currentTime, $attendanceId);
                $mode = 'in';
            } elseif (empty($row['PMlogout'])) {
                $upd = $mysqli->prepare("UPDATE attendance SET PMlogout = ? WHERE attendanceID = ?");
                $upd->bind_param('si', $currentTime, $attendanceId);
                $mode = 'out';
            } else {
                echo json_encode([
                    'status' => 'success', 'name' => $fullName, 'picture' => $picture, 'birthday' => $isBirthday,
                    'mode' => 'limit_reached', 'message' => 'Daily attendance limit reached. Please scan your card tomorrow.', 'timestamp' => $serverIso
                ]); exit;
            }
            if (isset($upd)) {
                $ok = $upd->execute(); $upd->close(); if (!$ok) { echo json_encode(['status' => 'error', 'message' => 'Failed to update attendance.']); exit; }
                firebase_add_attendance_event($studentId, $rfid, $mode, $currentTime, $today);
            }
        }
    }
}

        // Send SMS notifications (attendance and optional birthday)
        $smsSent = false;
        $contactNumber = $student['contact_number'] ?? '';
        $attendanceSmsEnabled = !empty($student['sms_notifications_enabled']);
        $birthdaySmsEnabled = !empty($student['sms_birthday_enabled']);

        if ($attendanceSmsEnabled && !empty($contactNumber)) {
            if (defined('SMS_VIA_FIREBASE') && SMS_VIA_FIREBASE) {
                // Enqueue via Firebase
                $msg = ($mode === 'out')
                    ? str_replace(['{STUDENT_NAME}','{TIME}','{DATE}'], [$fullName, $currentTime, $today], (defined('SMS_ATTENDANCE_OUT_TEMPLATE') ? SMS_ATTENDANCE_OUT_TEMPLATE : "{STUDENT_NAME} checked OUT at {TIME} on {DATE}"))
                    : str_replace(['{STUDENT_NAME}','{TIME}','{DATE}'], [$fullName, $currentTime, $today], (defined('SMS_ATTENDANCE_IN_TEMPLATE') ? SMS_ATTENDANCE_IN_TEMPLATE : "{STUDENT_NAME} checked IN at {TIME} on {DATE}"));
                firebase_enqueue_sms($contactNumber, $msg, [
                    'type' => 'attendance',
                    'studentId' => $studentId,
                    'mode' => $mode,
                    'date' => $today,
                    'time' => $currentTime,
                ]);
                $smsSent = true; // queued
                if ($isBirthday && $birthdaySmsEnabled) {
                    $bmsg = str_replace(['{STUDENT_NAME}'], [$fullName], (defined('SMS_BIRTHDAY_TEMPLATE') ? SMS_BIRTHDAY_TEMPLATE : "Happy Birthday {STUDENT_NAME}!"));
                    firebase_enqueue_sms($contactNumber, $bmsg, [
                        'type' => 'birthday',
                        'studentId' => $studentId,
                        'date' => $today,
                    ]);
                }
                error_log("DEBUG [$requestId]: Enqueued SMS via Firebase: attendance" . ($isBirthday && $birthdaySmsEnabled ? "+birthday" : ""));
            } else {
                require_once 'semaphore_sms_service.php';
                $smsService = new SemaphoreSMSService();
                // Attendance SMS
                $smsResult = $smsService->sendAttendanceSMS($fullName, $mode, $currentTime, $today, $contactNumber);
                $smsSent = $smsResult['success'];
                error_log("DEBUG [$requestId]: Attendance SMS: " . ($smsSent ? 'SUCCESS' : 'FAILED') . " - " . $smsResult['message']);
                // Optional birthday SMS
                if ($isBirthday && $birthdaySmsEnabled) {
                    $bdayResult = $smsService->sendBirthdaySMS($fullName, $contactNumber);
                    error_log("DEBUG [$requestId]: Birthday SMS: " . ($bdayResult['success'] ? 'SUCCESS' : 'FAILED') . " - " . $bdayResult['message']);
                }
            }
        }

// Debug: Log the final response
error_log("DEBUG [$requestId]: Final response - Mode: $mode, Student: $fullName, Time: $currentTime, SMS: " . ($smsSent ? 'SENT' : 'NOT_SENT'));

// Build response
echo json_encode([
    'status' => 'success',
    'name' => $fullName,
    'picture' => $picture,
    'birthday' => $isBirthday,
    'mode' => $mode,
    'timestamp' => $serverIso,
    'sms_sent' => $smsSent
]);
exit;
?>


