<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if (isAdmin() || isFrontDesk()) {
    $stmt = $pdo->query("SELECT p.*, b.id as booking_id, u.user, h.name as hotel_name, r.room_no 
                        FROM Payment p 
                        JOIN Booking b ON p.booking_id = b.id 
                        JOIN User u ON b.user_id = u.id 
                        JOIN Room r ON b.room_id = r.id 
                        JOIN Hotel h ON r.hotel_id = h.id 
                        ORDER BY p.payment_date DESC");
} else {
    $stmt = $pdo->prepare("SELECT p.*, b.id as booking_id, h.name as hotel_name, r.room_no 
                          FROM Payment p 
                          JOIN Booking b ON p.booking_id = b.id 
                          JOIN Room r ON b.room_id = r.id 
                          JOIN Hotel h ON r.hotel_id = h.id 
                          WHERE b.user_id = ? 
                          ORDER BY p.payment_date DESC");
    $stmt->execute([$user_id]);
}
$payments = $stmt->fetchAll();

// Only normal users can make payments. Front desk and admin can view payments but not make them.
if ($role === 'user') {
    $stmt = $pdo->prepare("SELECT b.id, b.total_price, h.name as hotel_name, r.room_no, r.type 
                          FROM Booking b 
                          JOIN Room r ON b.room_id = r.id 
                          JOIN Hotel h ON r.hotel_id = h.id 
                          LEFT JOIN Payment p ON b.id = p.booking_id 
                          WHERE b.user_id = ? AND p.id IS NULL AND b.status IN ('confirmed', 'completed')");
    $stmt->execute([$user_id]);
    $pending_payments = $stmt->fetchAll();
} else {
    $pending_payments = [];
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'user') {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $method = sanitize($_POST['method'] ?? '');

    if ($booking_id <= 0 || $amount <= 0 || empty($method)) {
        $errors[] = "Invalid payment data.";
    } elseif ($method !== 'Cash') {
        $errors[] = "Invalid payment method.";
    } else {
        // Verify the booking exists and get its total price
        $stmt = $pdo->prepare("SELECT total_price FROM Booking WHERE id = ? AND user_id = ?");
        $stmt->execute([$booking_id, $user_id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            $errors[] = "Invalid booking selected.";
        } elseif (abs($amount - $booking['total_price']) > 0.01) {
            $errors[] = "Payment amount must match the booking total of Rs " . number_format($booking['total_price'], 2) . ".";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM Payment WHERE booking_id = ?");
            $stmt->execute([$booking_id]);
            if ($stmt->fetch()) {
                $errors[] = "Payment already exists for this booking.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO Payment (booking_id, amount, method) VALUES (?, ?, ?)");
                if ($stmt->execute([$booking_id, $amount, $method])) {
                    $success = "Payment recorded successfully.";
                } else {
                    $errors[] = "Failed to record payment.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Hotel Management</title>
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
        input[type="number"], select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        input[type="number"]:focus, select:focus {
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
        .status.completed { background: #d4edda; color: #155724; }
        .status.pending { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <h1><?php echo (isAdmin() || isFrontDesk()) ? 'All Payments' : 'My Payments'; ?></h1>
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

    <?php if (!isAdmin() && !empty($pending_payments)): ?>
        <div class="form-container">
            <h2>Make Payment</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="booking_id">Select Booking:</label>
                    <select name="booking_id" id="booking_id" required>
                        <option value="">Choose Booking</option>
                        <?php foreach ($pending_payments as $booking): ?>
                            <option value="<?php echo $booking['id']; ?>" data-amount="<?php echo $booking['total_price']; ?>">
                                Booking #<?php echo $booking['id']; ?> - <?php echo htmlspecialchars($booking['hotel_name']); ?> 
                                (Room <?php echo htmlspecialchars($booking['room_no']); ?>) - Rs <?php echo number_format($booking['total_price'], 2); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="amount">Amount:</label>
                    <input type="number" name="amount" id="amount" step="0.01" min="0" readonly required>
                </div>
                <div class="form-group">
                    <label for="method">Payment Method:</label>
                    <select name="method" required>
                        <option value="">Select Method</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
                <button type="submit">Make Payment</button>
            </form>
        </div>
    <?php endif; ?>

    <h2>Payment History</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Booking ID</th>
                <?php if (isAdmin() || isFrontDesk()): ?>
                    <th>User</th>
                <?php endif; ?>

                <th>Hotel</th>
                <th>Room</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $payment): ?>
                <tr>
                    <td><?php echo $payment['id']; ?></td>
                    <td><?php echo $payment['booking_id']; ?></td>
                    <?php if (isAdmin() || isFrontDesk()): ?>
                        <td><?php echo htmlspecialchars($payment['user']); ?></td>
                    <?php endif; ?>
                    <td><?php echo htmlspecialchars($payment['hotel_name']); ?></td>
                    <td><?php echo htmlspecialchars($payment['room_no']); ?></td>
                    <td>Rs <?php echo number_format($payment['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($payment['method']); ?></td>
                    <td><?php echo $payment['payment_date']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <script>
        document.getElementById('booking_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const amount = selectedOption.getAttribute('data-amount');
            document.getElementById('amount').value = amount || '';
        });
    </script>
</body>
</html>