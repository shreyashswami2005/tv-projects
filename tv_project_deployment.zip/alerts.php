<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config.php';

// Fetch low stock alerts
$low_stock_alerts = [];
try {
    $stmt = $pdo->query('SELECT id, name, stock_quantity FROM inventory WHERE stock_quantity < 5 ORDER BY stock_quantity ASC');
    $low_stock_alerts = $stmt->fetchAll();
} catch (Exception $e) {
    $errors[] = 'Error loading low stock alerts.';
}

// Fetch recent activities (last 10 sales)
$recent_activities = [];
try {
    $stmt = $pdo->prepare('
        SELECT s.id, s.quantity, s.total_price, s.sale_date,
               i.name as item_name, c.name as customer_name
        FROM sales s
        JOIN inventory i ON s.inventory_id = i.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.user_id = ?
        ORDER BY s.sale_date DESC
        LIMIT 10
    ');
    $stmt->execute([$_SESSION['user_id']]);
    $recent_activities = $stmt->fetchAll();
} catch (Exception $e) {
    $errors[] = 'Error loading recent activities.';
}

// System notifications (placeholder for now)
$system_notifications = [
    ['type' => 'info', 'message' => 'Welcome to the Alerts & Notifications page!', 'date' => date('Y-m-d H:i:s')],
    ['type' => 'warning', 'message' => 'Remember to check inventory levels regularly.', 'date' => date('Y-m-d H:i:s')],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Alerts & Notifications - TV Shop Manager</title>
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
      border-bottom:1px solid rgba(255,255,255,0.1);
      padding-bottom:0.5rem;
    }
    .alert-item{
      padding:0.75rem;
      border-radius:6px;
      margin-bottom:0.5rem;
      border-left:4px solid;
    }
    .alert-low-stock{
      background:rgba(200,100,0,0.1);
      border-left-color:#ff8800;
      color:#ffcc88;
    }
    .alert-activity{
      background:rgba(0,150,200,0.1);
      border-left-color:#00aaff;
      color:#88ddff;
    }
    .alert-system{
      background:rgba(100,200,0,0.1);
      border-left-color:#88ff00;
      color:#ccff88;
    }
    .alert-system.warning{
      background:rgba(200,150,0,0.1);
      border-left-color:#ffaa00;
      color:#ffdd88;
    }
    .alert-system.info{
      background:rgba(0,150,200,0.1);
      border-left-color:#00aaff;
      color:#88ddff;
    }
    .alert-date{
      font-size:0.8rem;
      color:#888;
      margin-top:0.25rem;
    }
    .no-alerts{
      text-align:center;
      color:#888;
      padding:2rem;
    }
    @media (max-width:768px){
      .container{
        padding:1rem 0.5rem;
      }
      .header{
        flex-direction:column;
        gap:1rem;
        text-align:center;
        padding:1rem;
      }
      .card{
        padding:1rem;
      }
      .alert-item{
        padding:0.5rem;
        font-size:0.9rem;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
      <h1 style="margin:0;color:#bfefff;">Alerts & Notifications</h1>
    </div>

    <div class="card">
      <h3>Low Stock Alerts</h3>
      <?php if (empty($low_stock_alerts)): ?>
        <div class="no-alerts">No low stock alerts. All items are well stocked!</div>
      <?php else: ?>
        <?php foreach ($low_stock_alerts as $alert): ?>
          <div class="alert-item alert-low-stock">
            <strong><?php echo htmlspecialchars($alert['name']); ?></strong> - Only <?php echo $alert['stock_quantity']; ?> left in stock.
            <div class="alert-date">Alert generated: <?php echo date('M j, Y g:i A'); ?></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3>Recent Activities</h3>
      <?php if (empty($recent_activities)): ?>
        <div class="no-alerts">No recent activities. Start recording sales to see updates here!</div>
      <?php else: ?>
        <?php foreach ($recent_activities as $activity): ?>
          <div class="alert-item alert-activity">
            Sold <?php echo $activity['quantity']; ?> x <?php echo htmlspecialchars($activity['item_name']); ?> to <?php echo htmlspecialchars($activity['customer_name'] ?? 'Unknown Customer'); ?> for $<?php echo number_format($activity['total_price'], 2); ?>.
            <div class="alert-date"><?php echo date('M j, Y g:i A', strtotime($activity['sale_date'])); ?></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3>System Notifications</h3>
      <?php foreach ($system_notifications as $notification): ?>
        <div class="alert-item alert-system <?php echo $notification['type']; ?>">
          <?php echo htmlspecialchars($notification['message']); ?>
          <div class="alert-date"><?php echo date('M j, Y g:i A', strtotime($notification['date'])); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</body>
</html>
