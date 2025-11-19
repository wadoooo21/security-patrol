<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: studentslist.php");
    exit;
}

$studentID = $_GET['id'];
$userID = $_SESSION['user_id'];

// Prepare delete statement
$stmt = $mysqli->prepare("UPDATE students SET is_active = 'NO' WHERE studentID = ?");
$stmt->bind_param("s", $studentID);

if ($stmt->execute()) {
    // Log the action
    $action = "Deleted student ID {$studentID}";
    $logStmt = $mysqli->prepare("INSERT INTO activity_logs (userID, action) VALUES (?, ?)");
    $logStmt->bind_param("is", $userID, $action);
    $logStmt->execute();
    $logStmt->close();

    // Redirect after deletion
    header("Location: studentslist.php");
    exit;
} else {
    echo "Error deleting student: " . $mysqli->error;
}
?>