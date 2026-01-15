<?php
// setup_db.php - create database and tables for TV Shop Manager
// Run this once: visit http://localhost/tv_project/setup_db.php in browser
// Then delete this file for security

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn_no_db = "mysql:host=$host;charset=$charset";

try {
    $pdo = new PDO($dsn_no_db, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS tv_project");
    echo "Database 'tv_project' created or already exists.<br>";

    // Switch to the database
    $pdo->exec("USE tv_project");

    // Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "Users table created.<br>";

    // Create inventory table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS inventory (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            stock_quantity INT NOT NULL DEFAULT 0,
            category VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ");
    echo "Inventory table created.<br>";

    // Create sales table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            customer_id INT,
            inventory_id INT NOT NULL,
            quantity INT NOT NULL,
            total_price DECIMAL(10,2) NOT NULL,
            sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (customer_id) REFERENCES customers(id),
            FOREIGN KEY (inventory_id) REFERENCES inventory(id)
        )
    ");
    echo "Sales table created.<br>";

    // Create customers table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE,
            phone VARCHAR(20),
            address TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "Customers table created.<br>";

    // Add customer_id to sales table if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE sales ADD COLUMN customer_id INT NULL AFTER user_id");
        $pdo->exec("ALTER TABLE sales ADD CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(id)");
        echo "Sales table updated with customer_id column.<br>";
    } catch (Exception $e) {
        // Column might already exist, ignore error
        echo "Sales table already has customer_id column or update skipped.<br>";
    }

    echo "<br>Database setup complete! You can now register users and use the dashboard.<br>";
    echo "Please delete this file (setup_db.php) after setup for security.";

} catch (PDOException $e) {
    echo 'Database setup failed: ' . htmlspecialchars($e->getMessage());
}
