<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $id = (int)($_POST['id'] ?? 0);
    $newRole = sanitize($_POST['role'] ?? '');

    $allowed = ['admin', 'user', 'frontdesk'];
    if ($id <= 0 || !in_array($newRole, $allowed)) {
        $errors[] = 'Invalid request.';
    } elseif ($id === $_SESSION['user_id']) {
        $errors[] = 'You cannot change your own role.';
    } else {
        $stmt = $pdo->prepare('UPDATE User SET role = ? WHERE id = ?');
        if ($stmt->execute([$newRole, $id])) {
            $success = 'Role updated successfully.';
        } else {
            $errors[] = 'Failed to update role.';
        }
    }
}

$stmt = $pdo->query('SELECT id, user, role FROM User ORDER BY id');
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Users - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; padding:20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 10px; border:1px solid #ddd; }
        .success { color: green; }
        .error { color: red; }
        select { padding:4px; }
        button { padding:6px 10px; }
    </style>
</head>
<body>
    <h1>Manage Users</h1>
    <a href="../dashboard.php">Back to Dashboard</a>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e): ?>
                <p><?php echo $e; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr><th>ID</th><th>Username</th><th>Role</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['user']); ?></td>
                    <td><?php echo htmlspecialchars($u['role']); ?></td>
                    <td>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                            <select name="role">
                                <option value="user" <?php echo $u['role']==='user'?'selected':''; ?>>user</option>
                                <option value="frontdesk" <?php echo $u['role']==='frontdesk'?'selected':''; ?>>frontdesk</option>
                                <option value="admin" <?php echo $u['role']==='admin'?'selected':''; ?>>admin</option>
                            </select>
                            <button type="submit" name="update_role">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
