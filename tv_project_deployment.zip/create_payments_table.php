<?php
// create_payments_table.php - Create payments table for tracking customer payments
// Run this once: visit http://localhost/tv_project/create_payments_table.php in browser
// Then delete this file for security

require __DIR__ . '/config.php';

try {
    // Create payments table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            notes TEXT,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        )
    ");
    echo "Payments table created successfully.<br>";

    echo "<br>Payments table setup complete! You can now track customer payments.<br>";
    echo "Please delete this file (create_payments_table.php) after setup for security.";

} catch (PDOException $e) {
    echo 'Database setup failed: ' . htmlspecialchars($e->getMessage());
}
