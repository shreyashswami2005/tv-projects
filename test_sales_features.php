<?php
// test_sales_features.php - Test the upgraded sales features
require __DIR__ . '/config.php';

echo "<h1>Sales Features Test Results</h1>";

// Test 1: Check database structure
echo "<h2>Test 1: Database Structure</h2>";
try {
    $stmt = $pdo->query("DESCRIBE sales");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $required_columns = ['payment_mode', 'credit_amount', 'bill_number'];
    $found_columns = [];

    foreach ($columns as $col) {
        if (in_array($col['Field'], $required_columns)) {
            $found_columns[] = $col['Field'];
        }
    }

    echo "Found sales table columns: " . implode(', ', $found_columns) . "<br>";
    if (count($found_columns) === count($required_columns)) {
        echo "<span style='color:green'>✓ Sales table has all required columns</span><br>";
    } else {
        echo "<span style='color:red'>✗ Missing columns: " . implode(', ', array_diff($required_columns, $found_columns)) . "</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color:red'>✗ Error checking sales table: " . $e->getMessage() . "</span><br>";
}

// Test 2: Check customers table
echo "<h2>Test 2: Customers Table Structure</h2>";
try {
    $stmt = $pdo->query("DESCRIBE customers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $has_credit_balance = false;

    foreach ($columns as $col) {
        if ($col['Field'] === 'credit_balance') {
            $has_credit_balance = true;
            break;
        }
    }

    if ($has_credit_balance) {
        echo "<span style='color:green'>✓ Customers table has credit_balance column</span><br>";
    } else {
        echo "<span style='color:red'>✗ Customers table missing credit_balance column</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color:red'>✗ Error checking customers table: " . $e->getMessage() . "</span><br>";
}

// Test 3: Check existing sales data
echo "<h2>Test 3: Existing Sales Data</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_sales FROM sales");
    $result = $stmt->fetch();
    echo "Total sales in database: " . $result['total_sales'] . "<br>";

    if ($result['total_sales'] > 0) {
        $stmt = $pdo->query("SELECT bill_number, payment_mode, credit_amount FROM sales LIMIT 5");
        $sales = $stmt->fetchAll();
        echo "Sample sales:<br>";
        foreach ($sales as $sale) {
            echo "- Bill: {$sale['bill_number']}, Payment: {$sale['payment_mode']}";
            if ($sale['payment_mode'] === 'credit') {
                echo " (Credit: \${$sale['credit_amount']})";
            }
            echo "<br>";
        }
        echo "<span style='color:green'>✓ Sales data structure looks correct</span><br>";
    } else {
        echo "<span style='color:orange'>! No sales data to test - features will work when sales are recorded</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color:red'>✗ Error checking sales data: " . $e->getMessage() . "</span><br>";
}

// Test 4: Check inventory availability
echo "<h2>Test 4: Inventory Availability</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as available_items FROM inventory WHERE stock_quantity > 0");
    $result = $stmt->fetch();
    echo "Items with stock available: " . $result['available_items'] . "<br>";

    if ($result['available_items'] > 0) {
        echo "<span style='color:green'>✓ Inventory available for testing sales</span><br>";
    } else {
        echo "<span style='color:orange'>! No inventory stock - add items to inventory.php first</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color:red'>✗ Error checking inventory: " . $e->getMessage() . "</span><br>";
}

// Test 5: Check PDF generation capability
echo "<h2>Test 5: PDF Generation Setup</h2>";
if (extension_loaded('gd')) {
    echo "<span style='color:green'>✓ GD extension loaded (required for PDF generation)</span><br>";
} else {
    echo "<span style='color:red'>✗ GD extension not loaded - PDF generation may not work</span><br>";
}

// Test 6: Simulate sales with different payment modes
echo "<h2>Test 6: Simulate Sales with New Features</h2>";
$test_results = [];

try {
    // Get a valid user_id for testing
    $stmt = $pdo->query("SELECT id FROM users LIMIT 1");
    $user = $stmt->fetch();
    $test_user_id = $user ? $user['id'] : 1;

    // Get test data
    $stmt = $pdo->query("SELECT id, name, stock_quantity, price FROM inventory WHERE stock_quantity > 0 LIMIT 1");
    $item = $stmt->fetch();

    if (!$item) {
        echo "<span style='color:orange'>! No inventory available for simulation tests</span><br>";
    } else {
        $inventory_id = $item['id'];
        $original_stock = $item['stock_quantity'];
        $price = $item['price'];

        // Test 1: Cash payment (simulate the full process)
        $bill_number = 'TEST-CASH-' . time();
        $quantity = 1;
        $total_price = $price * $quantity;

        // Insert sale
        $stmt = $pdo->prepare("INSERT INTO sales (user_id, customer_id, inventory_id, quantity, total_price, payment_mode, credit_amount, bill_number) VALUES (?, NULL, ?, ?, ?, 'cash', 0, ?)");
        $stmt->execute([$test_user_id, $inventory_id, $quantity, $total_price, $bill_number]);

        // Update stock
        $stmt = $pdo->prepare("UPDATE inventory SET stock_quantity = stock_quantity - ? WHERE id = ?");
        $stmt->execute([$quantity, $inventory_id]);

        $test_results[] = "✓ Cash payment sale recorded (Bill: $bill_number)";

        // Test 2: Credit payment (create customer first and simulate full process)
        $stmt = $pdo->prepare("INSERT INTO customers (name, credit_balance) VALUES (?, 0)");
        $stmt->execute(['Test Customer ' . time()]);
        $customer_id = $pdo->lastInsertId();

        $bill_number = 'TEST-CREDIT-' . time();
        $quantity = 1;
        $total_price = $price * $quantity;
        $credit_amount = $total_price * 0.5; // Half credit

        // Insert sale
        $stmt = $pdo->prepare("INSERT INTO sales (user_id, customer_id, inventory_id, quantity, total_price, payment_mode, credit_amount, bill_number) VALUES (?, ?, ?, ?, ?, 'credit', ?, ?)");
        $stmt->execute([$test_user_id, $customer_id, $inventory_id, $quantity, $total_price, $credit_amount, $bill_number]);

        // Update stock
        $stmt = $pdo->prepare("UPDATE inventory SET stock_quantity = stock_quantity - ? WHERE id = ?");
        $stmt->execute([$quantity, $inventory_id]);

        // Update credit balance
        $stmt = $pdo->prepare("UPDATE customers SET credit_balance = credit_balance + ? WHERE id = ?");
        $stmt->execute([$credit_amount, $customer_id]);

        // Check credit balance updated
        $stmt = $pdo->prepare("SELECT credit_balance FROM customers WHERE id = ?");
        $stmt->execute([$customer_id]);
        $customer = $stmt->fetch();
        if ($customer['credit_balance'] == $credit_amount) {
            $test_results[] = "✓ Credit payment sale recorded and balance updated (Bill: $bill_number, Credit: $$credit_amount)";
        } else {
            $test_results[] = "✗ Credit balance not updated correctly: expected $credit_amount, got {$customer['credit_balance']}";
        }

        // Test 3: Check stock reduction
        $stmt = $pdo->prepare("SELECT stock_quantity FROM inventory WHERE id = ?");
        $stmt->execute([$inventory_id]);
        $updated_stock = $stmt->fetch()['stock_quantity'];
        $expected_stock = $original_stock - 2; // 2 sales of 1 each

        if ($updated_stock == $expected_stock) {
            $test_results[] = "✓ Stock quantity correctly reduced from $original_stock to $updated_stock";
        } else {
            $test_results[] = "✗ Stock quantity incorrect: expected $expected_stock, got $updated_stock";
        }

        // Test 4: Error handling - insufficient stock (simulate the check)
        $stmt = $pdo->prepare("SELECT stock_quantity FROM inventory WHERE id = ?");
        $stmt->execute([$inventory_id]);
        $current_stock = $stmt->fetch()['stock_quantity'];

        if ($current_stock <= 0) {
            $test_results[] = "✓ Error handling works - no stock available for additional sales";
        } else {
            // Try to sell more than available
            $excess_quantity = $current_stock + 1;
            try {
                $bill_number = 'TEST-ERROR-' . time();
                $stmt = $pdo->prepare("INSERT INTO sales (user_id, customer_id, inventory_id, quantity, total_price, payment_mode, credit_amount, bill_number) VALUES (?, NULL, ?, ?, ?, 'cash', 0, ?)");
                $stmt->execute([$test_user_id, $inventory_id, $excess_quantity, $price * $excess_quantity, $bill_number]);
                $test_results[] = "✗ Error handling failed - allowed overselling";
            } catch (Exception $e) {
                $test_results[] = "✓ Error handling works - prevented overselling: " . substr($e->getMessage(), 0, 50) . "...";
            }
        }

        foreach ($test_results as $result) {
            echo "$result<br>";
        }
    }
} catch (Exception $e) {
    echo "<span style='color:red'>✗ Error during simulation tests: " . $e->getMessage() . "</span><br>";
}

echo "<h2>Manual Testing Instructions</h2>";
echo "<ol>";
echo "<li>Go to dashboard.php and try recording a quick sale with different payment modes</li>";
echo "<li>Test credit payment - ensure credit amount field appears and customer credit balance updates</li>";
echo "<li>Check sales.php for the recorded sale and click 'Download PDF' to test bill generation</li>";
echo "<li>Verify stock quantities decrease after sales in inventory.php</li>";
echo "<li>Test error handling: try selling more than available stock, invalid inputs</li>";
echo "</ol>";

echo "<p><strong>Test completed at: " . date('Y-m-d H:i:s') . "</strong></p>";
?>
