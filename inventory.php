<?php
include "config.php";

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_item'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $cost_price = floatval($_POST['cost_price']);
        $price = floatval($_POST['price']);
        $stock_quantity = intval($_POST['stock_quantity']);
        $category = trim($_POST['category']);

        if (!empty($name) && $cost_price >= 0 && $price > 0 && $stock_quantity >= 0) {
            try {
                $stmt = $pdo->prepare('INSERT INTO inventory (user_id, name, description, cost_price, price, stock_quantity, category) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$_SESSION['user_id'], $name, $description, $cost_price, $price, $stock_quantity, $category]);
                $success = 'Item added successfully!';
            } catch (Exception $e) {
                $errors[] = 'Error adding item.';
            }
        } else {
            $errors[] = 'Please fill in all required fields with valid values.';
        }
    } elseif (isset($_POST['edit_item'])) {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $cost_price = floatval($_POST['cost_price']);
        $price = floatval($_POST['price']);
        $stock_quantity = intval($_POST['stock_quantity']);
        $category = trim($_POST['category']);

        if (!empty($name) && $cost_price >= 0 && $price > 0 && $stock_quantity >= 0) {
            try {
                $stmt = $pdo->prepare('UPDATE inventory SET name = ?, description = ?, cost_price = ?, price = ?, stock_quantity = ?, category = ? WHERE id = ? AND user_id = ?');
                $stmt->execute([$name, $description, $cost_price, $price, $stock_quantity, $category, $id, $_SESSION['user_id']]);
                $success = 'Item updated successfully!';
            } catch (Exception $e) {
                $errors[] = 'Error updating item.';
            }
        } else {
            $errors[] = 'Please fill in all required fields with valid values.';
        }
    } elseif (isset($_POST['delete_item'])) {
        $id = intval($_POST['id']);
        try {
            $stmt = $pdo->prepare('DELETE FROM inventory WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $_SESSION['user_id']]);
            $success = 'Item deleted successfully!';
        } catch (Exception $e) {
            $errors[] = 'Error deleting item.';
        }
    }
}

// Handle search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';

// Pagination
$items_per_page = 10;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Build query with filters
$query = 'SELECT * FROM inventory WHERE user_id = ?';
$count_query = 'SELECT COUNT(*) as total FROM inventory WHERE user_id = ?';
$params = [$_SESSION['user_id']];

if (!empty($search)) {
    $query .= ' AND (name LIKE ? OR description LIKE ?)';
    $count_query .= ' AND (name LIKE ? OR description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if (!empty($category_filter)) {
    $query .= ' AND category = ?';
    $count_query .= ' AND category = ?';
    $params[] = $category_filter;
}

$query .= ' ORDER BY name ASC LIMIT ' . $items_per_page . ' OFFSET ' . $offset;

try {
    // Get total count for pagination
    $stmt = $pdo->prepare($count_query);
    $stmt->execute($params);
    $total_items = $stmt->fetch()['total'];
    $total_pages = ceil($total_items / $items_per_page);

    // Get paginated results
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $inventory = $stmt->fetchAll();
} catch (Exception $e) {
    $errors[] = 'Error loading inventory.';
}

// Get unique categories for filter dropdown
try {
    $stmt = $pdo->prepare('SELECT DISTINCT category FROM inventory WHERE user_id = ? AND category != "" ORDER BY category ASC');
    $stmt->execute([$_SESSION['user_id']]);
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $categories = [];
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
  <title>Inventory Management - TV Shop Manager</title>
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
    .form-group{
      margin-bottom:1rem;
    }
    .form-group label{
      display:block;
      margin-bottom:0.5rem;
      color:#bfefff;
      font-weight:500;
    }
    .form-group input,.form-group select,.form-group textarea{
      width:100%;
      padding:0.75rem;
      border:1px solid rgba(255,255,255,0.1);
      border-radius:4px;
      background:rgba(255,255,255,0.05);
      color:#e6f7ff;
      font-size:1rem;
    }
    .form-group input:focus,.form-group select:focus,.form-group textarea:focus{
      outline:none;
      border-color:var(--accent);
      box-shadow:0 0 0 2px rgba(0,192,255,0.2);
    }
    .form-group textarea{
      resize:vertical;
      min-height:80px;
    }
    .btn{
      background:linear-gradient(90deg,var(--accent),#00a2d6);
      color:#012;
      border:none;
      padding:0.75rem 1.5rem;
      border-radius:4px;
      cursor:pointer;
      font-weight:600;
      font-size:1rem;
    }
    .btn:hover{
      opacity:0.9;
    }
    .btn-secondary{
      background:linear-gradient(90deg,#666,#888);
      color:#fff;
    }
    .filters{
      display:flex;
      gap:1rem;
      margin-bottom:1rem;
      align-items:end;
    }
    .filters .form-group{
      margin-bottom:0;
      flex:1;
    }
    .filters .form-group input{
      width:100%;
    }
    .table{
      width:100%;
      border-collapse:collapse;
      margin-top:1rem;
    }
    .table th,.table td{
      padding:0.75rem;
      text-align:left;
      border-bottom:1px solid rgba(255,255,255,0.1);
    }
    .table th{
      background:rgba(255,255,255,0.05);
      color:#bfefff;
      font-weight:600;
    }
    .table tr:hover{
      background:rgba(255,255,255,0.02);
    }
    .table .actions{
      white-space:nowrap;
    }
    .table .actions button{
      margin-right:0.5rem;
      padding:0.25rem 0.5rem;
      font-size:0.8rem;
    }
    .alert{
      padding:1rem;
      border-radius:4px;
      margin-bottom:1rem;
    }
    .alert-error{
      background:rgba(200,50,50,0.1);
      border:1px solid rgba(200,50,50,0.3);
      color:#ff8888;
    }
    .alert-success{
      background:rgba(50,200,50,0.1);
      border:1px solid rgba(50,200,50,0.3);
      color:#88ff88;
    }
    .low-stock{
      color:#ffaa00;
      font-weight:600;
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
      .container{
        padding:1rem 0.5rem;
      }
      .header{
        flex-direction:column;
        gap:1rem;
        text-align:center;
        padding:1rem;
      }
      .filters{
        flex-direction:column;
        gap:0.5rem;
      }
      .table{
        font-size:0.9rem;
      }
      .table th,.table td{
        padding:0.5rem;
      }
      .table .actions{
        display:flex;
        flex-direction:column;
        gap:0.25rem;
      }
      .table .actions button{
        width:100%;
        margin-right:0;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
      <h1 style="margin:0;color:#bfefff;">Inventory Management</h1>
      <div class="profile-circle" onclick="toggleProfileDropdown()"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
      <div class="profile-dropdown" id="profileDropdown">
        <h4><?php echo htmlspecialchars($username); ?></h4>
        <p>Logged in</p>
        <a href="settings.php">Settings</a>
        <a href="logout.php">Logout</a>
      </div>
    </div>

    <?php if (!empty($errors)): ?>
      <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="card">
      <h3>Add New Item</h3>
      <form method="post">
        <div class="form-group">
          <label for="name">Name *</label>
          <input type="text" id="name" name="name" required>
        </div>
        <div class="form-group">
          <label for="description">Description</label>
          <textarea id="description" name="description"></textarea>
        </div>
        <div class="form-group">
          <label for="cost_price">Cost Price *</label>
          <input type="number" id="cost_price" name="cost_price" step="0.01" min="0" required>
        </div>
        <div class="form-group">
          <label for="price">Selling Price *</label>
          <input type="number" id="price" name="price" step="0.01" min="0" required>
        </div>
        <div class="form-group">
          <label for="stock_quantity">Stock Quantity *</label>
          <input type="number" id="stock_quantity" name="stock_quantity" min="0" required>
        </div>
        <div class="form-group">
          <label for="category">Category</label>
          <input type="text" id="category" name="category" placeholder="e.g., LED, OLED, Plasma">
        </div>
        <button type="submit" name="add_item" class="btn">Add Item</button>
      </form>
    </div>

    <div class="card">
      <h3>Inventory Items</h3>

      <form method="get" class="filters">
        <div class="form-group">
          <label for="search">Search</label>
          <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name or description">
        </div>
        <div class="form-group">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category_filter === $cat ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn">Filter</button>
        <a href="inventory.php" class="btn btn-secondary" style="text-decoration:none;">Clear Filters</a>
      </form>

      <?php if (empty($inventory)): ?>
        <p>No inventory items found. <?php if (!empty($search) || !empty($category_filter)): ?>Try adjusting your search filters.<?php endif; ?></p>
      <?php else: ?>
        <table class="table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Description</th>
              <th>Cost Price</th>
              <th>Selling Price</th>
              <th>Stock</th>
              <th>Category</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($inventory as $item): ?>
              <tr data-id="<?php echo $item['id']; ?>">
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo htmlspecialchars($item['description']); ?></td>
                <td>$<?php echo number_format($item['cost_price'] ?? 0, 2); ?></td>
                <td>$<?php echo number_format($item['price'], 2); ?></td>
                <td class="<?php echo $item['stock_quantity'] < 5 ? 'low-stock' : ''; ?>"><?php echo $item['stock_quantity']; ?></td>
                <td><?php echo htmlspecialchars($item['category']); ?></td>
                <td class="actions">
                  <button type="button" class="btn" onclick="editItem(<?php echo $item['id']; ?>, '<?php echo addslashes(htmlspecialchars($item['name'])); ?>', '<?php echo addslashes(htmlspecialchars($item['description'])); ?>', <?php echo $item['cost_price'] ?? 0; ?>, <?php echo $item['price'] ?? 0; ?>, <?php echo $item['stock_quantity'] ?? 0; ?>, '<?php echo addslashes(htmlspecialchars($item['category'])); ?>')">Edit</button>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this item?')">
                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                    <button type="submit" name="delete_item" class="btn btn-secondary">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
          <div style="display:flex;justify-content:center;margin-top:2rem;">
            <?php if ($current_page > 1): ?>
              <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($category_filter) ? '&category=' . urlencode($category_filter) : ''; ?>" class="btn" style="margin-right:0.5rem;">Previous</a>
            <?php endif; ?>
            <span style="color:#e6f7ff;margin:0 1rem;">Page <?php echo $current_page; ?> of <?php echo $total_pages; ?></span>
            <?php if ($current_page < $total_pages): ?>
              <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($category_filter) ? '&category=' . urlencode($category_filter) : ''; ?>" class="btn">Next</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Edit Modal -->
  <div id="editModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.8);z-index:1000;padding:2rem;">
    <div style="max-width:500px;margin:0 auto;background:var(--card);padding:2rem;border-radius:10px;">
      <h3 style="margin-top:0;color:#bfefff;">Edit Item</h3>
      <form method="post">
        <input type="hidden" id="edit_id" name="id">
        <div class="form-group">
          <label for="edit_name">Name *</label>
          <input type="text" id="edit_name" name="name" required>
        </div>
        <div class="form-group">
          <label for="edit_description">Description</label>
          <textarea id="edit_description" name="description"></textarea>
        </div>
        <div class="form-group">
          <label for="edit_cost_price">Cost Price *</label>
          <input type="number" id="edit_cost_price" name="cost_price" step="0.01" min="0" required>
        </div>
        <div class="form-group">
          <label for="edit_price">Selling Price *</label>
          <input type="number" id="edit_price" name="price" step="0.01" min="0" required>
        </div>
        <div class="form-group">
          <label for="edit_stock_quantity">Stock Quantity *</label>
          <input type="number" id="edit_stock_quantity" name="stock_quantity" min="0" required>
        </div>
        <div class="form-group">
          <label for="edit_category">Category</label>
          <input type="text" id="edit_category" name="category">
        </div>
        <div style="display:flex;gap:1rem;">
          <button type="submit" name="edit_item" class="btn">Update Item</button>
          <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function editItem(id, name, description, cost_price, price, stock, category) {
      document.getElementById('edit_id').value = id;
      document.getElementById('edit_name').value = name;
      document.getElementById('edit_description').value = description;
      document.getElementById('edit_cost_price').value = cost_price;
      document.getElementById('edit_price').value = price;
      document.getElementById('edit_stock_quantity').value = stock;
      document.getElementById('edit_category').value = category;
      document.getElementById('editModal').style.display = 'block';
    }

    function closeEditModal() {
      document.getElementById('editModal').style.display = 'none';
    }

    // Close modal when clicking outside
    document.getElementById('editModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeEditModal();
      }
    });

    // Highlight functionality for search results
    const urlParams = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get('highlight');
    if (highlightId) {
      const row = document.querySelector(`tr[data-id="${highlightId}"]`);
      if (row) {
        row.style.backgroundColor = 'rgba(0, 192, 255, 0.2)';
        row.style.border = '2px solid var(--accent)';
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });

        // Remove highlight after 5 seconds
        setTimeout(() => {
          row.style.backgroundColor = '';
          row.style.border = '';
        }, 5000);
      }
    }

    function toggleProfileDropdown() {
      const dropdown = document.getElementById('profileDropdown');
      dropdown.classList.toggle('show');
    }

    document.addEventListener('click', function(event) {
      const profileCircle = document.querySelector('.profile-circle');
      const dropdown = document.getElementById('profileDropdown');
      if (!profileCircle.contains(event.target)) {
        dropdown.classList.remove('show');
      }
    });
  </script>
</body>
</html>
