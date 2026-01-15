<?php
// alter_inventory_table.php - Add user_id column to inventory table
require __DIR__ . '/config.php';

try {
    // Check if user_id column exists
    $stmt = $pdo->prepare("SHOW COLUMNS FROM inventory LIKE 'user_id'");
    $stmt->execute();
    $column = $stmt->fetch();

    if (!$column) {
        // Add user_id column
        $pdo->exec("ALTER TABLE inventory ADD COLUMN user_id INT NOT NULL AFTER id");
        $pdo->exec("ALTER TABLE inventory ADD CONSTRAINT fk_inventory_user FOREIGN KEY (user_id) REFERENCES users(id)");
        echo "user_id column added to inventory table successfully.<br>";
    } else {
        echo "user_id column already exists.<br>";
    }

    // Check if sales table has customer_id column
    $stmt = $pdo->prepare("SHOW COLUMNS FROM sales LIKE 'customer_id'");
    $stmt->execute();
    $column = $stmt->fetch();

    if (!$column) {
        // Add customer_id column to sales table
        $pdo->exec("ALTER TABLE sales ADD COLUMN customer_id INT AFTER inventory_id");
        $pdo->exec("ALTER TABLE sales ADD CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(id)");
        echo "customer_id column added to sales table successfully.<br>";
    } else {
        echo "customer_id column already exists.<br>";
    }

    // Check if cost_price column exists
    $stmt = $pdo->prepare("SHOW COLUMNS FROM inventory LIKE 'cost_price'");
    $stmt->execute();
    $column = $stmt->fetch();

    if (!$column) {
        // Add cost_price column
        $pdo->exec("ALTER TABLE inventory ADD COLUMN cost_price DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER description");
        echo "cost_price column added to inventory table successfully.<br>";
    } else {
        echo "cost_price column already exists.<br>";
    }

    echo "Database alterations completed successfully.";

} catch (PDOException $e) {
    echo 'Database alteration failed: ' . htmlspecialchars($e->getMessage());
}
?>
