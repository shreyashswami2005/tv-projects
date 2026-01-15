<?php
include "config.php";

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config.php';

$bill_number = $_GET['bill_number'] ?? '';

if (empty($bill_number)) {
    die('Invalid bill number.');
}

try {
    $stmt = $pdo->prepare('
        SELECT s.id, s.quantity, s.total_price, s.sale_date, s.payment_mode, s.credit_amount, s.bill_number,
               i.name as item_name, i.price as item_price, c.name as customer_name, c.credit_balance
        FROM sales s
        JOIN inventory i ON s.inventory_id = i.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.bill_number = ? AND s.user_id = ?
    ');
    $stmt->execute([$bill_number, $_SESSION['user_id']]);
    $sale = $stmt->fetch();

    if (!$sale) {
        die('Bill not found.');
    }
} catch (Exception $e) {
    die('Error loading bill: ' . htmlspecialchars($e->getMessage()));
}

// Generate PDF using TCPDF or simple HTML
// For simplicity, we'll use HTML that can be printed as PDF
header('Content-Type: text/html');
header('Content-Disposition: attachment; filename="' . $bill_number . '.html"');

// Simple HTML Bill
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill - <?php echo htmlspecialchars($bill_number); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .bill-details { margin-bottom: 20px; }
        .bill-details table { width: 100%; border-collapse: collapse; }
        .bill-details th, .bill-details td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .bill-details th { background-color: #f2f2f2; }
        .total { font-weight: bold; font-size: 18px; text-align: right; margin-top: 20px; }
        .footer { margin-top: 40px; text-align: center; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <h1>NEO STAR shop</h1>
        <h2>Sales Invoice</h2>
        <p><strong>Owner Contact:</strong></p>
        <p>Sunil Gurling Swami - 9511769783</p>
        <p>Abhijeet Suryavanshi - 8888335454</p>
        <p><strong>Address:</strong> A/p -vasagade kolhapur, maharashtra</p>
        <p>Bill Number: <?php echo htmlspecialchars($bill_number); ?></p>
        <p>Date: <?php echo date('F j, Y, g:i A', strtotime($sale['sale_date'])); ?></p>
    </div>

    <div class="bill-details">
        <h3>Customer Information</h3>
        <p><strong>Customer Name:</strong> <?php echo htmlspecialchars($sale['customer_name'] ?? 'N/A'); ?></p>
        <p><strong>Payment Mode:</strong> <?php echo ucfirst($sale['payment_mode']); ?></p>
        <?php if ($sale['payment_mode'] === 'credit'): ?>
            <p><strong>Credit Amount:</strong> $<?php echo number_format($sale['credit_amount'], 2); ?></p>
            <p><strong>Current Credit Balance:</strong> $<?php echo number_format($sale['credit_balance'], 2); ?></p>
        <?php endif; ?>

        <h3>Item Details</h3>
        <table>
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Total Price</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php echo htmlspecialchars($sale['item_name']); ?></td>
                    <td>$<?php echo number_format($sale['item_price'], 2); ?></td>
                    <td><?php echo $sale['quantity']; ?></td>
                    <td>$<?php echo number_format($sale['total_price'], 2); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="total">
            <p>Grand Total: $<?php echo number_format($sale['total_price'], 2); ?></p>
        </div>
    </div>

    <div class="footer">
        <p>Thank you for your business!</p>
        <p>Generated on <?php echo date('F j, Y, g:i A'); ?></p>
    </div>
</body>
</html>
<?php
// Note: To generate actual PDF, install TCPDF library and modify this script accordingly.
// For now, this generates an HTML file that can be saved as PDF from the browser.
?>
