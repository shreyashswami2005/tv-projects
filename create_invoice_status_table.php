<?php
// create_invoice_status_table.php - Create invoice status tracking table
// Run this once: visit http://localhost/tv_project/create_invoice_status_table.php in browser
// Then delete this file for security

require __DIR__ . '/config.php';

try {
    // First, add bill_number and status columns to sales table if they don't exist
    $pdo->exec("
        ALTER TABLE sales
        ADD COLUMN IF NOT EXISTS bill_number VARCHAR(50) UNIQUE,
        ADD COLUMN IF NOT EXISTS invoice_status ENUM('generated', 'printed', 'sent', 'paid', 'cancelled') DEFAULT 'generated',
        ADD COLUMN IF NOT EXISTS status_updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        ADD COLUMN IF NOT EXISTS whatsapp_sent TINYINT(1) DEFAULT 0,
        ADD COLUMN IF NOT EXISTS upi_qr_code TEXT
    ");
    echo "Sales table updated with invoice tracking columns.<br>";

    // Create invoice_status_history table for tracking status changes
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS invoice_status_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sale_id INT NOT NULL,
            old_status ENUM('generated', 'printed', 'sent', 'paid', 'cancelled'),
            new_status ENUM('generated', 'printed', 'sent', 'paid', 'cancelled') NOT NULL,
            changed_by INT NOT NULL,
            change_reason TEXT,
            changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
            FOREIGN KEY (changed_by) REFERENCES users(id)
        )
    ");
    echo "Invoice status history table created.<br>";

    // Generate bill numbers for existing sales that don't have them
    $stmt = $pdo->query("SELECT id FROM sales WHERE bill_number IS NULL");
    $sales_without_bill = $stmt->fetchAll();

    foreach ($sales_without_bill as $sale) {
        $bill_number = 'BILL-' . date('Ymd') . '-' . str_pad($sale['id'], 4, '0', STR_PAD_LEFT);
        $pdo->prepare("UPDATE sales SET bill_number = ? WHERE id = ?")
             ->execute([$bill_number, $sale['id']]);
    }

    if (count($sales_without_bill) > 0) {
        echo count($sales_without_bill) . " existing sales updated with bill numbers.<br>";
    }

    echo "<br>Invoice status tracking setup complete!<br>";
    echo "Please delete this file (create_invoice_status_table.php) after setup for security.";

} catch (PDOException $e) {
    echo 'Database setup failed: ' . htmlspecialchars($e->getMessage());
}
?>
