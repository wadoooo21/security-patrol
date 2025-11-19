<?php
/**
 * Firebase Admin SDK bootstrap using Kreait (composer package: kreait/firebase-php).
 *
 * Installation (once, in project root):
 *   composer require kreait/firebase-php
 *
 * Required configuration:
 * - Put your Firebase service account JSON on the server and set its path in
 *   FIREBASE_CREDENTIALS (absolute path) OR set FIREBASE_CREDENTIALS_JSON inline below.
 * - For Realtime Database, set FIREBASE_DATABASE_URL to your database URL.
 */

// Optional: local env bootstrap for development (copy firebase_env.sample.php to firebase_env.php)
if (file_exists(__DIR__ . '/firebase_env.php')) {
    require_once __DIR__ . '/firebase_env.php';
}

// Fail gracefully if Composer autoload or library is not installed.
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    // Library not installed; callers should handle null returns from getFirebaseDatabase().
    return;
}

require_once __DIR__ . '/vendor/autoload.php';

use Kreait\Firebase\Factory;
use Kreait\Firebase\Contract\Database;

/**
 * Returns an initialized Realtime Database client or null on failure.
 */
function getFirebaseDatabase(): ?Database
{
    static $database = null;
    if ($database !== null) {
        return $database;
    }

    $credentialsPath = getenv('FIREBASE_CREDENTIALS') ?: null;
    $credentialsJsonInline = getenv('FIREBASE_CREDENTIALS_JSON') ?: null;
    $databaseUrl = getenv('FIREBASE_DATABASE_URL') ?: null;

    try {
        $factory = new Factory();

        if ($credentialsPath && is_readable($credentialsPath)) {
            $factory = $factory->withServiceAccount($credentialsPath);
        } elseif ($credentialsJsonInline) {
            $decoded = json_decode($credentialsJsonInline, true);
            if (!is_array($decoded)) {
                error_log('Firebase: Invalid FIREBASE_CREDENTIALS_JSON');
                return null;
            }
            $factory = $factory->withServiceAccount($decoded);
        } else {
            error_log('Firebase: Missing credentials. Set FIREBASE_CREDENTIALS or FIREBASE_CREDENTIALS_JSON.');
            return null;
        }

        if ($databaseUrl) {
            $factory = $factory->withDatabaseUri($databaseUrl);
        }

        $database = $factory->createDatabase();
        return $database;
    } catch (Throwable $e) {
        error_log('Firebase init failed: ' . $e->getMessage());
        return null;
    }
}

?>


