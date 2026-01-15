<?php
// db_debug.php - debug DB connection info (development use only)
require_once __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8');
try {
    echo "PDO DSN: " . $dsn . "\n";
    echo "User: " . $user . "\n";
    echo "Attempting to list databases...\n\n";
    $stmt = $pdo->query("SHOW DATABASES");
    $dbs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Databases on this server:\n";
    foreach ($dbs as $d) echo " - " . $d . "\n";
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}
