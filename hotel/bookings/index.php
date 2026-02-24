<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

 $errors = [];
 $success = '';
 $user_id = $_SESSION['user_id'];
 $role = $_SESSION['role'];

$stmt = $pdo->query("SELECT id, name FROM Hotel ORDER BY name");
$hotels = $stmt->fetchAll();

$rooms = [];
if (isset($_GET['hotel_id'])) {
    $hotel_id = (int)$_GET['hotel_id'];
    $stmt = $pdo->prepare("SELECT id, room_no, type, price FROM Room WHERE hotel_id = ? AND is_available = 1 ORDER BY room_no");
    $stmt->execute([$hotel_id]);
    $rooms = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['book'])) {
        $room_id = (int)($_POST['room_id'] ?? 0);
        $check_in = $_POST['check_in'] ?? '';
        $check_out = $_POST['check_out'] ?? '';

        if ($room_id <= 0 || empty($check_in) || empty($check_out)) {
            $errors[] = "Please fill in all fields.";
        } elseif (strtotime($check_in) >= strtotime($check_out)) {
            $errors[] = "Check-out date must be after check-in date.";
        } else {
            $stmt = $pdo->prepare("SELECT price FROM Room WHERE id = ? AND is_available = 1");
            $stmt->execute([$room_id]);
            $room = $stmt->fetch();

            if (!$room) {
                $errors[] = "Room not available.";
            } else {
                $days = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
                $total_price = $days * $room['price'];

                $stmt = $pdo->prepare("INSERT INTO Booking (user_id, room_id, check_in_date, check_out_date, total_price) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$user_id, $room_id, $check_in, $check_out, $total_price])) {
                    $pdo->prepare("UPDATE Room SET is_available = 0 WHERE id = ?")->execute([$room_id]);
                    $success = "Booking created successfully. Total: Rs " . number_format($total_price, 2);
                } else {
                    $errors[] = "Failed to create booking.";
                }
            }
        }
    } elseif (isset($_POST['confirm']) && isAdmin()) {
        $booking_id = (int)($_POST['booking_id'] ?? 0);
        if ($booking_id > 0) {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE Booking SET status = 'confirmed' WHERE id = ?");
                $stmt->execute([$booking_id]);
                $pdo->commit();
                $success = "Booking confirmed.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Failed to confirm booking.";
            }
        }
    } elseif (isset($_POST['complete']) && isAdmin()) {
        $booking_id = (int)($_POST['booking_id'] ?? 0);
        if ($booking_id > 0) {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE Booking SET status = 'completed' WHERE id = ?");
                $stmt->execute([$booking_id]);
                $stmt = $pdo->prepare("UPDATE Room SET is_available = 1 WHERE id = (SELECT room_id FROM Booking WHERE id = ?)");
                $stmt->execute([$booking_id]);
                $pdo->commit();
                $success = "Booking completed.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Failed to complete booking.";
            }
        }
    } elseif (isset($_POST['cancel']) && isAdmin()) {
        $booking_id = (int)($_POST['booking_id'] ?? 0);
        if ($booking_id > 0) {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE Booking SET status = 'cancelled' WHERE id = ?");
                $stmt->execute([$booking_id]);
                $stmt = $pdo->prepare("UPDATE Room SET is_available = 1 WHERE id = (SELECT room_id FROM Booking WHERE id = ?)");
                $stmt->execute([$booking_id]);
                $pdo->commit();
                $success = "Booking cancelled.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Failed to cancel booking.";
            }
        }
    }
}

if (isAdmin() || isFrontDesk()) {
    $stmt = $pdo->query("SELECT b.*, u.user, h.name as hotel_name, r.room_no, r.type FROM Booking b 
                        JOIN User u ON b.user_id = u.id 
                        JOIN Room r ON b.room_id = r.id 
                        JOIN Hotel h ON r.hotel_id = h.id 
                        ORDER BY b.created_at DESC");
} else {
    $stmt = $pdo->prepare("SELECT b.*, h.name as hotel_name, r.room_no, r.type FROM Booking b 
                          JOIN Room r ON b.room_id = r.id 
                          JOIN Hotel h ON r.hotel_id = h.id 
                          WHERE b.user_id = ? 
                          ORDER BY b.created_at DESC");
    $stmt->execute([$user_id]);
}
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings - Hotel Management</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-weight: 300;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: transform 0.2s;
        }
        .back-link:hover {
            transform: translateY(-2px);
            color: white;
        }
        .error, .success {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .error {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }
        .success {
            background: #efe;
            color: #363;
            border-left: 4px solid #363;
        }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .form-container h2 {
            color: #333;
            margin-bottom: 20px;
            font-weight: 300;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        input[type="text"], input[type="date"], select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        input[type="text"]:focus, input[type="date"]:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            padding: 10px 20px;
            background-color: green;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 10px;
            transition: transform 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .cancel-btn {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #e1e5e9;
            padding: 15px;
            text-align: left;
        }
        th {
            background-color: navy;
            color: white;
            font-weight: 500;
        }
        tr:nth-child(even) {
            background: #f8f9fa;
        }
        tr:hover {
            background: #e9ecef;
        }
        .status {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        .status.confirmed { background: #d4edda; color: #155724; }
        .status.pending { background: #fff3cd; color: #856404; }
        .status.cancelled { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
        <h1><?php echo (isAdmin() || isFrontDesk()) ? 'All Bookings' : 'My Bookings'; ?></h1>
    <a href="../dashboard.php">Back to Dashboard</a>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $error): ?>
                <p><?php echo $error; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <?php if (!isAdmin() && $role === 'user'): ?>
        <div class="form-container">
            <h2>Book a Room</h2>
            <form method="GET">
                <div class="form-group">
                    <label for="hotel_id">Select Hotel:</label>
                    <select name="hotel_id" id="hotel_id" onchange="this.form.submit()">
                        <option value="">Choose Hotel</option>
                        <?php foreach ($hotels as $hotel): ?>
                            <option value="<?php echo $hotel['id']; ?>" <?php echo (isset($_GET['hotel_id']) && $_GET['hotel_id'] == $hotel['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($hotel['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <?php if (!empty($rooms)): ?>
                <form method="POST">
                    <div class="form-group">
                        <label for="room_id">Select Room:</label>
                        <select name="room_id" required>
                            <option value="">Choose Room</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo $room['id']; ?>">
                                    <?php echo htmlspecialchars($room['room_no'] . ' - ' . $room['type'] . ' ($' . number_format($room['price'], 2) . '/night)'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="check_in">Check-in Date:</label>
                        <input type="date" name="check_in" required>
                    </div>
                    <div class="form-group">
                        <label for="check_out">Check-out Date:</label>
                        <input type="date" name="check_out" required>
                    </div>
                    <button type="submit" name="book">Book Room</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <h2>Bookings</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <?php if (isAdmin()): ?>
                    <th>User</th>
                <?php endif; ?>
                <th>Hotel</th>
                <th>Room</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Total Price</th>
                <th>Status</th>
                <th>Created</th>
                <?php if (isAdmin()): ?>
                    <th>Actions</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td><?php echo $booking['id']; ?></td>
                    <?php if (isAdmin()): ?>
                        <td><?php echo htmlspecialchars($booking['user']); ?></td>
                    <?php endif; ?>
                    <td><?php echo htmlspecialchars($booking['hotel_name']); ?></td>
                    <td><?php echo htmlspecialchars($booking['room_no'] . ' (' . $booking['type'] . ')'); ?></td>
                    <td><?php echo $booking['check_in_date']; ?></td>
                    <td><?php echo $booking['check_out_date']; ?></td>
                    <td>Rs <?php echo number_format($booking['total_price'], 2); ?></td>
                    <td><?php echo ucfirst($booking['status']); ?></td>
                    <td><?php echo $booking['created_at']; ?></td>
                    <?php if (isAdmin() && $booking['status'] === 'pending'): ?>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                <button type="submit" name="confirm">Confirm</button>
                            </form>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                <button type="submit" name="cancel">Cancel</button>
                            </form>
                        </td>
                    <?php elseif (isAdmin() && $booking['status'] === 'confirmed'): ?>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                <button type="submit" name="complete">Complete</button>
                            </form>
                        </td>
                    <?php else: ?>
                        <td>-</td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>