<?php
// db_test_mysqli.php - Quick mysqli connectivity check
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$db   = 'tv_shop';
$mysqli = @new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    echo "Connection failed (mysqli): " . htmlspecialchars($mysqli->connect_error);
} else {
    echo "Connected with mysqli to database: " . htmlspecialchars($db);
    $res = $mysqli->query("SHOW TABLES LIMIT 3");
    if ($res) {
        echo "\nSample tables:\n";
        while ($row = $res->fetch_array()) echo " - " . htmlspecialchars($row[0]) . "\n";
    }
    $mysqli->close();
}
