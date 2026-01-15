<?php
// Localhost configuration for XAMPP
$servername = "127.0.0.1";  // Localhost MySQL server
$username   = "root";  // Default XAMPP MySQL username
$password   = "";  // Default XAMPP MySQL password (empty)
$database   = "tv_project";  // Local database name

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}
?>
