<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require __DIR__ . '/config.php';

header('Content-Type: application/json');

if (!isset($_GET['customer_id']) || !is_numeric($_GET['customer_id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid customer ID']);
    exit;
}

$customer_id = (int)$_GET['customer_id'];

try {
    $stmt = $pdo->prepare('
        SELECT payment_date, amount, notes
        FROM payments
        WHERE customer_id = ?
        ORDER BY payment_date DESC
    ');
    $stmt->execute([$customer_id]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'payments' => $payments
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . htmlspecialchars($e->getMessage())
    ]);
}
?>
