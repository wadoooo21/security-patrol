<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/firebase_helpers.php';

$today = date('Y-m-d');

echo "Latest attendance records for today ($today):\n\n";
if (defined('FIREBASE_ONLY') && FIREBASE_ONLY) {
	$db = getFirebaseDatabase();
	$items = [];
	if ($db) {
		$byStudent = $db->getReference('attendance')->getValue() ?: [];
		foreach ($byStudent as $sid => $days) {
			if (!isset($days[$today])) continue;
			$att = $days[$today];
			$items[] = [
				'attendanceID' => $sid . '_' . $today,
				'studentID' => $sid,
				'AMlogin' => $att['AMlogin'] ?? null,
				'AMlogout' => $att['AMlogout'] ?? null,
				'PMlogin' => $att['PMlogin'] ?? null,
				'PMlogout' => $att['PMlogout'] ?? null,
				'scanDate' => $today,
			];
		}
		usort($items, function($a,$b){ return strcmp($b['attendanceID'],$a['attendanceID']); });
		$items = array_slice($items, 0, 10);
	}
	if (!empty($items)) {
		foreach ($items as $row) {
			echo "ID: " . $row['attendanceID'] . "\n";
			echo "Student: " . $row['studentID'] . "\n";
			echo "AMlogin: " . ($row['AMlogin'] ?? 'NULL') . "\n";
			echo "AMlogout: " . ($row['AMlogout'] ?? 'NULL') . "\n";
			echo "PMlogin: " . ($row['PMlogin'] ?? 'NULL') . "\n";
			echo "PMlogout: " . ($row['PMlogout'] ?? 'NULL') . "\n";
			echo "Date: " . $row['scanDate'] . "\n";
			echo "---\n";
		}
	} else {
		echo "No attendance records found for today.\n";
	}
} else {
	// MySQL path
	$result = $mysqli->query(
		"SELECT 
		attendanceID, 
		studentID, 
		AMlogin, 
		AMlogout, 
		PMlogin, 
		PMlogout, 
		scanDate,
		created_at
	FROM attendance 
	WHERE scanDate = '" . $mysqli->real_escape_string($today) . "' 
	ORDER BY attendanceID DESC 
	LIMIT 10"
	);
	if ($result && $result->num_rows > 0) {
		while ($row = $result->fetch_assoc()) {
			echo "ID: " . $row['attendanceID'] . "\n";
			echo "Student: " . $row['studentID'] . "\n";
			echo "AMlogin: " . ($row['AMlogin'] ?? 'NULL') . "\n";
			echo "AMlogout: " . ($row['AMlogout'] ?? 'NULL') . "\n";
			echo "PMlogin: " . ($row['PMlogin'] ?? 'NULL') . "\n";
			echo "PMlogout: " . ($row['PMlogout'] ?? 'NULL') . "\n";
			echo "Date: " . $row['scanDate'] . "\n";
			echo "---\n";
		}
	} else {
		echo "No attendance records found for today.\n";
	}
}

echo "\n\nPOTENTIAL PROBLEM RECORDS (AMlogin AND AMlogout both set, but no PM records):\n";
if (defined('FIREBASE_ONLY') && FIREBASE_ONLY) {
	$db = getFirebaseDatabase();
	$found = 0;
	if ($db) {
		$byStudent = $db->getReference('attendance')->getValue() ?: [];
		foreach ($byStudent as $sid => $days) {
			if (!isset($days[$today])) continue;
			$att = $days[$today];
			if (!empty($att['AMlogin']) && !empty($att['AMlogout']) && empty($att['PMlogin']) && empty($att['PMlogout'])) {
				echo "ID: {$sid}_{$today} - Student: {$sid}\n";
				echo "AMlogin: " . $att['AMlogin'] . " | AMlogout: " . $att['AMlogout'] . "\n";
				echo "---\n";
				$found++;
			}
		}
	}
	if ($found === 0) { echo "No problem records found.\n"; }
} else {
	$problemResult = $mysqli->query(
		"SELECT 
		attendanceID, 
		studentID, 
		AMlogin, 
		AMlogout, 
		PMlogin, 
		PMlogout, 
		scanDate
	FROM attendance 
	WHERE scanDate = '" . $mysqli->real_escape_string($today) . "' 
	AND AMlogin IS NOT NULL 
	AND AMlogout IS NOT NULL 
	AND PMlogin IS NULL 
	AND PMlogout IS NULL"
	);
	if ($problemResult && $problemResult->num_rows > 0) {
		while ($row = $problemResult->fetch_assoc()) {
			echo "ID: " . $row['attendanceID'] . " - Student: " . $row['studentID'] . "\n";
			echo "AMlogin: " . $row['AMlogin'] . " | AMlogout: " . $row['AMlogout'] . "\n";
			echo "---\n";
		}
	} else {
		echo "No problem records found.\n";
	}
}
?>
