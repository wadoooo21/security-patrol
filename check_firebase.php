<?php
/**
 * Simple connectivity test for Firebase Realtime Database.
 * Visit in browser or run via CLI: php check_firebase.php
 */

header('Content-Type: text/plain');

require_once __DIR__ . '/firebase_config.php';

if (!function_exists('getFirebaseDatabase')) {
    echo "Firebase not initialized: missing config.\n";
    exit(1);
}

$db = getFirebaseDatabase();
if (!$db) {
    echo "Failed to initialize Firebase (check credentials and URL).\n";
    exit(1);
}

echo "Firebase initialized. Attempting write/read...\n";

$testRef = $db->getReference('healthChecks/' . date('Ymd_His'));

$payload = [
    'message' => 'Hello from RFID AMS',
    'time' => date(DATE_ATOM),
];

try {
    $testRef->set($payload);
    echo "Write OK.\n";
    $val = $testRef->getValue();
    echo "Read value:\n";
    echo json_encode($val, JSON_PRETTY_PRINT) . "\n";
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "All good.\n";

?>


