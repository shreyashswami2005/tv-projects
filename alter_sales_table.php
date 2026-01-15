<?php
// alter_sales_table.php - Add payment modes and credit tracking to sales table
// Run this once: visit http://localhost/tv_project/alter_sales_table.php in browser
// Then delete this file for security

require __DIR__ . '/config.php';

try {
    // Add payment mode columns to sales table
    $pdo->exec("
        ALTER TABLE sales
        ADD COLUMN payment_mode ENUM('cash', 'upi', 'card', 'credit') DEFAULT 'cash',
        ADD COLUMN credit_amount DECIMAL(10,2) DEFAULT 0,
        ADD COLUMN bill_number VARCHAR(50) UNIQUE,
        ADD COLUMN invoice_path VARCHAR(255)
    ");
    echo "Sales table altered successfully - added payment modes and credit tracking.<br>";

    // Add credit balance to customers table
    $pdo->exec("
        ALTER TABLE customers
        ADD COLUMN credit_balance DECIMAL(10,2) DEFAULT 0
    ");
    echo "Customers table altered successfully - added credit balance tracking.<br>";

    echo "<br>Database alterations complete! You can now use enhanced sales features.<br>";
    echo "Please delete this file (alter_sales_table.php) after setup for security.";

} catch (PDOException $e) {
    echo 'Database alteration failed: ' . htmlspecialchars($e->getMessage());
}
