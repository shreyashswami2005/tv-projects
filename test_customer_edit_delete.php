<?php
require __DIR__ . '/config.php';

$test = $_GET['test'] ?? '';

if ($test === 'add_test_customer') {
    try {
        $stmt = $pdo->prepare('INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)');
        $stmt->execute(['Test Customer for Edit', 'edit@test.com', '555-1234', '123 Edit St']);
        echo 'Test customer added successfully. ID: ' . $pdo->lastInsertId();
    } catch (Exception $e) {
        echo 'Error adding test customer: ' . $e->getMessage();
    }
} elseif ($test === 'test_edit_customer') {
    try {
        // Get the test customer
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE name = ? LIMIT 1');
        $stmt->execute(['Test Customer for Edit']);
        $customer = $stmt->fetch();

        if (!$customer) {
            echo 'Test customer not found. Run add_test_customer first.';
            exit;
        }

        $customer_id = $customer['id'];

        // Simulate edit POST data
        $_POST = [
            'edit_customer' => true,
            'customer_id' => $customer_id,
            'edit_name' => 'Updated Test Customer',
            'edit_email' => 'updated@test.com',
            'edit_phone' => '555-5678',
            'edit_address' => '456 Updated St'
        ];

        // Include the customers.php logic for editing
        include 'customers.php';

        // Check if update was successful
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
        $stmt->execute([$customer_id]);
        $updated_customer = $stmt->fetch();

        if ($updated_customer['name'] === 'Updated Test Customer' &&
            $updated_customer['email'] === 'updated@test.com' &&
            $updated_customer['phone'] === '555-5678' &&
            $updated_customer['address'] === '456 Updated St') {
            echo 'Customer edit test PASSED';
        } else {
            echo 'Customer edit test FAILED - Data not updated correctly';
        }
    } catch (Exception $e) {
        echo 'Error testing customer edit: ' . $e->getMessage();
    }
} elseif ($test === 'test_delete_customer') {
    try {
        // Get the updated test customer
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE name = ? LIMIT 1');
        $stmt->execute(['Updated Test Customer']);
        $customer = $stmt->fetch();

        if (!$customer) {
            echo 'Updated test customer not found. Run test_edit_customer first.';
            exit;
        }

        $customer_id = $customer['id'];

        // Simulate delete POST data
        $_POST = [
            'delete_customer' => true,
            'customer_id' => $customer_id
        ];

        // Include the customers.php logic for deletion
        include 'customers.php';

        // Check if deletion was successful
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE id = ?');
        $stmt->execute([$customer_id]);
        $deleted_customer = $stmt->fetch();

        if (!$deleted_customer) {
            echo 'Customer delete test PASSED';
        } else {
            echo 'Customer delete test FAILED - Customer still exists';
        }
    } catch (Exception $e) {
        echo 'Error testing customer delete: ' . $e->getMessage();
    }
} elseif ($test === 'test_validation') {
    try {
        // Test empty name validation
        $_POST = [
            'edit_customer' => true,
            'customer_id' => 1,
            'edit_name' => '',
            'edit_email' => 'test@test.com',
            'edit_phone' => '555-1234',
            'edit_address' => '123 Test St'
        ];

        ob_start();
        include 'customers.php';
        $output = ob_get_clean();

        if (strpos($output, 'Customer name is required') !== false) {
            echo 'Empty name validation test PASSED';
        } else {
            echo 'Empty name validation test FAILED';
        }

        // Test invalid email validation
        $_POST = [
            'edit_customer' => true,
            'customer_id' => 1,
            'edit_name' => 'Test Customer',
            'edit_email' => 'invalid-email',
            'edit_phone' => '555-1234',
            'edit_address' => '123 Test St'
        ];

        ob_start();
        include 'customers.php';
        $output = ob_get_clean();

        if (strpos($output, 'Invalid email format') !== false) {
            echo 'Invalid email validation test PASSED';
        } else {
            echo 'Invalid email validation test FAILED';
        }
    } catch (Exception $e) {
        echo 'Error testing validation: ' . $e->getMessage();
    }
} elseif ($test === 'list_customers') {
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM customers');
        $stmt->execute();
        $result = $stmt->fetch();
        echo 'Total customers in database: ' . $result['total'];

        $stmt = $pdo->prepare('SELECT id, name, email, phone, address FROM customers LIMIT 5');
        $stmt->execute();
        $customers = $stmt->fetchAll();

        echo "\n\nRecent customers:\n";
        foreach ($customers as $customer) {
            echo "- ID: {$customer['id']}, Name: {$customer['name']}, Email: {$customer['email']}\n";
        }
    } catch (Exception $e) {
        echo 'Error listing customers: ' . $e->getMessage();
    }
} else {
    echo "Available tests:\n";
    echo "- add_test_customer: Add a test customer for editing\n";
    echo "- test_edit_customer: Test customer editing functionality\n";
    echo "- test_delete_customer: Test customer deletion functionality\n";
    echo "- test_validation: Test form validation\n";
    echo "- list_customers: List current customers in database\n";
}
?>
