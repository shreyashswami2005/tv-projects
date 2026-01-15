<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config.php';

// Get date range (default to last 30 days)
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Sales summary
$sales_summary = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_sales,
            SUM(total_price) as total_revenue,
            AVG(total_price) as avg_sale,
            MAX(total_price) as max_sale,
            MIN(total_price) as min_sale
        FROM sales
        WHERE user_id = ? AND DATE(sale_date) BETWEEN ? AND ?
    ");
    $stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
    $sales_summary = $stmt->fetch();
} catch (Exception $e) {
    $sales_summary = ['total_sales' => 0, 'total_revenue' => 0, 'avg_sale' => 0, 'max_sale' => 0, 'min_sale' => 0];
}

// Top products
$top_products = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            i.name,
            SUM(s.quantity) as total_quantity,
            SUM(s.total_price) as total_revenue,
            COUNT(s.id) as sale_count
        FROM sales s
        JOIN inventory i ON s.inventory_id = i.id
        WHERE s.user_id = ? AND DATE(s.sale_date) BETWEEN ? AND ?
        GROUP BY i.id, i.name
        ORDER BY total_revenue DESC
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
    $top_products = $stmt->fetchAll();
} catch (Exception $e) {
    $top_products = [];
}

// Inventory status
$inventory_status = [];
try {
    $stmt = $pdo->query("
        SELECT
            COUNT(*) as total_items,
            SUM(stock_quantity) as total_stock,
            SUM(stock_quantity * price) as total_value,
            SUM(CASE WHEN stock_quantity <= 5 THEN 1 ELSE 0 END) as low_stock_items
        FROM inventory
    ");
    $inventory_status = $stmt->fetch();
} catch (Exception $e) {
    $inventory_status = ['total_items' => 0, 'total_stock' => 0, 'total_value' => 0, 'low_stock_items' => 0];
}

// Low stock alerts
$low_stock_alerts = [];
try {
    $stmt = $pdo->query("
        SELECT name, stock_quantity, price
        FROM inventory
        WHERE stock_quantity <= 5
        ORDER BY stock_quantity ASC
        LIMIT 10
    ");
    $low_stock_alerts = $stmt->fetchAll();
} catch (Exception $e) {
    $low_stock_alerts = [];
}

// Top customers
$top_customers = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            c.name,
            COUNT(s.id) as purchase_count,
            SUM(s.total_price) as total_spent,
            MAX(s.sale_date) as last_purchase
        FROM customers c
        LEFT JOIN sales s ON c.id = s.customer_id
        WHERE DATE(s.sale_date) BETWEEN ? AND ?
        GROUP BY c.id, c.name
        HAVING purchase_count > 0
        ORDER BY total_spent DESC
        LIMIT 10
    ");
    $stmt->execute([$start_date, $end_date]);
    $top_customers = $stmt->fetchAll();
} catch (Exception $e) {
    $top_customers = [];
}

// Recent activity
$recent_activity = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            'sale' as type,
            CONCAT('Sold ', s.quantity, ' x ', i.name, ' to ', COALESCE(c.name, 'Unknown')) as description,
            s.total_price as amount,
            s.sale_date as date
        FROM sales s
        JOIN inventory i ON s.inventory_id = i.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.user_id = ?
        UNION ALL
        SELECT
            'inventory' as type,
            CONCAT('Added ', name, ' to inventory') as description,
            price as amount,
            created_at as date
        FROM inventory
        ORDER BY date DESC
        LIMIT 20
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_activity = $stmt->fetchAll();
} catch (Exception $e) {
    $recent_activity = [];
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
  <title>Reports & Analytics - TV Shop Manager</title>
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
      max-width:1400px;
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
    .filters{
      display:flex;
      gap:1rem;
      align-items:center;
      flex-wrap:wrap;
    }
    .filters label{
      color:#e6f7ff;
      font-weight:600;
    }
    .filters input{
      padding:0.5rem;
      border:1px solid rgba(255,255,255,0.08);
      background:rgba(255,255,255,0.02);
      color:#dff7ff;
      border-radius:4px;
    }
    .btn{
      background:linear-gradient(90deg,var(--accent),#00a2d6);
      color:#012;
      border:none;
      padding:0.5rem 1rem;
      border-radius:4px;
      cursor:pointer;
      font-weight:600;
    }
    .btn:hover{
      opacity:0.9;
    }
    .grid{
      display:grid;
      grid-template-columns:repeat(auto-fit,minmax(400px,1fr));
      gap:1.5rem;
      margin-bottom:2rem;
    }
    .card{
      background: linear-gradient(180deg, rgba(10,28,36,0.92), rgba(8,20,26,0.9));
      padding:1.5rem;
      border-radius:10px;
      box-shadow:0 8px 30px rgba(0,0,0,0.6), 0 0 40px rgba(0,160,200,0.06) inset;
      border: 1px solid rgba(255,255,255,0.03);
    }
    .card h3{
      margin-top:0;
      color:#bfefff;
      font-size:1.2rem;
      border-bottom:1px solid rgba(255,255,255,0.1);
      padding-bottom:0.5rem;
    }
    .metric{
      display:flex;
      justify-content:space-between;
      align-items:center;
      padding:0.75rem 0;
      border-bottom:1px solid rgba(255,255,255,0.05);
    }
    .metric:last-child{
      border-bottom:none;
    }
    .metric-label{
      color:#e6f7ff;
    }
    .metric-value{
      font-weight:700;
      color:#bfefff;
      font-size:1.1rem;
    }
    .alert{
      background:rgba(200,100,0,0.1);
      border:1px solid rgba(200,100,0,0.3);
      color:#ffcc80;
      padding:0.75rem;
      border-radius:4px;
      margin-bottom:1rem;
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
    .activity-item{
      padding:0.5rem 0;
      border-bottom:1px solid rgba(255,255,255,0.05);
      display:flex;
      justify-content:space-between;
      align-items:flex-start;
    }
    .activity-item:last-child{
      border-bottom:none;
    }
    .activity-desc{
      flex:1;
      color:#e6f7ff;
    }
    .activity-meta{
      font-size:0.9rem;
      color:#888;
      text-align:right;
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
      .filters{
        justify-content:center;
      }
      .grid{
        grid-template-columns:1fr;
      }
      .activity-item{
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
      <h1 style="margin:0;color:#bfefff;">Reports & Analytics</h1>
      <div style="display:flex; align-items:center; gap:1rem;">
        <form method="get" class="filters">
          <label>From:</label>
          <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
          <label>To:</label>
          <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
          <button type="submit" class="btn">Update</button>
        </form>
        <div class="profile-circle" onclick="toggleProfileDropdown()"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
        <div class="profile-dropdown" id="profileDropdown">
          <h4><?php echo htmlspecialchars($username); ?></h4>
          <p>Logged in</p>
          <a href="customers.php">Customers</a>
          <a href="settings.php">Settings</a>
          <a href="logout.php">Logout</a>
        </div>
      </div>
    </div>

    <div class="grid">
      <div class="card">
        <h3>Sales Summary</h3>
        <div class="metric">
          <span class="metric-label">Total Sales</span>
          <span class="metric-value"><?php echo number_format($sales_summary['total_sales']); ?></span>
        </div>
        <div class="metric">
          <span class="metric-label">Total Revenue</span>
          <span class="metric-value">$<?php echo number_format($sales_summary['total_revenue'], 2); ?></span>
        </div>
        <div class="metric">
          <span class="metric-label">Average Sale</span>
          <span class="metric-value">$<?php echo number_format($sales_summary['avg_sale'], 2); ?></span>
        </div>
        <div class="metric">
          <span class="metric-label">Highest Sale</span>
          <span class="metric-value">$<?php echo number_format($sales_summary['max_sale'], 2); ?></span>
        </div>
        <div class="metric">
          <span class="metric-label">Lowest Sale</span>
          <span class="metric-value">$<?php echo $sales_summary['min_sale'] ? number_format($sales_summary['min_sale'], 2) : 'N/A'; ?></span>
        </div>
      </div>

      <div class="card">
        <h3>Inventory Status</h3>
        <div class="metric">
          <span class="metric-label">Total Items</span>
          <span class="metric-value"><?php echo number_format($inventory_status['total_items']); ?></span>
        </div>
        <div class="metric">
          <span class="metric-label">Total Stock</span>
          <span class="metric-value"><?php echo number_format($inventory_status['total_stock']); ?></span>
        </div>
        <div class="metric">
          <span class="metric-label">Inventory Value</span>
          <span class="metric-value">$<?php echo number_format($inventory_status['total_value'], 2); ?></span>
        </div>
        <div class="metric">
          <span class="metric-label">Low Stock Items</span>
          <span class="metric-value"><?php echo number_format($inventory_status['low_stock_items']); ?></span>
        </div>
      </div>

      <div class="card">
        <h3>Top Products</h3>
        <?php if (empty($top_products)): ?>
          <div class="no-data">No sales data available for the selected period.</div>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>Product</th>
                <th>Units Sold</th>
                <th>Revenue</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($top_products as $product): ?>
                <tr>
                  <td><?php echo htmlspecialchars($product['name']); ?></td>
                  <td><?php echo number_format($product['total_quantity']); ?></td>
                  <td>$<?php echo number_format($product['total_revenue'], 2); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

      <div class="card">
        <h3>Top Customers</h3>
        <?php if (empty($top_customers)): ?>
          <div class="no-data">No customer data available for the selected period.</div>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>Customer</th>
                <th>Purchases</th>
                <th>Total Spent</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($top_customers as $customer): ?>
                <tr>
                  <td><?php echo htmlspecialchars($customer['name']); ?></td>
                  <td><?php echo number_format($customer['purchase_count']); ?></td>
                  <td>$<?php echo number_format($customer['total_spent'], 2); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($low_stock_alerts)): ?>
      <div class="card">
        <h3>Low Stock Alerts</h3>
        <div class="alert">
          <strong>Warning:</strong> The following items have low stock (5 or fewer units remaining).
        </div>
        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Current Stock</th>
              <th>Price</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($low_stock_alerts as $item): ?>
              <tr>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo $item['stock_quantity']; ?></td>
                <td>$<?php echo number_format($item['price'], 2); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <div class="card">
      <h3>Recent Activity</h3>
      <?php if (empty($recent_activity)): ?>
        <div class="no-data">No recent activity found.</div>
      <?php else: ?>
        <div>
          <?php foreach ($recent_activity as $activity): ?>
            <div class="activity-item">
              <div class="activity-desc"><?php echo htmlspecialchars($activity['description']); ?></div>
              <div class="activity-meta">
                <?php echo date('M j, Y g:i A', strtotime($activity['date'])); ?>
                <?php if ($activity['amount']): ?>
                  <br>$<?php echo number_format($activity['amount'], 2); ?>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <script>
    function toggleProfileDropdown() {
      const dropdown = document.getElementById('profileDropdown');
      dropdown.classList.toggle('show');
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
      const profileCircle = document.querySelector('.profile-circle');
      const dropdown = document.getElementById('profileDropdown');
      if (!profileCircle.contains(event.target) && !dropdown.contains(event.target)) {
        dropdown.classList.remove('show');
      }
    });
  </script>
</body>
</html>
