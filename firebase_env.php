<?php
// NOTE: Replace placeholders with your real values.

// Absolute path to your service account JSON file
putenv('FIREBASE_CREDENTIALS=' . 'C:\\Users\\ADMIN\\OneDrive\\Desktop\\scanner_data.json');

// Your Realtime Database URL
putenv('FIREBASE_DATABASE_URL=' . 'https://rfid-attendance-c202f-default-rtdb.firebaseio.com');

// Enable Firebase-only mode (skip MySQL writes/reads where supported)
putenv('FIREBASE_ONLY=1');

// Admin login for Firebase-only mode
putenv('ADMIN_USER=admin');
putenv('ADMIN_PASS=admin123');

?>


