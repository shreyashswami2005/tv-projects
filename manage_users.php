<?php
// manage_users.php - View and manage registered users
// Run this to see existing users and optionally clear them
require __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$message = '';

if ($action === 'clear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->exec('DELETE FROM users');
        $pdo->exec('ALTER TABLE users AUTO_INCREMENT = 1');
        $message = 'All users cleared successfully!';
    } catch (Exception $e) {
        $message = 'Error clearing users: ' . htmlspecialchars($e->getMessage());
    }
}

try {
    $stmt = $pdo->query('SELECT id, username, created_at FROM users ORDER BY created_at DESC');
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    $users = [];
    $message = 'Error loading users: ' . htmlspecialchars($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - TV Shop Manager</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; }
        .message { padding: 10px; margin: 10px 0; border-radius: 4px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; margin: 5px; }
        .btn-danger { background-color: #dc3545; color: white; }
        .btn-primary { background-color: #007bff; color: white; }
        .btn:hover { opacity: 0.8; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Manage Users</h1>

        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'Error') === 0 ? 'error' : 'success'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <h2>Existing Users (<?php echo count($users); ?>)</h2>

        <?php if (empty($users)): ?>
            <p>No users registered yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo $user['created_at']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top: 20px;">
                <form method="post" action="?action=clear" onsubmit="return confirm('Are you sure you want to delete ALL users? This cannot be undone!')">
                    <button type="submit" class="btn btn-danger">Clear All Users</button>
                </form>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px;">
            <a href="register.php" class="btn btn-primary">Go to Registration</a>
            <a href="login.php" class="btn">Go to Login</a>
        </div>
    </div>
</body>
</html>
