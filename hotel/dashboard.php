<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hotel Management</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        h1 {
            color: #333;
            margin: 0;
            font-weight: 300;
        }
        .logout-btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: transform 0.2s;
        }
        .logout-btn:hover {
            transform: translateY(-2px);
            color: white;
        }
        h2 {
            color: #555;
            margin-bottom: 20px;
            text-align: center;
        }
        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .menu li {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .menu li:hover {
            transform: translateY(-5px);
        }
        .menu a {
            display: block;
            padding: 20px;
            text-decoration: none;
            color: #333;
            text-align: center;
            font-weight: 500;
            transition: color 0.3s;
        }
        .menu a:hover {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Welcome, <?php echo htmlspecialchars($username); ?> (<?php echo ucfirst($role); ?>)</h1>
        <a href="logout.php">Logout</a>
    </div>

    <h2>Menu</h2>
    <ul class="menu">
        <?php if ($role === 'admin'): ?>
            <li><a href="hotels/">Manage Hotels</a></li>
            <li><a href="rooms/">Manage Rooms</a></li>
            <li><a href="bookings/">View All Bookings</a></li>
            <li><a href="payments/">View Payments</a></li>
            <li><a href="admin/users.php">Manage Users</a></li>
        <?php elseif ($role === 'frontdesk'): ?>
            <li><a href="hotels/">View Hotels</a></li>
            <li><a href="rooms/">View Rooms</a></li>
            <li><a href="bookings/">View All Bookings</a></li>
            <li><a href="payments/">View Payments</a></li>
        <?php else: ?>
            <li><a href="hotels/">View Hotels</a></li>
            <li><a href="rooms/">View Rooms</a></li>
            <li><a href="bookings/">My Bookings</a></li>
            <li><a href="payments/">My Payments</a></li>
            <li><a href="reviews/">Leave Review</a></li>
        <?php endif; ?>
    </ul>
</body>
</html>