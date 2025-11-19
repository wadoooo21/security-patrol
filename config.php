<?php
// includes/config.php
// MySQLi version of the config + helpers for RFID Attendance Tracker.
// Edit DB credentials and RFID/HMAC keys before using in production.

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'ams';
$DB_PORT = 3306; // change if needed

date_default_timezone_set("Asia/Manila");

// Optionally load local env (firebase_env.php) before reading env vars
if (file_exists(__DIR__ . '/firebase_env.php')) {
    require_once __DIR__ . '/firebase_env.php';
}

// Feature flag: set FIREBASE_ONLY=1 to use Firebase as the primary datastore
if (!defined('FIREBASE_ONLY')) {
    define('FIREBASE_ONLY', getenv('FIREBASE_ONLY') === '1');
}

// Create MySQLi connection only when not in Firebase-only mode
if (!FIREBASE_ONLY) {
    // Avoid throwing exceptions on connect errors
    if (function_exists('mysqli_report')) { @mysqli_report(MYSQLI_REPORT_OFF); }
    $mysqli = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
    if ($mysqli && !$mysqli->connect_errno) {
        $mysqli->set_charset('utf8mb4');
    }
} else {
    $mysqli = null;
}

/*
 * Encryption keys: replace with secure random keys (keep secret)
 * Prefer setting them as environment variables in production.
 */
if (!getenv('RFID_KEY')) {
    define('RFID_KEY', 'REPLACE_WITH_32_BYTE_KEY_123456789012');
} else {
    define('RFID_KEY', getenv('RFID_KEY'));
}
if (!getenv('HMAC_KEY')) {
    define('HMAC_KEY', 'REPLACE_WITH_HMAC_KEY_ABCDEF');
} else {
    define('HMAC_KEY', getenv('HMAC_KEY'));
}

/**
 * Encrypt RFID (AES-256-CBC). Returns array with binary 'cipher' and binary 'iv'.
 * We store binary in VARBINARY columns.
 */
function encrypt_rfid(string $plaintext) : array {
    $key = substr(RFID_KEY, 0, 32);
    $iv_len = openssl_cipher_iv_length('aes-256-cbc');
    $iv = random_bytes($iv_len);
    $cipher = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return ['cipher' => $cipher, 'iv' => $iv];
}

/** Decrypt RFID */
function decrypt_rfid(string $ciphertext, string $iv) : string {
    $key = substr(RFID_KEY, 0, 32);
    return openssl_decrypt($ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
}

/** HMAC for deterministic lookup (returns raw binary) */
function rfid_hmac(string $plaintext) : string {
    return hash_hmac('sha256', $plaintext, HMAC_KEY, true);
}

/**
 * audit_log - records actions to audit_logs table.
 * $mysqli: MySQLi connection object
 * $user_id: nullable (int or null)
 * $action: string
 * $detail: string
 */
function audit_log($mysqli, $user_id, $action, $detail='') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $sql = "INSERT INTO audit_logs (user_id, action, detail, ip) VALUES (?, ?, ?, ?)";
    $stmt = $mysqli->prepare($sql);
    if (! $stmt) {
        // If audit insert fails, don't break flow — log to error log
        error_log("audit_log prepare failed: " . $mysqli->error);
        return false;
    }
    // Bind: i = integer for user_id or null; s = strings
    // MySQLi cannot bind null as integer easily; use null as NULL via special handling
    if ($user_id === null) {
        // bind null as NULL using 's' and pass null
        $stmt->bind_param('isss', $user_id, $action, $detail, $ip);
    } else {
        $stmt->bind_param('isss', $user_id, $action, $detail, $ip);
    }
    $ok = $stmt->execute();
    if (! $ok) {
        error_log("audit_log execute failed: " . $stmt->error);
    }
    $stmt->close();
    return $ok;
}

/**
 * Helper: fetch one row
 * Example: $row = fetch_one($mysqli, "SELECT * FROM users WHERE id = ?", ['i', $id]);
 * types string uses mysqli bind_param style: 'i', 's', 'b'...
 */
function fetch_one($mysqli, $sql, $params = null) {
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) return null;
    if ($params) {
        // $params is array like ['is', $id, $name] OR ['i', $id]
        $types = $params[0];
        $values = array_slice($params, 1);
        $stmt->bind_param($types, ...$values);
    }
    if (!$stmt->execute()) { $stmt->close(); return null; }
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row;
}

/**
 * Helper: execute non-select (INSERT/UPDATE/DELETE)
 * Example: execute($mysqli, "UPDATE ... WHERE id=?", ['i', $id]);
 * Returns true on success.
 */
function execute($mysqli, $sql, $params = null) {
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        error_log("execute prepare failed: " . $mysqli->error);
        return false;
    }
    if ($params) {
        $types = $params[0];
        $values = array_slice($params, 1);
        $stmt->bind_param($types, ...$values);
    }
    $ok = $stmt->execute();
    if (! $ok) error_log("execute failed: " . $stmt->error);
    $stmt->close();
    return $ok;
}
?>