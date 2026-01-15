<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config.php';

$message = '';
$errors = [];

// Fetch current user info
$user_info = [];
try {
    $stmt = $pdo->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user_info = $stmt->fetch();
    if (!$user_info) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
} catch (Exception $e) {
    $errors[] = 'Error loading user information.';
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $errors[] = 'All password fields are required.';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'New passwords do not match.';
    } else {
        try {
            // Verify current password
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($current_password, $user['password_hash'])) {
                $errors[] = 'Current password is incorrect.';
            } else {
                // Update password
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([$new_hash, $_SESSION['user_id']]);
                $message = 'Password changed successfully!';
            }
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_username = trim($_POST['username'] ?? '');

    if (empty($new_username)) {
        $errors[] = 'Username is required.';
    } elseif ($new_username !== $user_info['username']) {
        try {
            // Check if new username is available
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1');
            $stmt->execute([$new_username, $_SESSION['user_id']]);
            if ($stmt->fetch()) {
                $errors[] = 'Username is already taken.';
            } else {
                // Update username
                $stmt = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
                $stmt->execute([$new_username, $_SESSION['user_id']]);
                $user_info['username'] = $new_username;
                $message = 'Profile updated successfully!';
            }
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    } else {
        $message = 'Profile updated successfully!';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Settings - TV Shop Manager</title>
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
      max-width:1000px;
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
    input[type="text"],input[type="password"]{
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
    .info-section{
      background:rgba(255,255,255,0.02);
      padding:1rem;
      border-radius:6px;
      margin-bottom:1rem;
    }
    .info-label{
      font-weight:600;
      color:#bfefff;
    }
    .info-value{
      color:#e6f7ff;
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
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
      <h1 style="margin:0;color:#bfefff;">Settings</h1>
    </div>

    <?php if ($message): ?>
      <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <?php foreach ($errors as $error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
      <?php endforeach; ?>
    <?php endif; ?>

    <div class="card">
      <h3>Profile Information</h3>
      <div class="info-section">
        <div class="info-label">Username:</div>
        <div class="info-value"><?php echo htmlspecialchars($user_info['username']); ?></div>
      </div>
      <div class="info-section">
        <div class="info-label">Account Created:</div>
        <div class="info-value">Information not available</div>
      </div>
    </div>

    <div class="card">
      <h3>Update Profile</h3>
      <form method="post">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($user_info['username']); ?>" required>
        </div>
        <button type="submit" name="update_profile" class="btn">Update Profile</button>
      </form>
    </div>

    <div class="card">
      <h3>Change Password</h3>
      <form method="post">
        <div class="form-group">
          <label for="current_password">Current Password</label>
          <input type="password" name="current_password" id="current_password" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" name="new_password" id="new_password" required minlength="6">
          </div>
          <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" name="confirm_password" id="confirm_password" required minlength="6">
          </div>
        </div>
        <button type="submit" name="change_password" class="btn">Change Password</button>
      </form>
    </div>

    <div class="card">
      <h3>Shop Settings</h3>
      <div class="info-section">
        <div class="info-label">Shop Name:</div>
        <div class="info-value">TV Shop Manager</div>
      </div>
      <div class="info-section">
        <div class="info-label">Version:</div>
        <div class="info-value">1.0.0</div>
      </div>
      <p style="color:#888;margin-top:1rem;">Additional shop settings can be configured in future updates.</p>
    </div>
  </div>
</body>
</html>
