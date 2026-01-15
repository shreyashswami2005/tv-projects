<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config.php';

$message = '';
$errors = [];

// Handle quick sale submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_sale'])) {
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

                $message = 'Sale recorded successfully! Bill #' . $bill_number . ' - Sold ' . $quantity . ' x ' . htmlspecialchars($item['name']) . ' to ' . htmlspecialchars($customer_name) . ' for $' . number_format($total_price, 2) . ' (' . ucfirst($payment_mode) . ')';
            }
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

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
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard - TV Shop Manager</title>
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
    /* darker scanlines / static layer (stronger) */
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
      margin:0 auto 0 250px;
      padding:2rem 1rem;
      position:relative;
      z-index:2;
    }
    .nav-sidebar{
      position:fixed;
      left:0;
      top:0;
      width:220px;
      height:100vh;
      background: linear-gradient(180deg, rgba(10,28,36,0.95), rgba(8,20,26,0.9));
      padding:2rem 1rem;
      z-index:3;
      border-right:1px solid rgba(255,255,255,0.1);
      overflow-y:auto;
    }
    .nav-sidebar h2{
      color:#bfefff;
      font-size:1.2rem;
      margin-bottom:2rem;
      text-align:center;
      border-bottom:1px solid rgba(255,255,255,0.1);
      padding-bottom:0.5rem;
    }
    .nav-item{
      margin-bottom:0.5rem;
    }
    .nav-link{
      display:block;
      color:#e6f7ff;
      text-decoration:none;
      padding:0.75rem 1rem;
      border-radius:6px;
      transition: all 0.2s;
      font-weight:500;
    }
    .nav-link:hover, .nav-link.active{
      background: linear-gradient(90deg, rgba(0,192,255,0.2), rgba(0,160,214,0.2));
      color:#bfefff;
    }
    .nav-link.active{
      border-left:3px solid var(--accent);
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
    .search-container{
      position:relative;
      flex:1;
      max-width:400px;
      margin:0 2rem;
    }
    .search-input{
      width:100%;
      padding:0.5rem 2.5rem 0.5rem 1rem;
      border:1px solid rgba(255,255,255,0.08);
      background:rgba(255,255,255,0.02);
      color:#dff7ff;
      border-radius:4px;
      font-size:0.9rem;
    }
    .search-input::placeholder{color:rgba(255,255,255,0.4)}
    .search-icon{
      position:absolute;
      right:0.5rem;
      top:50%;
      transform:translateY(-50%);
      color:#bfefff;
      font-size:1.2rem;
      cursor:pointer;
      pointer-events:none;
    }
    .search-results{
      position:absolute;
      top:100%;
      left:0;
      right:0;
      background: linear-gradient(180deg, rgba(10,28,36,0.95), rgba(8,20,26,0.9));
      border:1px solid rgba(255,255,255,0.1);
      border-radius:4px;
      max-height:200px;
      overflow-y:auto;
      z-index:1000;
      display:none;
    }
    .search-result-item{
      padding:0.5rem 1rem;
      cursor:pointer;
      border-bottom:1px solid rgba(255,255,255,0.05);
      color:#e6f7ff;
    }
    .search-result-item:hover{
      background:rgba(255,255,255,0.05);
    }
    .search-result-item:last-child{
      border-bottom:none;
    }
    .welcome{
      font-size:1.5rem;
      color:#bfefff;
    }
    .logout-btn{
      background:linear-gradient(90deg,var(--accent),#00a2d6);
      color:#012;
      border:none;
      padding:0.5rem 1rem;
      border-radius:4px;
      cursor:pointer;
      font-weight:600;
    }
    .logout-btn:hover{
      opacity:0.9;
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
    .grid{
      display:grid;
      grid-template-columns:repeat(auto-fit,minmax(300px,1fr));
      gap:1.5rem;
    }
    .card{
      background: linear-gradient(180deg, rgba(10,28,36,0.92), rgba(8,20,26,0.9));
      padding:1.5rem;
      border-radius:10px;
      box-shadow:0 8px 30px rgba(0,0,0,0.6), 0 0 40px rgba(0,160,200,0.06) inset;
      border: 1px solid rgba(255,255,255,0.03);
      transition: transform 0.2s;
    }
    .card:hover{
      transform:translateY(-5px);
    }
    .card h3{
      margin-top:0;
      color:#bfefff;
      font-size:1.2rem;
    }
    .card p{
      color:#e6f7ff;
      line-height:1.6;
    }
    .btn{
      display:inline-block;
      background:linear-gradient(90deg,var(--accent),#00a2d6);
      color:#012;
      text-decoration:none;
      padding:0.5rem 1rem;
      border-radius:4px;
      font-weight:600;
      margin-top:1rem;
    }
    .btn:hover{
      opacity:0.9;
    }
    @media (max-width:768px){
      .container{
        margin-left:0;
        padding:1rem 0.5rem;
      }
      .nav-sidebar{
        transform:translateX(-100%);
        transition:transform 0.3s ease;
      }
      .nav-sidebar.open{
        transform:translateX(0);
      }
      .header{
        flex-direction:column;
        gap:1rem;
        text-align:center;
      }
      .grid{
        grid-template-columns:1fr;
      }
      .welcome{
        font-size:1.2rem;
      }
    }
  </style>
</head>
<body>
  <nav class="nav-sidebar">
    <h2>Neo Star Dealer</h2>
    <div class="nav-item">
      <a href="dashboard.php" class="nav-link active">Dashboard</a>
    </div>
    <div class="nav-item">
      <a href="inventory.php" class="nav-link">Inventory</a>
    </div>
    <div class="nav-item">
      <a href="sales.php" class="nav-link">Sales</a>
    </div>
    <div class="nav-item">
      <a href="customers.php" class="nav-link">Customers</a>
    </div>
    <div class="nav-item">
      <a href="reports.php" class="nav-link">Reports</a>
    </div>
    <div class="nav-item">
      <a href="alerts.php" class="nav-link">Alerts</a>
    </div>
    <div class="nav-item">
      <a href="settings.php" class="nav-link">Settings</a>
    </div>
  </nav>
  <div class="container">
    <div class="header">
      <div class="welcome">Welcome, NEO!</div>
      <div class="search-container">
        <input type="text" class="search-input" placeholder="Search TV models, customers, invoices..." id="global-search">
        <span class="search-icon">🔍</span>
        <div class="search-results" id="search-results"></div>
      </div>
      <div style="display:flex; align-items:center; gap:1rem;">
        <div class="profile-circle" id="profile-circle"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
        <div class="profile-dropdown" id="profile-dropdown">
          <h4><?php echo htmlspecialchars($username); ?></h4>
          <p>User ID: <?php echo htmlspecialchars($_SESSION['user_id']); ?></p>
          <p>Role: Administrator</p>
          <a href="settings.php">Settings</a>
          <a href="logout.php">Logout</a>
        </div>
        <form action="logout.php" method="post" style="margin:0;">
          <button type="submit" class="logout-btn">Logout</button>
        </form>
      </div>
    </div>

    <?php if ($message): ?>
      <div style="background:rgba(0,200,100,0.1); border:1px solid rgba(0,200,100,0.3); color:#b3ffb3; padding:0.75rem; border-radius:4px; margin-bottom:1rem;"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <?php foreach ($errors as $error): ?>
        <div style="background:rgba(200,0,0,0.1); border:1px solid rgba(200,0,0,0.3); color:#ffb3b3; padding:0.75rem; border-radius:4px; margin-bottom:1rem;"><?php echo htmlspecialchars($error); ?></div>
      <?php endforeach; ?>
    <?php endif; ?>
    <div class="grid">
      <div class="card">
        <h3>Quick Sale Record</h3>
        <form method="post" style="margin-top:1rem;">
          <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:0.5rem;">
            <select name="inventory_id" required style="flex:1; min-width:150px; padding:0.3rem;">
              <option value="">Select Item</option>
              <?php
              try {
                $stmt = $pdo->query('SELECT id, name, stock_quantity, price FROM inventory WHERE stock_quantity > 0 ORDER BY name');
                $inventory_items = $stmt->fetchAll();
                foreach ($inventory_items as $item): ?>
                  <option value="<?php echo $item['id']; ?>">
                    <?php echo htmlspecialchars($item['name']); ?> (Stock: <?php echo $item['stock_quantity']; ?>) - $<?php echo number_format($item['price'], 2); ?>
                  </option>
                <?php endforeach;
              } catch (Exception $e) { echo '<option disabled>Error loading inventory</option>'; }
              ?>
            </select>
            <input type="number" name="quantity" min="1" required placeholder="Qty" style="width:60px; padding:0.3rem;">
            <input type="text" name="customer_name" required placeholder="Customer Name" style="flex:1; min-width:120px; padding:0.3rem;">
            <select name="payment_mode" required style="width:80px; padding:0.3rem;">
              <option value="cash">Cash</option>
              <option value="upi">UPI</option>
              <option value="card">Card</option>
              <option value="credit">Credit</option>
            </select>
            <input type="number" name="credit_amount" min="0" step="0.01" placeholder="Credit $" style="width:80px; padding:0.3rem; display:none;" id="credit_amt">
          </div>
          <button type="submit" name="quick_sale" class="btn" style="width:100%;">Record Sale & Generate Bill</button>
        </form>
        <script>
          document.querySelector('select[name="payment_mode"]').addEventListener('change', function() {
            const creditAmt = document.getElementById('credit_amt');
            if (this.value === 'credit') {
              creditAmt.style.display = 'block';
              creditAmt.required = true;
            } else {
              creditAmt.style.display = 'none';
              creditAmt.required = false;
            }
          });
        </script>
      </div>
      <div class="card">
        <h3>Inventory Management</h3>
        <p>Manage your TV inventory, add new items, update stock levels, and track products.</p>
        <a href="inventory.php" class="btn">Go to Inventory</a>
      </div>
      <div class="card">
        <h3>Sales Tracking</h3>
        <p>View sales reports, track transactions, and analyze performance metrics.</p>
        <a href="sales.php" class="btn">View Sales</a>
      </div>
      <div class="card">
        <h3>Customer Management</h3>
        <p>Manage customer information, view purchase history, and handle inquiries.</p>
        <a href="customers.php" class="btn">Manage Customers</a>
      </div>
      <div class="card">
        <h3>Reports & Analytics</h3>
        <p>Generate detailed reports on sales, inventory, and customer data.</p>
        <a href="reports.php" class="btn">View Reports</a>
      </div>
      <div class="card">
        <h3>Settings</h3>
        <p>Configure shop settings, user preferences, and system options.</p>
        <a href="settings.php" class="btn">Open Settings</a>
      </div>
      <div class="card">
        <h3>📱 WhatsApp Invoice Sharing</h3>
        <p>Share recent invoices with customers via WhatsApp for quick payment reminders.</p>
        <div style="max-height:200px; overflow-y:auto; margin-bottom:1rem;">
          <?php
          try {
            $stmt = $pdo->prepare('
              SELECT s.id, s.bill_number, s.total_price, s.sale_date, c.name as customer_name, c.phone
              FROM sales s
              JOIN customers c ON s.customer_id = c.id
              WHERE s.user_id = ?
              ORDER BY s.sale_date DESC
              LIMIT 5
            ');
            $stmt->execute([$_SESSION['user_id']]);
            $recent_sales = $stmt->fetchAll();

            if (empty($recent_sales)) {
              echo '<p style="color:#888; font-style:italic;">No recent invoices found</p>';
            } else {
              foreach ($recent_sales as $sale) {
                $whatsapp_url = '';
                if (!empty($sale['phone'])) {
                  $message = urlencode("Hi {$sale['customer_name']}, here's your invoice #{$sale['bill_number']} for \${$sale['total_price']}. Please make the payment at your earliest convenience. - Neo Star Dealer");
                  $whatsapp_url = "https://wa.me/{$sale['phone']}?text={$message}";
                }
                echo '<div style="padding:0.5rem; border-bottom:1px solid rgba(255,255,255,0.1);">';
                echo '<strong>' . htmlspecialchars($sale['bill_number']) . '</strong> - ' . htmlspecialchars($sale['customer_name']) . '<br>';
                echo '<small>$' . number_format($sale['total_price'], 2) . ' - ' . date('M d, Y', strtotime($sale['sale_date'])) . '</small>';
                if (!empty($whatsapp_url)) {
                  echo ' <a href="' . $whatsapp_url . '" target="_blank" style="color:#25d366; text-decoration:none; font-size:0.9rem;">📱 Share</a>';
                } else {
                  echo ' <span style="color:#888; font-size:0.9rem;">(No phone)</span>';
                }
                echo '</div>';
              }
            }
          } catch (Exception $e) {
            echo '<p style="color:#ff6b6b;">Error loading invoices</p>';
          }
          ?>
        </div>
        <a href="invoices.php" class="btn">View All Invoices</a>
      </div>
      <div class="card">
        <h3>Alerts & Notifications</h3>
        <p>Check for low stock alerts, upcoming tasks, and system notifications.</p>
        <a href="alerts.php" class="btn">View Alerts</a>
      </div>
      <div class="card">
        <h3>🤖 NEO AI Assistant</h3>
        <div id="chat-container" style="max-height:300px; overflow-y:auto; margin-bottom:1rem; padding:0.5rem; background:rgba(0,0,0,0.2); border-radius:4px;">
          <div class="chat-message ai" style="margin-bottom:0.5rem; padding:0.5rem; background:rgba(0,192,255,0.1); border-radius:4px; color:#e6f7ff;">
            <strong>NEO AI:</strong> Hello! I'm NEO AI, your shop assistant. How can I help you today? Try asking about inventory, sales, or customers.
          </div>
        </div>
        <div style="display:flex; gap:0.5rem;">
          <input type="text" id="chat-input" placeholder="Ask NEO AI..." style="flex:1; padding:0.5rem; border:1px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.02); color:#e6f7ff; border-radius:4px;">
          <button id="send-btn" class="btn" style="padding:0.5rem 1rem;">Send</button>
        </div>
      </div>
    </div>
  </div>

  <footer style="text-align:center;padding:2rem;color:#888;font-size:0.9rem;margin-top:3rem;border-top:1px solid rgba(255,255,255,0.1);">
    <p>Developed by Shreyash Sandeep Swami<br>
    Ap/Vasagade, Maharashtra, India<br>
    Contact: 9146351394</p>
  </footer>

  <script>
    // Smart Search Functionality
    const searchInput = document.getElementById('global-search');
    const searchResults = document.getElementById('search-results');
    let searchTimeout;

    searchInput.addEventListener('input', function() {
      const query = this.value.trim();
      clearTimeout(searchTimeout);

      if (query.length < 2) {
        searchResults.style.display = 'none';
        return;
      }

      searchTimeout = setTimeout(() => {
        performSearch(query);
      }, 300);
    });

    searchInput.addEventListener('focus', function() {
      if (this.value.trim().length >= 2) {
        performSearch(this.value.trim());
      }
    });

    // Close search results when clicking outside
    document.addEventListener('click', function(e) {
      if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
        searchResults.style.display = 'none';
      }
    });

    // Handle keyboard navigation
    searchInput.addEventListener('keydown', function(e) {
      const items = searchResults.querySelectorAll('.search-result-item');
      let activeIndex = -1;

      // Find currently active item
      items.forEach((item, index) => {
        if (item.classList.contains('active')) {
          activeIndex = index;
        }
      });

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (activeIndex < items.length - 1) {
          if (activeIndex >= 0) items[activeIndex].classList.remove('active');
          items[activeIndex + 1].classList.add('active');
        }
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (activeIndex > 0) {
          items[activeIndex].classList.remove('active');
          items[activeIndex - 1].classList.add('active');
        }
      } else if (e.key === 'Enter') {
        e.preventDefault();
        if (activeIndex >= 0) {
          items[activeIndex].click();
        }
      } else if (e.key === 'Escape') {
        searchResults.style.display = 'none';
        searchInput.blur();
      }
    });

    async function performSearch(query) {
      try {
        const response = await fetch('search_api.php?q=' + encodeURIComponent(query));
        const results = await response.json();

        displaySearchResults(results, query);
      } catch (error) {
        console.error('Search error:', error);
        searchResults.innerHTML = '<div class="search-result-item">Search temporarily unavailable</div>';
        searchResults.style.display = 'block';
      }
    }

    function displaySearchResults(results, query) {
      if (!results || (results.inventory.length === 0 && results.customers.length === 0 && results.sales.length === 0)) {
        searchResults.innerHTML = '<div class="search-result-item">No results found for "' + query + '"</div>';
        searchResults.style.display = 'block';
        return;
      }

      let html = '';

      // TV Models/Inventory
      if (results.inventory && results.inventory.length > 0) {
        html += '<div style="padding:0.5rem 1rem; background:rgba(255,255,255,0.05); font-weight:600; font-size:0.9rem;">📺 TV Models</div>';
        results.inventory.forEach(item => {
          html += '<div class="search-result-item" onclick="navigateTo(\'inventory.php?highlight=' + item.id + '\')">';
          html += '<strong>' + item.name + '</strong> - $' + item.price + ' (Stock: ' + item.stock_quantity + ')';
          html += '</div>';
        });
      }

      // Customers
      if (results.customers && results.customers.length > 0) {
        html += '<div style="padding:0.5rem 1rem; background:rgba(255,255,255,0.05); font-weight:600; font-size:0.9rem;">👥 Customers</div>';
        results.customers.forEach(customer => {
          html += '<div class="search-result-item" onclick="navigateTo(\'customers.php?highlight=' + customer.id + '\')">';
          html += '<strong>' + customer.name + '</strong>';
          if (customer.email) html += ' - ' + customer.email;
          if (customer.phone) html += ' - ' + customer.phone;
          html += '</div>';
        });
      }

      // Invoices/Sales
      if (results.sales && results.sales.length > 0) {
        html += '<div style="padding:0.5rem 1rem; background:rgba(255,255,255,0.05); font-weight:600; font-size:0.9rem;">🧾 Invoices</div>';
        results.sales.forEach(sale => {
          html += '<div class="search-result-item" onclick="navigateTo(\'sales.php?highlight=' + sale.id + '\')">';
          html += '<strong>' + sale.bill_number + '</strong> - ' + sale.customer_name + ' - $' + sale.total_price;
          html += ' <small>(' + new Date(sale.sale_date).toLocaleDateString() + ')</small>';
          html += '</div>';
        });
      }

      searchResults.innerHTML = html;
      searchResults.style.display = 'block';
    }

    function navigateTo(url) {
      window.location.href = url;
    }

    // Add keyboard shortcut (Ctrl+K)
    document.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        searchInput.focus();
        searchInput.select();
      }
    });

    // Profile dropdown functionality
    const profileCircle = document.getElementById('profile-circle');
    const profileDropdown = document.getElementById('profile-dropdown');

    profileCircle.addEventListener('click', function(e) {
      e.stopPropagation();
      profileDropdown.classList.toggle('show');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!profileCircle.contains(e.target) && !profileDropdown.contains(e.target)) {
        profileDropdown.classList.remove('show');
      }
    });

    // NEO AI Chatbot Functionality
    const chatContainer = document.getElementById('chat-container');
    const chatInput = document.getElementById('chat-input');
    const sendBtn = document.getElementById('send-btn');

    function addMessage(message, isUser = false) {
      const messageDiv = document.createElement('div');
      messageDiv.className = `chat-message ${isUser ? 'user' : 'ai'}`;
      messageDiv.style.cssText = `
        margin-bottom: 0.5rem;
        padding: 0.5rem;
        border-radius: 4px;
        color: #e6f7ff;
        ${isUser ? 'background: rgba(0,160,200,0.1); text-align: right;' : 'background: rgba(0,192,255,0.1);'}
        white-space: pre-line;
      `;
      // Convert \n to <br> for proper line breaks and escape HTML
      const formattedMessage = message.replace(/\n/g, '<br>');
      messageDiv.innerHTML = `<strong>${isUser ? 'You:' : 'NEO AI:'}</strong> ${formattedMessage}`;
      chatContainer.appendChild(messageDiv);
      chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    async function getChatbotResponse(message) {
      try {
        const response = await fetch('chatbot_api.php?q=' + encodeURIComponent(message));
        const data = await response.json();

        if (data.error) {
          return 'Sorry, I encountered an error. Please try again.';
        }

        return data.response;
      } catch (error) {
        console.error('Chatbot error:', error);
        return 'Sorry, I\'m having trouble connecting right now. Please try again later.';
      }
    }

    async function sendMessage() {
      const message = chatInput.value.trim();
      if (message === '') return;

      addMessage(message, true);
      chatInput.value = '';

      // Show typing indicator
      const typingDiv = document.createElement('div');
      typingDiv.className = 'chat-message ai';
      typingDiv.style.cssText = `
        margin-bottom: 0.5rem;
        padding: 0.5rem;
        border-radius: 4px;
        color: #e6f7ff;
        background: rgba(0,192,255,0.1);
        font-style: italic;
      `;
      typingDiv.innerHTML = '<strong>NEO AI:</strong> <em>Typing...</em>';
      chatContainer.appendChild(typingDiv);
      chatContainer.scrollTop = chatContainer.scrollHeight;

      try {
        const response = await getChatbotResponse(message);

        // Remove typing indicator
        chatContainer.removeChild(typingDiv);

        addMessage(response);
      } catch (error) {
        // Remove typing indicator
        chatContainer.removeChild(typingDiv);
        addMessage('Sorry, I\'m having trouble responding right now. Please try again.');
      }
    }

    sendBtn.addEventListener('click', sendMessage);
    chatInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        sendMessage();
      }
    });
  </script>
</body>
</html>
