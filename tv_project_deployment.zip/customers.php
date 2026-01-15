<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config.php';

$message = '';
$errors = [];

// Handle customer edit submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_customer'])) {
    $customer_id = (int)$_POST['customer_id'];
    $name = trim($_POST['edit_name']);
    $email = trim($_POST['edit_email']);
    $phone = trim($_POST['edit_phone']);
    $address = trim($_POST['edit_address']);

    if (empty($name)) {
        $errors[] = 'Customer name is required.';
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }

    if (empty($errors)) {
        try {
            $upd = $pdo->prepare('UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?');
            $upd->execute([$name, $email, $phone, $address, $customer_id]);
            $message = 'Customer updated successfully!';
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

// Handle customer deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer'])) {
    $customer_id = (int)$_POST['customer_id'];
    try {
        $del = $pdo->prepare('DELETE FROM customers WHERE id = ?');
        $del->execute([$customer_id]);
        $message = 'Customer deleted successfully!';
    } catch (Exception $e) {
        $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
    }
}

// Handle new customer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_customer'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if (empty($name)) {
        $errors[] = 'Customer name is required.';
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }

    if (empty($errors)) {
        try {
            // Check if customer already exists
            $stmt = $pdo->prepare('SELECT id FROM customers WHERE name = ? LIMIT 1');
            $stmt->execute([$name]);
            if ($stmt->fetch()) {
                $errors[] = 'A customer with this name already exists.';
            } else {
                $ins = $pdo->prepare('INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)');
                $ins->execute([$name, $email, $phone, $address]);
                $message = 'Customer added successfully!';
            }
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

// Handle payment recording
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $customer_id = (int)$_POST['customer_id'];
    $amount = (float)$_POST['amount'];
    $notes = trim($_POST['notes'] ?? '');

    if ($amount <= 0) {
        $errors[] = 'Payment amount must be greater than 0.';
    }

    if (empty($errors)) {
        try {
            // Record the payment
            $ins = $pdo->prepare('INSERT INTO payments (customer_id, amount, notes) VALUES (?, ?, ?)');
            $ins->execute([$customer_id, $amount, $notes]);

            // Update customer credit balance (subtract payment)
            $upd = $pdo->prepare('UPDATE customers SET credit_balance = credit_balance - ? WHERE id = ?');
            $upd->execute([$amount, $customer_id]);

            $message = 'Payment recorded successfully! Amount: ₹' . number_format($amount, 2);
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

// Pagination
$items_per_page = 20;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Get current user details
$user_details = [];
try {
    $stmt = $pdo->prepare('SELECT username FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user_details = $stmt->fetch();
} catch (Exception $e) {
    // Ignore error for now
}

// Fetch customers with purchase history
$customers = [];
try {
    // Get total count for pagination
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM customers');
    $total_items = $stmt->fetch()['total'];
    $total_pages = ceil($total_items / $items_per_page);

    $stmt = $pdo->prepare('
        SELECT c.id, c.name, c.email, c.phone, c.address, c.created_at, c.credit_balance,
               COUNT(s.id) as total_purchases,
               COALESCE(SUM(s.total_price), 0) as total_billed,
               COALESCE(SUM(CASE WHEN s.payment_mode != "credit" THEN s.total_price ELSE 0 END), 0) as total_paid,
               MAX(s.sale_date) as last_purchase
        FROM customers c
        LEFT JOIN sales s ON c.id = s.customer_id
        GROUP BY c.id, c.name, c.email, c.phone, c.address, c.created_at, c.credit_balance
        ORDER BY c.created_at DESC
        LIMIT ' . $items_per_page . ' OFFSET ' . $offset
    );
    $stmt->execute();
    $customers = $stmt->fetchAll();
} catch (Exception $e) {
    $errors[] = 'Error loading customers: ' . htmlspecialchars($e->getMessage());
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Customer Management - TV Shop Manager</title>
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
      position:relative;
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
    input[type="text"],input[type="email"],textarea{
      width:100%;
      padding:0.5rem;
      border:1px solid rgba(255,255,255,0.08);
      background:rgba(255,255,255,0.02);
      color:#dff7ff;
      border-radius:4px;
    }
    input::placeholder,textarea::placeholder{color:rgba(255,255,255,0.4)}
    textarea{
      resize:vertical;
      min-height:60px;
    }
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
    .btn-small{
      padding:0.3rem 0.6rem;
      font-size:0.8rem;
      margin:0 0.2rem;
    }
    .btn-edit{
      background:linear-gradient(90deg,#ffa500,#ff8c00);
    }
    .btn-delete{
      background:linear-gradient(90deg,#ff4444,#cc0000);
    }
    .message{
      padding:0.75rem;
      border-radius:4px;
      margin-bottom:1rem;
    }
    .modal{
      display:none;
      position:fixed;
      z-index:1000;
      left:0;
      top:0;
      width:100%;
      height:100%;
      background-color:rgba(0,0,0,0.5);
    }
    .modal-content{
      background: linear-gradient(180deg, rgba(10,28,36,0.95), rgba(8,20,26,0.9));
      margin:10% auto;
      padding:2rem;
      border-radius:10px;
      width:90%;
      max-width:500px;
      border: 1px solid rgba(255,255,255,0.1);
    }
    .close{
      color:#aaa;
      float:right;
      font-size:28px;
      font-weight:bold;
      cursor:pointer;
    }
    .close:hover{
      color:#fff;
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
      grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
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
    .customer-details{
      margin-top:0.5rem;
      font-size:0.9rem;
      color:#888;
    }
    .purchase-history{
      margin-top:1rem;
      padding:1rem;
      background:rgba(255,255,255,0.02);
      border-radius:6px;
    }
    .purchase-history h4{
      margin:0 0 0.5rem 0;
      color:#bfefff;
      font-size:1rem;
    }
    .purchase-item{
      display:flex;
      justify-content:space-between;
      padding:0.25rem 0;
      border-bottom:1px solid rgba(255,255,255,0.05);
    }
    .purchase-item:last-child{
      border-bottom:none;
    }
    .no-data{
      text-align:center;
      color:#888;
      padding:2rem;
    }
    .search-container{
      margin-bottom:1rem;
      display:flex;
      gap:0.5rem;
      align-items:center;
    }
    .search-input{
      flex:1;
      padding:0.5rem;
      border:1px solid rgba(255,255,255,0.08);
      background:rgba(255,255,255,0.02);
      color:#dff7ff;
      border-radius:4px;
    }
    .search-input::placeholder{color:rgba(255,255,255,0.4)}
    .highlight{
      background-color:#00c0ff;
      color:#012;
      font-weight:bold;
    }
    .status-badge{
      padding:0.25rem 0.5rem;
      border-radius:4px;
      font-size:0.8rem;
      font-weight:600;
      text-transform:uppercase;
    }
    .status-paid{
      background-color:#4CAF50;
      color:#fff;
    }
    .status-pending{
      background-color:#FF9800;
      color:#fff;
    }
    .status-overdue{
      background-color:#F44336;
      color:#fff;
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
        grid-template-columns:repeat(2,1fr);
      }
      table{
        font-size:0.9rem;
      }
      .purchase-item{
        flex-direction:column;
        gap:0.25rem;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
      <h1 style="margin:0;color:#bfefff;">Customer Management</h1>
      <div class="profile-circle" onclick="toggleProfileDropdown()">
        <?php echo strtoupper(substr($user_details['username'], 0, 1)); ?>
      </div>
      <div class="profile-dropdown" id="profileDropdown">
        <h4><?php echo htmlspecialchars($user_details['username']); ?></h4>
        <p>User ID: <?php echo $_SESSION['user_id']; ?></p>
        <a href="settings.php">Settings</a>
        <a href="logout.php">Logout</a>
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
        <div class="stat-label">Total Customers</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">
          <?php
          $total_billed = 0;
          foreach ($customers as $customer) {
            $total_billed += $customer['total_billed'];
          }
          echo '₹' . number_format($total_billed, 2);
          ?>
        </div>
        <div class="stat-label">Total Revenue</div>
      </div>
    </div>

    <div class="card">
      <h3>Add New Customer</h3>
      <form method="post">
        <div class="form-row">
          <div class="form-group">
            <label for="name">Customer Name *</label>
            <input type="text" name="name" id="name" required placeholder="Enter customer name">
          </div>
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" placeholder="customer@example.com">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" name="phone" id="phone" placeholder="Phone number">
          </div>
          <div class="form-group">
            <label for="address">Address</label>
            <textarea name="address" id="address" placeholder="Customer address"></textarea>
          </div>
        </div>
        <button type="submit" name="add_customer" class="btn">Add Customer</button>
      </form>
    </div>

    <div class="card">
      <h3>Customer List</h3>
      <div class="search-container">
        <input type="text" id="customerSearch" class="search-input" placeholder="Search customers...">
      </div>
      <?php if (empty($customers)): ?>
        <div class="no-data">No customers added yet. Add your first customer above!</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Name</th>
              <th>Contact</th>
              <th>Purchases</th>
              <th>Total Billed</th>
              <th>Paid</th>
              <th>Pending</th>
              <th>Status</th>
              <th>Last Purchase</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($customers as $customer): ?>
              <?php
              $total_billed = $customer['total_billed'];
              $total_paid = $customer['total_paid'];
              $pending_amount = $total_billed - $total_paid + $customer['credit_balance'];

              // Determine payment status
              if ($pending_amount <= 0) {
                $status = 'Paid';
                $status_class = 'status-paid';
              } elseif ($pending_amount > 0 && $pending_amount < 1000) {
                $status = 'Pending';
                $status_class = 'status-pending';
              } else {
                $status = 'Overdue';
                $status_class = 'status-overdue';
              }
              ?>
              <tr data-id="<?php echo $customer['id']; ?>">
                <td>
                  <strong><?php echo htmlspecialchars($customer['name']); ?></strong>
                  <?php if ($customer['address']): ?>
                    <div class="customer-details"><?php echo htmlspecialchars($customer['address']); ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($customer['email']): ?>
                    <div><?php echo htmlspecialchars($customer['email']); ?></div>
                  <?php endif; ?>
                  <?php if ($customer['phone']): ?>
                    <div><?php echo htmlspecialchars($customer['phone']); ?></div>
                  <?php endif; ?>
                </td>
                <td><?php echo $customer['total_purchases']; ?> purchases</td>
                <td>₹<?php echo number_format($total_billed, 2); ?></td>
                <td>₹<?php echo number_format($total_paid, 2); ?></td>
                <td>₹<?php echo number_format(max(0, $pending_amount), 2); ?></td>
                <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status; ?></span></td>
                <td>
                  <?php echo $customer['last_purchase'] ? date('M j, Y', strtotime($customer['last_purchase'])) : 'Never'; ?>
                </td>
                <td>
                  <button type="button" class="btn btn-small btn-edit" onclick="openEditModal(<?php echo $customer['id']; ?>, '<?php echo addslashes(htmlspecialchars($customer['name'])); ?>', '<?php echo addslashes(htmlspecialchars($customer['email'])); ?>', '<?php echo addslashes(htmlspecialchars($customer['phone'])); ?>', '<?php echo addslashes(htmlspecialchars($customer['address'])); ?>')">Edit</button>
                  <button type="button" class="btn btn-small" style="background:linear-gradient(90deg,#28a745,#20c997);" onclick="openFinanceModal(<?php echo $customer['id']; ?>, '<?php echo addslashes(htmlspecialchars($customer['name'])); ?>', '<?php echo number_format($total_billed, 2, '.', ''); ?>', '<?php echo number_format($total_paid, 2, '.', ''); ?>', '<?php echo number_format($customer['credit_balance'], 2, '.', ''); ?>')">Finance</button>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this customer?')">
                    <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                    <button type="submit" name="delete_customer" class="btn btn-small btn-delete">Delete</button>
                  </form>
                </td>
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

  <!-- Edit Customer Modal -->
  <div id="editModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeEditModal()">&times;</span>
      <h3 style="margin-top:0;color:#bfefff;">Edit Customer</h3>
      <form method="post">
        <input type="hidden" name="customer_id" id="edit_customer_id">
        <div class="form-row">
          <div class="form-group">
            <label for="edit_name">Customer Name *</label>
            <input type="text" name="edit_name" id="edit_name" required placeholder="Enter customer name">
          </div>
          <div class="form-group">
            <label for="edit_email">Email</label>
            <input type="email" name="edit_email" id="edit_email" placeholder="customer@example.com">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="edit_phone">Phone</label>
            <input type="text" name="edit_phone" id="edit_phone" placeholder="Phone number">
          </div>
          <div class="form-group">
            <label for="edit_address">Address</label>
            <textarea name="edit_address" id="edit_address" placeholder="Customer address"></textarea>
          </div>
        </div>
        <button type="submit" name="edit_customer" class="btn">Update Customer</button>
        <button type="button" class="btn" onclick="closeEditModal()" style="margin-left:1rem;background:linear-gradient(90deg,#666,#999);">Cancel</button>
      </form>
    </div>
  </div>

  <!-- Finance Modal -->
  <div id="financeModal" class="modal">
    <div class="modal-content" style="max-width:800px;">
      <span class="close" onclick="closeFinanceModal()">&times;</span>
      <h3 style="margin-top:0;color:#bfefff;">Finance Control - <span id="finance_customer_name"></span></h3>

      <!-- Financial Summary -->
      <div class="card" style="margin-bottom:1rem;padding:1rem;">
        <h4 style="margin:0 0 1rem 0;color:#bfefff;">Financial Summary</h4>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:1rem;">
          <div class="stat-card">
            <div class="stat-value">₹<span id="total_billed">0.00</span></div>
            <div class="stat-label">Total Billed</div>
          </div>
          <div class="stat-card">
            <div class="stat-value">₹<span id="total_paid">0.00</span></div>
            <div class="stat-label">Total Paid</div>
          </div>
          <div class="stat-card">
            <div class="stat-value">₹<span id="credit_balance">0.00</span></div>
            <div class="stat-label">Credit Balance</div>
          </div>
          <div class="stat-card">
            <div class="stat-value">₹<span id="pending_amount">0.00</span></div>
            <div class="stat-label">Pending</div>
          </div>
        </div>
      </div>

      <!-- Record Payment Form -->
      <div class="card" style="margin-bottom:1rem;padding:1rem;">
        <h4 style="margin:0 0 1rem 0;color:#bfefff;">Record Payment</h4>
        <form id="paymentForm">
          <input type="hidden" id="payment_customer_id" name="customer_id">
          <div class="form-row">
            <div class="form-group">
              <label for="payment_amount">Payment Amount (₹) *</label>
              <input type="number" id="payment_amount" name="amount" min="0.01" step="0.01" required placeholder="Enter payment amount">
            </div>
            <div class="form-group">
              <label for="payment_notes">Notes</label>
              <textarea id="payment_notes" name="notes" placeholder="Optional payment notes"></textarea>
            </div>
          </div>
          <button type="submit" class="btn">Record Payment</button>
        </form>
      </div>

      <!-- Payment History -->
      <div class="card" style="padding:1rem;">
        <h4 style="margin:0 0 1rem 0;color:#bfefff;">Payment History</h4>
        <div id="payment_history">
          <div class="no-data">Loading payment history...</div>
        </div>
      </div>
    </div>
  </div>

  <script>
    function openEditModal(id, name, email, phone, address) {
      document.getElementById('edit_customer_id').value = id;
      document.getElementById('edit_name').value = name;
      document.getElementById('edit_email').value = email;
      document.getElementById('edit_phone').value = phone;
      document.getElementById('edit_address').value = address;
      document.getElementById('editModal').style.display = 'block';
    }

    function closeEditModal() {
      document.getElementById('editModal').style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
      var modal = document.getElementById('editModal');
      if (event.target == modal) {
        modal.style.display = 'none';
      }
    }

    // Search functionality
    document.getElementById('customerSearch').addEventListener('input', function() {
      const searchTerm = this.value.toLowerCase();
      const rows = document.querySelectorAll('tbody tr');

      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const matches = text.includes(searchTerm);

        if (matches) {
          row.style.display = '';
          // Highlight matching text
          highlightText(row, searchTerm);
        } else {
          row.style.display = 'none';
          // Remove highlights
          removeHighlights(row);
        }
      });
    });

    function highlightText(row, searchTerm) {
      if (!searchTerm) return;

      const cells = row.querySelectorAll('td');
      cells.forEach(cell => {
        const text = cell.textContent;
        const regex = new RegExp(`(${searchTerm})`, 'gi');
        const highlighted = text.replace(regex, '<span class="highlight">$1</span>');
        cell.innerHTML = highlighted;
      });
    }

    function removeHighlights(row) {
      const cells = row.querySelectorAll('td');
      cells.forEach(cell => {
        cell.innerHTML = cell.textContent;
      });
    }

    // Finance modal functions
    function openFinanceModal(customerId, customerName, totalBilled, totalPaid, creditBalance) {
      document.getElementById('finance_customer_name').textContent = customerName;
      document.getElementById('payment_customer_id').value = customerId;
      document.getElementById('total_billed').textContent = parseFloat(totalBilled).toFixed(2);
      document.getElementById('total_paid').textContent = parseFloat(totalPaid).toFixed(2);
      document.getElementById('credit_balance').textContent = parseFloat(creditBalance).toFixed(2);
      const pending = parseFloat(totalBilled) - parseFloat(totalPaid) + parseFloat(creditBalance);
      document.getElementById('pending_amount').textContent = Math.max(0, pending).toFixed(2);

      // Load payment history
      loadPaymentHistory(customerId);

      document.getElementById('financeModal').style.display = 'block';
    }

    function closeFinanceModal() {
      document.getElementById('financeModal').style.display = 'none';
      // Reset form
      document.getElementById('paymentForm').reset();
    }

    function loadPaymentHistory(customerId) {
      const historyDiv = document.getElementById('payment_history');
      historyDiv.innerHTML = '<div class="no-data">Loading payment history...</div>';

      // Use fetch to get payment history
      fetch('get_payment_history.php?customer_id=' + customerId)
        .then(response => response.json())
        .then(data => {
          if (data.success && data.payments.length > 0) {
            let html = '<table style="width:100%;border-collapse:collapse;">';
            html += '<thead><tr><th style="padding:0.5rem;text-align:left;border-bottom:1px solid rgba(255,255,255,0.1);color:#bfefff;">Date</th><th style="padding:0.5rem;text-align:left;border-bottom:1px solid rgba(255,255,255,0.1);color:#bfefff;">Amount</th><th style="padding:0.5rem;text-align:left;border-bottom:1px solid rgba(255,255,255,0.1);color:#bfefff;">Notes</th></tr></thead>';
            html += '<tbody>';
            data.payments.forEach(payment => {
              html += `<tr>
                <td style="padding:0.5rem;border-bottom:1px solid rgba(255,255,255,0.05);color:#e6f7ff;">${payment.payment_date}</td>
                <td style="padding:0.5rem;border-bottom:1px solid rgba(255,255,255,0.05);color:#e6f7ff;">₹${parseFloat(payment.amount).toFixed(2)}</td>
                <td style="padding:0.5rem;border-bottom:1px solid rgba(255,255,255,0.05);color:#e6f7ff;">${payment.notes || '-'}</td>
              </tr>`;
            });
            html += '</tbody></table>';
            historyDiv.innerHTML = html;
          } else {
            historyDiv.innerHTML = '<div class="no-data">No payment history found.</div>';
          }
        })
        .catch(error => {
          console.error('Error loading payment history:', error);
          historyDiv.innerHTML = '<div class="no-data">Error loading payment history.</div>';
        });
    }

    // Handle payment form submission
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
      e.preventDefault();

      const formData = new FormData(this);
      formData.append('record_payment', '1');

      fetch('customers.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.text())
      .then(data => {
        // Check if payment was recorded successfully
        if (data.includes('Payment recorded successfully')) {
          alert('Payment recorded successfully!');
          // Reload the page to update the customer list
          location.reload();
        } else {
          alert('Error recording payment. Please try again.');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Error recording payment. Please try again.');
      });
    });

    // Profile dropdown toggle
    function toggleProfileDropdown() {
      const dropdown = document.getElementById('profileDropdown');
      dropdown.classList.toggle('show');
    }

    // Close dropdown when clicking outside
    window.onclick = function(event) {
      var editModal = document.getElementById('editModal');
      var financeModal = document.getElementById('financeModal');
      var profileDropdown = document.getElementById('profileDropdown');
      var profileCircle = document.querySelector('.profile-circle');

      if (event.target == editModal) {
        editModal.style.display = 'none';
      }
      if (event.target == financeModal) {
        closeFinanceModal();
      }
      if (!profileCircle.contains(event.target) && !profileDropdown.contains(event.target)) {
        profileDropdown.classList.remove('show');
      }
    }
  </script>
</body>
</html>
