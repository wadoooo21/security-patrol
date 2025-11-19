<?php
require_once __DIR__ . '/firebase_config.php';

/**
 * Push or update a student document in Firebase Realtime Database.
 * Path: students/{studentID}
 */
function firebase_sync_student(array $student): void
{
    $db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
    if (!$db) {
        return; // Firebase not configured; skip silently
    }

    $studentId = $student['studentID'] ?? null;
    if (!$studentId) {
        return;
    }

    $data = [
        'studentID' => (string)$student['studentID'],
        'RFID' => (string)($student['RFID'] ?? ''),
        'lastname' => (string)($student['lastname'] ?? ''),
        'firstname' => (string)($student['firstname'] ?? ''),
        'middlename' => (string)($student['middlename'] ?? ''),
        'birthdate' => (string)($student['birthdate'] ?? ''),
        'address' => (string)($student['address'] ?? ''),
        'classSection' => (string)($student['classSection'] ?? ''),
        'parentsname' => (string)($student['parentsname'] ?? ''),
        'picturePath' => (string)($student['picturePath'] ?? ''),
        'email' => (string)($student['email'] ?? ''),
        'contact_number' => (string)($student['contact_number'] ?? ''),
        'gender' => (string)($student['gender'] ?? ''),
        'emergency_contact' => (string)($student['emergency_contact'] ?? ''),
        'emergency_relationship' => (string)($student['emergency_relationship'] ?? ''),
        'sms_notifications_enabled' => (bool)($student['sms_notifications_enabled'] ?? false),
        'sms_birthday_enabled' => (bool)($student['sms_birthday_enabled'] ?? false),
        'updatedAt' => date(DATE_ATOM),
    ];

    try {
        $db->getReference('students/' . $studentId)->set($data);
    } catch (Throwable $e) {
        error_log('Firebase student sync failed: ' . $e->getMessage());
    }
}

/**
 * Fetch a student by RFID (linear scan within Firebase). For production scale,
 * store an index: rfidToStudent/{rfid} => studentID
 */
function firebase_find_student_by_rfid(string $rfid): ?array
{
    $db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
    if (!$db) { return null; }
    try {
        // If an index exists, use it first
        $idx = $db->getReference('rfidToStudent/' . $rfid)->getValue();
        if (is_string($idx) && $idx !== '') {
            $student = $db->getReference('students/' . $idx)->getValue();
            if (is_array($student)) { return $student; }
        }
        // Fallback: scan all students (ok for small datasets)
        $all = $db->getReference('students')->getValue() ?: [];
        foreach ($all as $sid => $st) {
            if (($st['RFID'] ?? '') === $rfid) {
                $st['studentID'] = $sid;
                return $st;
            }
        }
    } catch (Throwable $e) {
        error_log('Firebase find by RFID failed: ' . $e->getMessage());
    }
    return null;
}

/** Create/update RFID index */
function firebase_index_rfid(string $rfid, string $studentId): void
{
    $db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
    if (!$db) { return; }
    try {
        $db->getReference('rfidToStudent/' . $rfid)->set($studentId);
    } catch (Throwable $e) {
        error_log('Firebase RFID index write failed: ' . $e->getMessage());
    }
}

/**
 * Get daily attendance state for a student from Firebase.
 */
function firebase_get_daily_attendance(string $studentId, string $date): array
{
    $db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
    if (!$db) { return []; }
    try {
        $val = $db->getReference('attendance/' . $studentId . '/' . $date)->getValue();
        return is_array($val) ? $val : [];
    } catch (Throwable $e) {
        error_log('Firebase get daily attendance failed: ' . $e->getMessage());
        return [];
    }
}

/** Fetch all students from Firebase as associative array keyed by studentID */
function firebase_fetch_all_students(): array
{
    $db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
    if (!$db) { return []; }
    try {
        $all = $db->getReference('students')->getValue();
        return is_array($all) ? $all : [];
    } catch (Throwable $e) {
        error_log('Firebase students fetch failed: ' . $e->getMessage());
        return [];
    }
}

/**
 * Fetch attendance records from Firebase, flattened as rows with keys matching MySQL schema used by UI.
 * Returns [rows, total] after filtering and pagination.
 */
function firebase_fetch_attendance_rows(array $filters, int $limit, int $offset): array
{
    $db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
    if (!$db) { return [[], 0]; }

    $students = firebase_fetch_all_students();
    $rows = [];
    try {
        $byStudent = $db->getReference('attendance')->getValue() ?: [];
        foreach ($byStudent as $studentId => $days) {
            $student = $students[$studentId] ?? null;
            if (!$student) { continue; }

            // Pre-filter by some fields to minimize per-day loops
            if (!empty($filters['classSection']) && (string)($student['classSection'] ?? '') !== (string)$filters['classSection']) {
                continue;
            }
            if (!empty($filters['studentID']) && (string)$studentId !== (string)$filters['studentID']) {
                continue;
            }
            if (!empty($filters['rfid']) && stripos((string)($student['RFID'] ?? ''), (string)$filters['rfid']) === false) {
                continue;
            }
            if (!empty($filters['lastname']) && stripos((string)($student['lastname'] ?? ''), (string)$filters['lastname']) === false) {
                continue;
            }

            foreach ($days as $date => $att) {
                // Date range filter
                if (!empty($filters['startDate']) && $date < $filters['startDate']) { continue; }
                if (!empty($filters['endDate']) && $date > $filters['endDate']) { continue; }

                $rows[] = [
                    'attendanceID' => $studentId . '_' . $date,
                    'studentID' => $studentId,
                    'RFID' => (string)($student['RFID'] ?? ''),
                    'name' => trim(($student['lastname'] ?? '') . ', ' . ($student['firstname'] ?? '') . ' ' . ($student['middlename'] ?? '')),
                    'classSection' => (string)($student['classSection'] ?? ''),
                    'sectionName' => (string)($student['classSection'] ?? ''),
                    'AMlogin' => $att['AMlogin'] ?? null,
                    'AMlogout' => $att['AMlogout'] ?? null,
                    'PMlogin' => $att['PMlogin'] ?? null,
                    'PMlogout' => $att['PMlogout'] ?? null,
                    'scanDate' => $date,
                ];
            }
        }
    } catch (Throwable $e) {
        error_log('Firebase attendance fetch failed: ' . $e->getMessage());
        return [[], 0];
    }

    // Order by scanDate desc
    usort($rows, function($a, $b) {
        return strcmp($b['scanDate'], $a['scanDate']);
    });

    $total = count($rows);
    $paged = array_slice($rows, $offset, $limit);
    return [$paged, $total];
}

/**
 * Append an attendance event and also update the latest state for the day.
 * Paths:
 *  - attendance/{studentID}/{YYYY-MM-DD} => {AMlogin, AMlogout, PMlogin, PMlogout}
 *  - attendanceEvents/{studentID}/{pushId} => event record
 */
function firebase_add_attendance_event(string $studentId, string $rfid, string $mode, string $time, string $date): void
{
    $db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
    if (!$db) {
        return; // Firebase not configured; skip silently
    }

    $event = [
        'studentID' => (string)$studentId,
        'RFID' => (string)$rfid,
        'mode' => (string)$mode, // in|out|limit_reached
        'time' => (string)$time,
        'date' => (string)$date,
        'createdAt' => date(DATE_ATOM),
    ];

    try {
        // Append event
        $db->getReference('attendanceEvents/' . $studentId)->push($event);

        // Update daily aggregate
        $dailyRef = $db->getReference('attendance/' . $studentId . '/' . $date);
        $daily = $dailyRef->getValue() ?: [];
        if ($mode === 'in' && empty($daily['AMlogin'])) {
            $daily['AMlogin'] = $time;
        } elseif ($mode === 'out' && empty($daily['AMlogout'])) {
            $daily['AMlogout'] = $time;
        } elseif ($mode === 'in' && !empty($daily['AMlogout']) && empty($daily['PMlogin'])) {
            $daily['PMlogin'] = $time;
        } elseif ($mode === 'out' && !empty($daily['PMlogin']) && empty($daily['PMlogout'])) {
            $daily['PMlogout'] = $time;
        }
        $daily['updatedAt'] = date(DATE_ATOM);
        $dailyRef->set($daily);
    } catch (Throwable $e) {
        error_log('Firebase attendance write failed: ' . $e->getMessage());
    }
}

/**
 * Enqueue an SMS to Firebase for delivery by Cloud Functions or an external worker.
 * Path: smsQueue/{pushId}
 */
function firebase_enqueue_sms(string $phoneNumber, string $message, array $meta = []): void
{
    $db = function_exists('getFirebaseDatabase') ? getFirebaseDatabase() : null;
    if (!$db) { return; }
    $payload = array_merge([
        'phone' => (string)$phoneNumber,
        'message' => (string)$message,
        'createdAt' => date(DATE_ATOM),
        'status' => 'queued',
    ], $meta);
    try {
        $db->getReference('smsQueue')->push($payload);
    } catch (Throwable $e) {
        error_log('Firebase SMS enqueue failed: ' . $e->getMessage());
    }
}

?>


