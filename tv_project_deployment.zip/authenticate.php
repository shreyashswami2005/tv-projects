<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Basic validation
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$csrf = $_POST['csrf_token'] ?? '';

if (!hash_equals($_SESSION['csrf_token'], $csrf)) {
    $_SESSION['error'] = 'Invalid CSRF token.';
    header('Location: login.php');
    exit;
}

if ($username === '' || $password === '') {
    $_SESSION['error'] = 'Username and password are required.';
    header('Location: login.php');
    exit;
}

require __DIR__ . '/config.php';

try {
    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        header('Location: dashboard.php');
        exit;
    } else {
        $_SESSION['error'] = 'Invalid username or password.';
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Database error: ' . $e->getMessage();
    header('Location: login.php');
    exit;
}
?>
