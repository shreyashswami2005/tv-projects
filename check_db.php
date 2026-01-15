<?php
require __DIR__ . '/config.php';

echo "<h1>Database Check</h1>";

// Check users
try {
    $stmt = $pdo->query('SELECT id, username, created_at FROM users');
    $users = $stmt->fetchAll();
    echo "<h2>Users:</h2>";
    if (empty($users)) {
        echo "No users found.<br>";
    } else {
        foreach ($users as $user) {
            echo "ID: {$user['id']}, Username: {$user['username']}, Created: {$user['created_at']}<br>";
        }
    }
} catch (Exception $e) {
    echo "Error checking users: " . $e->getMessage() . "<br>";
}

// Check inventory
try {
    $stmt = $pdo->query('SELECT id, user_id, name, stock_quantity FROM inventory');
    $inventory = $stmt->fetchAll();
    echo "<h2>Inventory:</h2>";
    if (empty($inventory)) {
        echo "No inventory items found.<br>";
    } else {
        foreach ($inventory as $item) {
            echo "ID: {$item['id']}, User ID: {$item['user_id']}, Name: {$item['name']}, Stock: {$item['stock_quantity']}<br>";
        }
    }
} catch (Exception $e) {
    echo "Error checking inventory: " . $e->getMessage() . "<br>";
}

// Check sales
try {
    $stmt = $pdo->query('SELECT id, user_id, inventory_id, quantity, total_price FROM sales');
    $sales = $stmt->fetchAll();
    echo "<h2>Sales:</h2>";
    if (empty($sales)) {
        echo "No sales found.<br>";
    } else {
        foreach ($sales as $sale) {
            echo "ID: {$sale['id']}, User ID: {$sale['user_id']}, Inventory ID: {$sale['inventory_id']}, Quantity: {$sale['quantity']}, Total: {$sale['total_price']}<br>";
        }
    }
} catch (Exception $e) {
    echo "Error checking sales: " . $e->getMessage() . "<br>";
}
?>
