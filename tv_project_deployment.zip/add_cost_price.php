<?php
// add_cost_price.php - Add cost_price column to inventory table
include "config.php";

try {
    $pdo->exec('ALTER TABLE inventory ADD COLUMN cost_price DECIMAL(10,2) DEFAULT 0.00 AFTER price');
    echo 'cost_price column added to inventory table successfully.';
} catch (Exception $e) {
    echo 'Error: ' . htmlspecialchars($e->getMessage());
}
?>
