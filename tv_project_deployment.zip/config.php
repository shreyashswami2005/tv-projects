<?php
// InfinityFree hosting configuration
// Replace the placeholders with your actual InfinityFree database credentials
$servername = "YOUR_DB_HOST";  // e.g., sqlxxx.epizy.com
$username   = "YOUR_DB_USER";  // e.g., epiz_xxx
$password   = "YOUR_DB_PASSWORD";  // Your database password
$database   = "YOUR_DB_NAME";  // e.g., epiz_xxx_tv_project

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}
?>
