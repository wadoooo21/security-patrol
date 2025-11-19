<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

ini_set('display_errors', 1);
error_reporting(E_ALL);
require 'config.php'; // your $mysqli connection

$message = '';

// Backup process (export SQL via PHP)
if (isset($_POST['backup'])) {
    $backupFile = 'backup_' . date('Ymd_His') . '.sql';

    $tables = [];
    $result = $mysqli->query("SHOW TABLES");
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }

    $sqlDump = "-- Backup created on " . date('Y-m-d H:i:s') . "\n\n";
    foreach ($tables as $table) {
        // Drop table if exists
        $sqlDump .= "DROP TABLE IF EXISTS `$table`;\n";

        // Get CREATE TABLE statement
        $res = $mysqli->query("SHOW CREATE TABLE `$table`");
        $row = $res->fetch_assoc();
        $sqlDump .= $row['Create Table'] . ";\n\n";

        // Get table data
        $result = $mysqli->query("SELECT * FROM `$table`");
        $numRows = $result->num_rows;
        if ($numRows > 0) {
            while ($rowData = $result->fetch_assoc()) {
                $columns = array_keys($rowData);
                $values = array_map(function($val) use ($mysqli) {
                    if (is_null($val)) return "NULL";
                    return "'" . $mysqli->real_escape_string($val) . "'";
                }, array_values($rowData));

                $sqlDump .= "INSERT INTO `$table` (`" . implode("`,`", $columns) . "`) VALUES (" . implode(",", $values) . ");\n";
            }
        }
        $sqlDump .= "\n";
    }

    // Save to file
    if (file_put_contents($backupFile, $sqlDump) !== false) {
        $message = "Backup created successfully: <a href=\"$backupFile\">Download here</a>";
    } else {
        $message = "Failed to create backup file.";
    }
}

// Restore process (import uploaded SQL file)
if (isset($_POST['restore'])) {
    if (isset($_FILES['sqlfile']) && $_FILES['sqlfile']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['sqlfile']['tmp_name'];
        $sql = file_get_contents($tmpName);

        if ($mysqli->multi_query($sql)) {
            // flush multi_queries
            do {
                /* do nothing, just flush */
            } while ($mysqli->more_results() && $mysqli->next_result());

            $message = "Database restored successfully.";
        } else {
            $message = "Restore failed: " . $mysqli->error;
        }
    } else {
        $message = "Please upload a valid SQL file.";
    }
}
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Backup and Restore Database</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        html { scrollbar-gutter: stable; }
        body {
            background-color: #f8fafc;
        }
        
        /* Sidebar styles provided by navbar.php */
        
        .content { flex:1; padding: 2rem; background:#f8fafc; min-width: 0; }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            background: white;
            overflow: hidden;
        }
        
        @media (max-width: 992px) { 
            .content{padding:1rem;} 
        }
    </style>
</head>
<body>

<div class="layout">
    <?php include __DIR__ . '/navbar.php'; ?>
    <div class="content">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none"><i class="fas fa-home me-1"></i>Home</a></li>
                <li class="breadcrumb-item active" aria-current="page"><i class="fas fa-database me-1"></i>Backup & Restore</li>
            </ol>
        </nav>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-database me-2"></i>Database Management</h4>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i><?= $message ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-download me-2"></i>Create Backup</h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted">Create a complete backup of your database.</p>
                                <form method="post">
                                    <button type="submit" name="backup" class="btn btn-success">
                                        <i class="fas fa-download me-2"></i>Backup Database
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-danger">
                            <div class="card-header bg-danger text-white">
                                <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Restore Database</h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted">Restore database from a previously created backup file.</p>
                                <form method="post" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="sqlfile" class="form-label">Select SQL File:</label>
                                        <input type="file" name="sqlfile" id="sqlfile" class="form-control" accept=".sql" required>
                                    </div>
                                    <button type="submit" name="restore" class="btn btn-danger">
                                        <i class="fas fa-upload me-2"></i>Restore Database
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning mt-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Warning:</strong> Restoring will overwrite the current database. Please create a backup before restoring.
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>