<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require __DIR__ . '/config.php';

header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');
if (empty($query) || strlen($query) < 2) {
    echo json_encode(['inventory' => [], 'customers' => [], 'sales' => []]);
    exit;
}

$results = [
    'inventory' => [],
    'customers' => [],
    'sales' => []
];

try {
    // Search inventory (TV models)
    $stmt = $pdo->prepare("
        SELECT id, name, price, stock_quantity
        FROM inventory
        WHERE name LIKE ? OR description LIKE ?
        ORDER BY name
        LIMIT 5
    ");
    $searchTerm = '%' . $query . '%';
    $stmt->execute([$searchTerm, $searchTerm]);
    $results['inventory'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Search customers
    $stmt = $pdo->prepare("
        SELECT id, name, email, phone
        FROM customers
        WHERE name LIKE ? OR email LIKE ? OR phone LIKE ?
        ORDER BY name
        LIMIT 5
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $results['customers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Search sales (invoices)
    $stmt = $pdo->prepare("
        SELECT s.id, s.bill_number, s.total_price, s.sale_date,
               c.name as customer_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.bill_number LIKE ? OR c.name LIKE ?
        ORDER BY s.sale_date DESC
        LIMIT 5
    ");
    $stmt->execute([$searchTerm, $searchTerm]);
    $results['sales'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log('Search API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Search temporarily unavailable']);
    exit;
}

echo json_encode($results);
?>
