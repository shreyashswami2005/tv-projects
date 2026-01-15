<?php
include "config.php";
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $sale_id = $_POST['sale_id'] ?? 0;
    $action = $_POST['action'];

    try {
        switch ($action) {
            case 'mark_printed':
                $pdo->prepare("UPDATE sales SET invoice_status = 'printed', status_updated_at = NOW() WHERE id = ? AND user_id = ?")
                     ->execute([$sale_id, $_SESSION['user_id']]);
                $message = "Invoice marked as printed.";
                break;

            case 'mark_sent':
                $pdo->prepare("UPDATE sales SET invoice_status = 'sent', whatsapp_sent = 1, status_updated_at = NOW() WHERE id = ? AND user_id = ?")
                     ->execute([$sale_id, $_SESSION['user_id']]);
                $message = "Invoice marked as sent via WhatsApp.";
                break;

            case 'mark_paid':
                $pdo->prepare("UPDATE sales SET invoice_status = 'paid', status_updated_at = NOW() WHERE id = ? AND user_id = ?")
                     ->execute([$sale_id, $_SESSION['user_id']]);
                $message = "Invoice marked as paid.";
                break;

            case 'cancel':
                $pdo->prepare("UPDATE sales SET invoice_status = 'cancelled', status_updated_at = NOW() WHERE id = ? AND user_id = ?")
                     ->execute([$sale_id, $_SESSION['user_id']]);
                $message = "Invoice cancelled.";
                break;
        }
    } catch (Exception $e) {
        $error = "Error updating invoice: " . $e->getMessage();
    }
}

// Get all invoices with status
try {
    $stmt = $pdo->prepare("
        SELECT s.id, s.bill_number, s.total_price, s.sale_date, s.invoice_status, s.status_updated_at,
               s.whatsapp_sent, s.quantity, i.name as item_name, c.name as customer_name,
               c.phone as customer_phone
        FROM sales s
        JOIN inventory i ON s.inventory_id = i.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.user_id = ?
        ORDER BY s.sale_date DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $invoices = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Error loading invoices: " . $e->getMessage();
    $invoices = [];
}

// Status badge colors
$status_colors = [
    'generated' => 'bg-yellow-100 text-yellow-800',
    'printed' => 'bg-blue-100 text-blue-800',
    'sent' => 'bg-green-100 text-green-800',
    'paid' => 'bg-purple-100 text-purple-800',
    'cancelled' => 'bg-red-100 text-red-800'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Management - TV Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen">
        <!-- Navigation -->
        <nav class="bg-blue-600 text-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex justify-between h-16">
                    <div class="flex items-center">
                        <h1 class="text-xl font-bold">NEO STAR Shop - Invoice Management</h1>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="dashboard.php" class="hover:bg-blue-700 px-3 py-2 rounded">Dashboard</a>
                        <a href="sales.php" class="hover:bg-blue-700 px-3 py-2 rounded">Sales</a>
                        <a href="customers.php" class="hover:bg-blue-700 px-3 py-2 rounded">Customers</a>
                        <a href="inventory.php" class="hover:bg-blue-700 px-3 py-2 rounded">Inventory</a>
                        <a href="logout.php" class="hover:bg-blue-700 px-3 py-2 rounded">Logout</a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="max-w-7xl mx-auto py-6 px-4">
            <!-- Messages -->
            <?php if ($message): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Invoice List -->
            <div class="bg-white shadow-md rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-2xl font-bold text-gray-800">Invoice Lifecycle Management</h2>
                    <p class="text-gray-600 mt-1">Track and manage all your invoices</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bill Number</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Item</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($invoices as $invoice): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($invoice['bill_number'] ?? 'N/A'); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <?php echo htmlspecialchars($invoice['customer_name'] ?? 'Walk-in'); ?>
                                    </div>
                                    <?php if ($invoice['customer_phone']): ?>
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($invoice['customer_phone']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <?php echo htmlspecialchars($invoice['item_name']); ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        Qty: <?php echo $invoice['quantity']; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    $<?php echo number_format($invoice['total_price'], 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($invoice['sale_date'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo $status_colors[$invoice['invoice_status']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                        <?php echo ucfirst($invoice['invoice_status']); ?>
                                    </span>
                                    <?php if ($invoice['whatsapp_sent']): ?>
                                        <i class="fas fa-check-circle text-green-500 ml-1" title="Sent via WhatsApp"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <!-- Print Invoice -->
                                    <a href="generate_bill.php?bill_number=<?php echo urlencode($invoice['bill_number']); ?>"
                                       target="_blank"
                                       onclick="updateStatus(<?php echo $invoice['id']; ?>, 'mark_printed')"
                                       class="text-blue-600 hover:text-blue-900">
                                        <i class="fas fa-print"></i> Print
                                    </a>

                                    <!-- WhatsApp Share -->
                                    <?php if ($invoice['customer_phone'] && $invoice['invoice_status'] !== 'cancelled'): ?>
                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $invoice['customer_phone']); ?>?text=<?php echo urlencode('Here is your invoice: ' . $invoice['bill_number'] . ' - $' . number_format($invoice['total_price'], 2)); ?>"
                                           target="_blank"
                                           onclick="updateStatus(<?php echo $invoice['id']; ?>, 'mark_sent')"
                                           class="text-green-600 hover:text-green-900">
                                            <i class="fab fa-whatsapp"></i> WhatsApp
                                        </a>
                                    <?php endif; ?>

                                    <!-- Resend Invoice -->
                                    <?php if ($invoice['invoice_status'] !== 'cancelled' && $invoice['customer_phone']): ?>
                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $invoice['customer_phone']); ?>?text=<?php echo urlencode('Here is your updated invoice: ' . $invoice['bill_number'] . ' - $' . number_format($invoice['total_price'], 2)); ?>"
                                           target="_blank"
                                           class="text-orange-600 hover:text-orange-900">
                                            <i class="fas fa-share"></i> Resend
                                        </a>
                                    <?php endif; ?>

                                    <!-- Edit Before Payment -->
                                    <?php if ($invoice['invoice_status'] !== 'paid' && $invoice['invoice_status'] !== 'cancelled'): ?>
                                        <a href="edit_sale.php?sale_id=<?php echo $invoice['id']; ?>"
                                           class="text-indigo-600 hover:text-indigo-900">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    <?php endif; ?>

                                    <!-- Mark as Paid -->
                                    <?php if ($invoice['invoice_status'] !== 'paid' && $invoice['invoice_status'] !== 'cancelled'): ?>
                                        <button onclick="updateStatus(<?php echo $invoice['id']; ?>, 'mark_paid')"
                                                class="text-purple-600 hover:text-purple-900">
                                            <i class="fas fa-check"></i> Mark Paid
                                        </button>
                                    <?php endif; ?>

                                    <!-- Cancel -->
                                    <?php if ($invoice['invoice_status'] !== 'paid' && $invoice['invoice_status'] !== 'cancelled'): ?>
                                        <button onclick="updateStatus(<?php echo $invoice['id']; ?>, 'cancel')"
                                                class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-times"></i> Cancel
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (empty($invoices)): ?>
                    <div class="px-6 py-12 text-center">
                        <i class="fas fa-file-invoice-dollar text-6xl text-gray-300 mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">No invoices found</h3>
                        <p class="text-gray-500">Start by recording sales to generate invoices.</p>
                        <a href="sales.php" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                            Record New Sale
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function updateStatus(saleId, action) {
            if (confirm('Are you sure you want to ' + action.replace('_', ' ') + ' this invoice?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="sale_id" value="${saleId}">
                    <input type="hidden" name="action" value="${action}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
