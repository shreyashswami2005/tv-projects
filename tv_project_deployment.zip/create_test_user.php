<?php
// create_test_user.php - run once to create a test user
// Usage: visit http://localhost/tv_project/create_test_user.php in browser
if (!file_exists(__DIR__ . '/config.php')) {
    echo 'config.php not found. Create it first.';
    exit;
}
require __DIR__ . '/config.php';
$username = 'testuser';
$password = 'Secret123!';
$hash = password_hash($password, PASSWORD_DEFAULT);
try {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        echo "User '$username' already exists.\n";
    } else {
        $ins = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $ins->execute([$username, $hash]);
        echo "Created user '$username' with password '$password'. Please delete this file after use.\n";
    }
} catch (Exception $e) {
    echo 'Database error: ' . htmlspecialchars($e->getMessage());
}
