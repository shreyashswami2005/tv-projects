<?php
include "config.php";

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config.php';

$message = '';
$errors = [];

try {
    $stmt = $pdo->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user_details = $stmt->fetch();
    if (!$user_details) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    $username = $user_details['username'];
} catch (Exception $e) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle new sale submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sale'])) {
    $inventory_id = (int)$_POST['inventory_id'];
    $quantity = (int)$_POST['quantity'];
    $customer_name = trim($_POST['customer_name'] ?? '');
    $payment_mode = $_POST['payment_mode'] ?? 'cash';
    $credit_amount = (float)($_POST['credit_amount'] ?? 0);

    if ($inventory_id <= 0) {
        $errors[] = 'Please select a valid inventory item.';
    }
    if ($quantity <= 0) {
        $errors[] = 'Quantity must be greater than 0.';
    }
    if (empty($customer_name)) {
        $errors[] = 'Customer name is required.';
    }
    if ($payment_mode === 'credit' && $credit_amount <= 0) {
        $errors[] = 'Credit amount must be greater than 0 for credit payments.';
    }

    if (empty($errors)) {
        try {
            // Check stock availability
            $stmt = $pdo->prepare('SELECT name, stock_quantity, price FROM inventory WHERE id = ?');
            $stmt->execute([$inventory_id]);
            $item = $stmt->fetch();

            if (!$item) {
                $errors[] = 'Inventory item not found.';
            } elseif ($item['stock_quantity'] < $quantity) {
                $errors[] = 'Insufficient stock. Available: ' . $item['stock_quantity'];
            } else {
                // Check if customer exists, create if not
                $stmt = $pdo->prepare('SELECT id, credit_balance FROM customers WHERE name = ? LIMIT 1');
                $stmt->execute([$customer_name]);
                $customer = $stmt->fetch();

                if (!$customer) {
                    $ins = $pdo->prepare('INSERT INTO customers (name, credit_balance) VALUES (?, 0)');
                    $ins->execute([$customer_name]);
                    $customer_id = $pdo->lastInsertId();
                    $current_credit = 0;
                } else {
                    $customer_id = $customer['id'];
                    $current_credit = $customer['credit_balance'];
                }

                // Calculate total price
                $total_price = $item['price'] * $quantity;

                // Generate bill number
                $bill_number = 'BILL-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

                // Record the sale
                $ins = $pdo->prepare('INSERT INTO sales (user_id, customer_id, inventory_id, quantity, total_price, payment_mode, credit_amount, bill_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([$_SESSION['user_id'], $customer_id, $inventory_id, $quantity, $total_price, $payment_mode, $credit_amount, $bill_number]);

                // Update inventory stock
                $upd = $pdo->prepare('UPDATE inventory SET stock_quantity = stock_quantity - ? WHERE id = ?');
                $upd->execute([$quantity, $inventory_id]);

                // Update customer credit balance if credit payment
                if ($payment_mode === 'credit') {
                    $new_credit_balance = $current_credit + $credit_amount;
                    $upd = $pdo->prepare('UPDATE customers SET credit_balance = ? WHERE id = ?');
                    $upd->execute([$new_credit_balance, $customer_id]);
                }

                $message = 'Sale recorded successfully! Bill #' . $bill_number . ' - Sold ' . $quantity . ' x ' . htmlspecialchars($item['name']) . ' to ' . htmlspecialchars($customer_name) . ' for ₹' . number_format($total_price, 2) . ' (' . ucfirst($payment_mode) . ')';
            }
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

// Fetch inventory items for dropdown
$inventory_items = [];
try {
    $stmt = $pdo->query('SELECT id, name, stock_quantity, price FROM inventory WHERE stock_quantity > 0 ORDER BY name');
    $inventory_items = $stmt->fetchAll();
} catch (Exception $e) {
    $errors[] = 'Error loading inventory.';
}

// Pagination
$items_per_page = 50;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Fetch sales history
$sales_history = [];
$total_revenue = 0;
try {
    // Get total count for pagination
    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM sales WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $total_items = $stmt->fetch()['total'];
    $total_pages = ceil($total_items / $items_per_page);

    $stmt = $pdo->prepare('
        SELECT s.id, s.quantity, s.total_price, s.sale_date, s.payment_mode, s.credit_amount, s.bill_number,
               i.name as item_name, i.price as item_price, c.name as customer_name
        FROM sales s
        JOIN inventory i ON s.inventory_id = i.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.user_id = ?
        ORDER BY s.sale_date DESC
        LIMIT ' . $items_per_page . ' OFFSET ' . $offset
    );
    $stmt->execute([$_SESSION['user_id']]);
    $sales_history = $stmt->fetchAll();

    // Calculate total revenue
    $stmt = $pdo->prepare('SELECT SUM(total_price) as total FROM sales WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    $total_revenue = $result['total'] ?? 0;
} catch (Exception $e) {
    $errors[] = 'Error loading sales history.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sales Tracking - TV Shop Manager</title>
  <style>
    :root{--bg:#071023;--card:#071b23;--accent:#00c0ff}
    html,body{height:100%}
    body{
      font-family:Arial,Helvetica,sans-serif;
      margin:0;
      min-height:100vh;
      background:
        radial-gradient(ellipse at 20% 10%, rgba(0, 200, 77, 0.02), transparent 18%),
        linear-gradient(180deg,#0b2c36 0%, #072a1b 100%);
      padding:1rem;
      color:#e6f7ff;
      background-attachment: fixed;
      overflow:auto;
    }
    body::before{
      content:'';
      position:fixed;
      inset:0;
      z-index:0;
      pointer-events:none;
      background-image:
        repeating-linear-gradient(transparent, rgba(0,0,0,0.10) 2px, transparent 4px),
        repeating-linear-gradient(to bottom, rgba(0,0,0,0.14) 0, rgba(0,0,0,0.14) 1px, transparent 3px),
        radial-gradient(circle at 50% 10%, rgba(0,0,0,0.12), transparent 25%);
      mix-blend-mode:multiply;
      opacity:0.98;
      animation:tv-flicker 3.6s infinite;
      transform: translateZ(0);
      transition: opacity 200ms linear;
    }
    @keyframes tv-flicker {
      0%{opacity:0.99;filter:brightness(1)}
      20%{opacity:0.7;filter:brightness(0.9) contrast(1.08)}
      40%{opacity:0.45;filter:brightness(0.7) contrast(1.1)}
      60%{opacity:0.55;filter:brightness(0.8) contrast(1.05)}
      80%{opacity:0.75;filter:brightness(0.9) contrast(1.02)}
      100%{opacity:0.99;filter:brightness(1)}
    }
    .container{
      max-width:1200px;
      margin:0 auto;
      padding:2rem 1rem;
      position:relative;
      z-index:2;
    }
    .header{
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:2rem;
      background: linear-gradient(180deg, rgba(10,28,36,0.92), rgba(8,20,26,0.9));
      padding:1.5rem;
      border-radius:10px;
      box-shadow:0 8px 30px rgba(0,0,0,0.6), 0 0 40px rgba(0,160,200,0.06) inset;
      border: 1px solid rgba(255,255,255,0.03);
    }
    .back-btn{
      background:linear-gradient(90deg,var(--accent),#00a2d6);
      color:#012;
      text-decoration:none;
      padding:0.5rem 1rem;
      border-radius:4px;
      font-weight:600;
    }
    .back-btn:hover{
      opacity:0.9;
    }
    .card{
      background: linear-gradient(180deg, rgba(10,28,36,0.92), rgba(8,20,26,0.9));
      padding:1.5rem;
      border-radius:10px;
      box-shadow:0 8px 30px rgba(0,0,0,0.6), 0 0 40px rgba(0,160,200,0.06) inset;
      border: 1px solid rgba(255,255,255,0.03);
      margin-bottom:2rem;
    }
    .card h3{
      margin-top:0;
      color:#bfefff;
      font-size:1.2rem;
    }
    .form-row{
      display:flex;
      gap:1rem;
      margin-bottom:1rem;
      flex-wrap:wrap;
    }
    .form-group{
      flex:1;
      min-width:200px;
    }
    .form-group label{
      display:block;
      color:#e6f7ff;
      margin-bottom:0.5rem;
      font-weight:600;
    }
    input[type="text"],input[type="number"],select{
      width:100%;
      padding:0.5rem;
      border:1px solid rgba(255,255,255,0.08);
      background:rgba(255,255,255,0.02);
      color:#dff7ff;
      border-radius:4px;
    }
    input::placeholder{color:rgba(255,255,255,0.4)}
    .btn{
      background:linear-gradient(90deg,var(--accent),#00a2d6);
      color:#012;
      border:none;
      padding:0.6rem 1.2rem;
      border-radius:4px;
      cursor:pointer;
      font-weight:600;
      margin-top:1rem;
    }
    .btn:hover{
      opacity:0.9;
    }
    .message{
      padding:0.75rem;
      border-radius:4px;
      margin-bottom:1rem;
    }
    .success{
      background:rgba(0,200,100,0.1);
      border:1px solid rgba(0,200,100,0.3);
      color:#b3ffb3;
    }
    .error{
      background:rgba(200,0,0,0.1);
      border:1px solid rgba(200,0,0,0.3);
      color:#ffb3b3;
    }
    .stats{
      display:grid;
      grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
      gap:1rem;
      margin-bottom:2rem;
    }
    .stat-card{
      background: linear-gradient(180deg, rgba(10,28,36,0.92), rgba(8,20,26,0.9));
      padding:1rem;
      border-radius:8px;
      text-align:center;
      border: 1px solid rgba(255,255,255,0.03);
    }
    .stat-value{
      font-size:1.5rem;
      font-weight:700;
      color:#bfefff;
    }
    .stat-label{
      color:#e6f7ff;
      font-size:0.9rem;
    }
    table{
      width:100%;
      border-collapse:collapse;
      margin-top:1rem;
    }
    th,td{
      padding:0.75rem;
      text-align:left;
      border-bottom:1px solid rgba(255,255,255,0.1);
    }
    th{
      background:rgba(255,255,255,0.05);
      color:#bfefff;
      font-weight:600;
    }
    td{
      color:#e6f7ff;
    }
    .no-data{
      text-align:center;
      color:#888;
      padding:2rem;
    }
    .profile-circle{
      width:40px;
      height:40px;
      border-radius:50%;
      background:linear-gradient(135deg,var(--accent),#00a2d6);
      color:#012;
      display:flex;
      align-items:center;
      justify-content:center;
      font-weight:700;
      font-size:1.2rem;
      cursor:pointer;
      position:relative;
      border:2px solid rgba(255,255,255,0.1);
    }
    .profile-circle:hover{
      opacity:0.9;
    }
    .profile-dropdown{
      position:absolute;
      top:100%;
      right:0;
      background: linear-gradient(180deg, rgba(10,28,36,0.95), rgba(8,20,26,0.9));
      border-radius:8px;
      padding:1rem;
      box-shadow:0 4px 20px rgba(0,0,0,0.8);
      border:1px solid rgba(255,255,255,0.1);
      min-width:200px;
      z-index:100;
      display:none;
    }
    .profile-dropdown.show{
      display:block;
    }
    .profile-dropdown h4{
      margin:0 0 0.5rem 0;
      color:#bfefff;
      font-size:1rem;
    }
    .profile-dropdown p{
      margin:0.25rem 0;
      color:#e6f7ff;
      font-size:0.9rem;
    }
    .profile-dropdown a{
      display:block;
      color:#bfefff;
      text-decoration:none;
      padding:0.5rem 0;
      border-radius:4px;
      transition:background 0.2s;
    }
    .profile-dropdown a:hover{
      background:rgba(255,255,255,0.1);
    }
    @media (max-width:768px){
      .header{
        flex-direction:column;
        gap:1rem;
        text-align:center;
      }
      .form-row{
        flex-direction:column;
      }
      .stats{
        grid-template-columns:1fr;
      }
      table{
        font-size:0.9rem;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
      <h1 style="margin:0;color:#bfefff;">Sales Tracking</h1>
      <div class="profile-circle" onclick="toggleProfileDropdown()">
        <?php echo strtoupper(substr($username, 0, 1)); ?>
        <div class="profile-dropdown">
          <h4><?php echo htmlspecialchars($username); ?></h4>
          <p>Logged in</p>
          <a href="settings.php">Settings</a>
          <a href="logout.php">Logout</a>
        </div>
      </div>
    </div>

    <?php if ($message): ?>
      <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <?php foreach ($errors as $error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
      <?php endforeach; ?>
    <?php endif; ?>

    <div class="stats">
      <div class="stat-card">
        <div class="stat-value"><?php echo $total_items; ?></div>
        <div class="stat-label">Total Sales</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">₹<?php echo number_format($total_revenue, 2); ?></div>
        <div class="stat-label">Total Revenue</div>
      </div>
    </div>

    <div class="card">
      <h3>Record New Sale</h3>
      <form method="post">
        <div class="form-row">
          <div class="form-group">
            <label for="inventory_id">Select TV Item</label>
            <select name="inventory_id" id="inventory_id" required>
              <option value="">Choose an item...</option>
              <?php foreach ($inventory_items as $item): ?>
                <option value="<?php echo $item['id']; ?>">
                  <?php echo htmlspecialchars($item['name']); ?> (Stock: <?php echo $item['stock_quantity']; ?>) - ₹<?php echo number_format($item['price'], 2); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="quantity">Quantity</label>
            <input type="number" name="quantity" id="quantity" min="1" required placeholder="Enter quantity">
          </div>
          <div class="form-group">
            <label for="customer_name">Customer Name</label>
            <input type="text" name="customer_name" id="customer_name" required placeholder="Enter customer name">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="payment_mode">Payment Mode</label>
            <select name="payment_mode" id="payment_mode" required>
              <option value="cash">Cash</option>
              <option value="upi">UPI</option>
              <option value="card">Card</option>
              <option value="credit">Credit</option>
            </select>
          </div>
          <div class="form-group" id="credit_amount_group" style="display:none;">
            <label for="credit_amount">Credit Amount (₹)</label>
            <input type="number" name="credit_amount" id="credit_amount" min="0" step="0.01" placeholder="Enter credit amount">
          </div>
        </div>
        <button type="submit" name="add_sale" class="btn">Record Sale & Generate Bill</button>
      </form>
    </div>

    <script>
      document.getElementById('payment_mode').addEventListener('change', function() {
        const creditGroup = document.getElementById('credit_amount_group');
        if (this.value === 'credit') {
          creditGroup.style.display = 'block';
          document.getElementById('credit_amount').required = true;
        } else {
          creditGroup.style.display = 'none';
          document.getElementById('credit_amount').required = false;
        }
      });

      function toggleProfileDropdown() {
        const dropdown = document.querySelector('.profile-dropdown');
        dropdown.classList.toggle('show');
      }

      document.addEventListener('click', function(event) {
        const profileCircle = document.querySelector('.profile-circle');
        const dropdown = document.querySelector('.profile-dropdown');
        if (!profileCircle.contains(event.target)) {
          dropdown.classList.remove('show');
        }
      });
    </script>

    <div class="card">
      <h3>Sales History</h3>
      <?php if (empty($sales_history)): ?>
        <div class="no-data">No sales recorded yet. Add your first sale above!</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Date</th>
              <th>Customer</th>
              <th>Item</th>
              <th>Quantity</th>
              <th>Payment Mode</th>
              <th>Total Price</th>
              <th>Bill</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($sales_history as $sale): ?>
              <tr data-id="<?php echo $sale['id']; ?>">
                <td><?php echo date('M j, Y g:i A', strtotime($sale['sale_date'])); ?></td>
                <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($sale['item_name']); ?></td>
                <td><?php echo $sale['quantity']; ?></td>
                <td><?php echo ucfirst($sale['payment_mode']); ?><?php if ($sale['payment_mode'] === 'credit'): ?> (₹<?php echo number_format($sale['credit_amount'], 2); ?>)<?php endif; ?></td>
                <td>₹<?php echo number_format($sale['total_price'], 2); ?></td>
                <td><a href="generate_bill.php?bill_number=<?php echo urlencode($sale['bill_number']); ?>" class="btn" style="padding:0.3rem 0.6rem;font-size:0.8rem;">Download PDF</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
          <div style="display:flex;justify-content:center;margin-top:2rem;">
            <?php if ($current_page > 1): ?>
              <a href="?page=<?php echo $current_page - 1; ?>" class="btn" style="margin-right:0.5rem;">Previous</a>
            <?php endif; ?>
            <span style="color:#e6f7ff;margin:0 1rem;">Page <?php echo $current_page; ?> of <?php echo $total_pages; ?></span>
            <?php if ($current_page < $total_pages): ?>
              <a href="?page=<?php echo $current_page + 1; ?>" class="btn">Next</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
