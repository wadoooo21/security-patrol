<?php
session_start();
header('Location: _public_html/index.php');
exit;
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Redirecting...</title>
</head>
<body>
    <p>If you are not redirected automatically, <a href="_public_html/index.php">click here to go to the login page</a>.</p>
</body>
</html>