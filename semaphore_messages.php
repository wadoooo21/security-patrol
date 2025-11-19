<?php
// Returns clean JSON for DataTables by proxying Semaphore /messages
// Avoids CORS and ensures no HTML/extra output breaks JSON

declare(strict_types=1);

header('Content-Type: application/json');

// Hard fail closed if any warning would be emitted
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '0');

require_once __DIR__ . '/sms_config.php';

function respondJson(int $statusCode, $data): void {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!defined('SEMAPHORE_ENABLED') || !SEMAPHORE_ENABLED) {
    respondJson(503, ['error' => true, 'message' => 'Semaphore is disabled in config']);
}
if (!defined('SEMAPHORE_API_KEY') || empty(SEMAPHORE_API_KEY)) {
    respondJson(401, ['error' => true, 'message' => 'Semaphore API key not configured']);
}

// Optional DataTables parameters
$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
$start = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0; // offset
$length = isset($_GET['length']) ? max(1, min(100, (int)$_GET['length'])) : 25; // page size

// Semaphore supports pagination via page/limit. Convert offset to page (1-indexed)
$page = (int) floor($start / $length) + 1;

// Build URL
$apiUrl = 'https://api.semaphore.co/api/v4/messages';
$query = http_build_query([
    'apikey' => SEMAPHORE_API_KEY,
    'limit' => $length,
    'page' => $page,
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl . '?' . $query);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$body = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    respondJson(502, [
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Network error contacting Semaphore: ' . $curlErr,
    ]);
}

// Semaphore returns JSON array of messages or an error object
$decoded = json_decode((string)$body, true);
if ($decoded === null) {
    // Not JSON: pass through snippet for debugging
    respondJson(502, [
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Invalid JSON from provider (HTTP ' . $httpCode . ')',
        'raw' => substr((string)$body, 0, 400)
    ]);
}

if ($httpCode !== 200) {
    // Semaphore error structure example: {"error":"..."}
    $msg = is_array($decoded) && isset($decoded['error']) ? $decoded['error'] : 'Semaphore API error';
    respondJson($httpCode, [
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => $msg,
        'provider_status' => $httpCode,
    ]);
}

// Normalize to DataTables expected shape
// $decoded may be an array of messages; estimate totals as unknown (use pagination)
$messages = is_array($decoded) ? $decoded : [];
$recordsTotal = $start + count($messages) + ($length > count($messages) ? 0 : $length);

// Optionally reshape fields for your table columns
$data = [];
foreach ($messages as $m) {
    // Keep original object so your table can map fields it needs
    $data[] = $m;
}

respondJson(200, [
    'draw' => $draw,
    'recordsTotal' => $recordsTotal,
    'recordsFiltered' => $recordsTotal,
    'data' => $data,
]);

// EOF
?>


