<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf)) {
        $errors[] = 'Invalid CSRF token.';
    }
    if ($username === '') {
        $errors[] = 'Username is required.';
    }
    if (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    }

    if (empty($errors)) {
        require __DIR__ . '/config.php';
        try {
            // Check if user exists
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user) {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upd->execute([$hash, $user['id']]);
                $success = 'Password reset successfully. You can now log in with your new password.';
            } else {
                $errors[] = 'Username not found.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Forgot Password</title>
  <style>
    :root{--bg:#071023;--card:#071b23;--accent:#00c0ff}
    html,body{height:100%}
    body{
      font-family:Arial,Helvetica,sans-serif;
      margin:0;
      min-height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      background:
        radial-gradient(ellipse at 20% 10%, rgba(0, 200, 77, 0.02), transparent 18%),
        linear-gradient(180deg,#0b2c36 0%, #072a1b 100%);
      padding:1rem;
      color:#e6f7ff;
      background-attachment: fixed;
      overflow:hidden;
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
    .card{
      position:relative;
      z-index:2;
      background: linear-gradient(180deg, rgba(10,28,36,0.92), rgba(8,20,26,0.9));
      padding:2rem;
      border-radius:10px;
      box-shadow:0 8px 30px rgba(0,0,0,0.6), 0 0 40px rgba(0,160,200,0.06) inset;
      max-width:420px;
      width:100%;
      border: 1px solid rgba(255,255,255,0.03);
    }
    h1{margin-top:0;margin-bottom:1rem;font-size:1.25rem;color:#bfefff;text-align:center}
    label{display:block;margin:0.5rem 0}
    input[type="text"],input[type="password"]{
      width:100%;
      padding:0.5rem;
      margin-top:0.25rem;
      box-sizing:border-box;
      border:1px solid rgba(255,255,255,0.08);
      background:rgba(255,255,255,0.02);
      color:#dff7ff;
      border-radius:4px;
    }
    input::placeholder{color:rgba(255,255,255,0.4)}
    button{
      margin-top:1rem;
      padding:0.6rem 1rem;
      background:linear-gradient(90deg,var(--accent),#00a2d6);
      color:#012;
      border:none;
      border-radius:4px;
      cursor:pointer;
      font-weight:600;
    }
    .error{color:#ffb3b3;margin:0.5rem 0;text-align:center}
    .success{color:#b3ffb3;margin:0.5rem 0;text-align:center}
    .links{margin-top:0.75rem;font-size:0.9rem;text-align:center}
    .links a{color:var(--accent)}
    @media (max-width:420px){ .card{padding:1rem} h1{font-size:1.1rem} }
  </style>
</head>
<body>
  <div class="card">
    <h1>Reset Password</h1>
    <?php if ($errors): ?>
      <?php foreach ($errors as $error): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
      <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($success): ?>
      <p class="success"><?php echo htmlspecialchars($success); ?></p>
    <?php endif; ?>

    <form method="post">
      <label for="username">Username</label>
      <input type="text" name="username" id="username" required placeholder="Enter your username">

      <label for="new_password">New Password</label>
      <input type="password" name="new_password" id="new_password" required placeholder="Enter new password (min 6 chars)">

      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
      <button type="submit">Reset Password</button>
    </form>

    <div class="links">
      <a href="login.php">Back to Login</a>
    </div>
  </div>
</body>
</html>
