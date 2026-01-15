<?php
require __DIR__ . '/config.php';

$test = $_GET['test'] ?? '';

if ($test === 'add_customer') {
    try {
        $stmt = $pdo->prepare('INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)');
        $stmt->execute(['Test Customer', 'test@example.com', '123-456-7890', '123 Test St']);
        echo 'Customer added successfully. ID: ' . $pdo->lastInsertId();
    } catch (Exception $e) {
        echo 'Error adding customer: ' . $e->getMessage();
    }
} elseif ($test === 'add_inventory') {
    try {
        $stmt = $pdo->prepare('INSERT INTO inventory (name, description, price, stock_quantity, category, user_id) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute(['Test TV', 'A test TV', 500.00, 10, 'Electronics', 1]);
        echo 'Inventory item added successfully. ID: ' . $pdo->lastInsertId();
    } catch (Exception $e) {
        echo 'Error adding inventory: ' . $e->getMessage();
    }
} elseif ($test === 'add_sale') {
    try {
        // First, get a customer ID
        $stmt = $pdo->prepare('SELECT id FROM customers LIMIT 1');
        $stmt->execute();
        $customer = $stmt->fetch();
        if (!$customer) {
            echo 'No customers found. Add a customer first.';
            exit;
        }
        $customer_id = $customer['id'];

        // Get an inventory item
        $stmt = $pdo->prepare('SELECT id FROM inventory LIMIT 1');
        $stmt->execute();
        $item = $stmt->fetch();
        if (!$item) {
            echo 'No inventory items found. Add an item first.';
            exit;
        }
        $inventory_id = $item['id'];

        $stmt = $pdo->prepare('INSERT INTO sales (user_id, inventory_id, quantity, total_price, customer_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([1, $inventory_id, 1, 500.00, $customer_id]);
        echo 'Sale recorded successfully. ID: ' . $pdo->lastInsertId();
    } catch (Exception $e) {
        echo 'Error recording sale: ' . $e->getMessage();
    }
} elseif ($test === 'load_customers') {
    try {
        $stmt = $pdo->prepare('SELECT * FROM customers');
        $stmt->execute();
        $customers = $stmt->fetchAll();
        echo 'Customers loaded: ' . count($customers);
    } catch (Exception $e) {
        echo 'Error loading customers: ' . $e->getMessage();
    }
} elseif ($test === 'load_sales') {
    try {
        $stmt = $pdo->prepare('SELECT * FROM sales');
        $stmt->execute();
        $sales = $stmt->fetchAll();
        echo 'Sales loaded: ' . count($sales);
    } catch (Exception $e) {
        echo 'Error loading sales: ' . $e->getMessage();
    }
} else {
    echo 'Available tests: add_customer, add_inventory, add_sale, load_customers, load_sales';
}
?>
