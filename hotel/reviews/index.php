<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hotel_id = (int)($_POST['hotel_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = sanitize($_POST['comment'] ?? '');

    if ($hotel_id <= 0 || $rating < 1 || $rating > 5) {
        $errors[] = "Please select a hotel and provide a valid rating (1-5).";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM Review WHERE user_id = ? AND hotel_id = ?");
        $stmt->execute([$user_id, $hotel_id]);
        if ($stmt->fetch()) {
            $errors[] = "You have already reviewed this hotel.";
        } else {
            $stmt = $pdo->prepare("SELECT b.id FROM Booking b 
                                  JOIN Room r ON b.room_id = r.id 
                                  WHERE b.user_id = ? AND r.hotel_id = ? AND b.status = 'completed'");
            $stmt->execute([$user_id, $hotel_id]);
            if (!$stmt->fetch()) {
                $errors[] = "You can only review hotels where you have completed a booking.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO Review (user_id, hotel_id, rating, comment) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$user_id, $hotel_id, $rating, $comment])) {
                    $success = "Review submitted successfully.";
                } else {
                    $errors[] = "Failed to submit review.";
                }
            }
        }
    }
}

$stmt = $pdo->prepare("SELECT DISTINCT h.id, h.name FROM Hotel h 
                      JOIN Room r ON h.id = r.hotel_id 
                      JOIN Booking b ON r.id = b.room_id 
                      WHERE b.user_id = ? AND b.status = 'completed' 
                      AND h.id NOT IN (SELECT hotel_id FROM Review WHERE user_id = ?)");
$stmt->execute([$user_id, $user_id]);
$reviewable_hotels = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT r.*, h.name as hotel_name FROM Review r 
                      JOIN Hotel h ON r.hotel_id = h.id 
                      WHERE r.user_id = ? 
                      ORDER BY r.reviewed_at DESC");
$stmt->execute([$user_id]);
$user_reviews = $stmt->fetchAll();

if (isAdmin()) {
    $stmt = $pdo->query("SELECT r.*, h.name as hotel_name, u.user FROM Review r 
                        JOIN Hotel h ON r.hotel_id = h.id 
                        JOIN User u ON r.user_id = u.id 
                        ORDER BY r.reviewed_at DESC");
    $all_reviews = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews - Hotel Management</title>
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
        textarea, select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        textarea:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        textarea {
            resize: vertical;
            min-height: 100px;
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
        .rating {
            color: gold;
            font-size: 18px;
        }
        .review-content {
            max-width: 300px;
            word-wrap: break-word;
        }
    </style>
</head>
<body>
    <h1><?php echo isAdmin() ? 'All Reviews' : 'My Reviews'; ?></h1>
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

    <?php if (!isAdmin() && !empty($reviewable_hotels)): ?>
        <div class="form-container">
            <h2>Leave a Review</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="hotel_id">Select Hotel:</label>
                    <select name="hotel_id" required>
                        <option value="">Choose Hotel</option>
                        <?php foreach ($reviewable_hotels as $hotel): ?>
                            <option value="<?php echo $hotel['id']; ?>"><?php echo htmlspecialchars($hotel['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="rating">Rating (1-5):</label>
                    <select name="rating" required>
                        <option value="">Select Rating</option>
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Very Good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="comment">Comment:</label>
                    <textarea name="comment" rows="4"></textarea>
                </div>
                <button type="submit">Submit Review</button>
            </form>
        </div>
    <?php endif; ?>

    <h2><?php echo isAdmin() ? 'All Reviews' : 'My Reviews'; ?></h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <?php if (isAdmin()): ?>
                    <th>User</th>
                <?php endif; ?>
                <th>Hotel</th>
                <th>Rating</th>
                <th>Comment</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php $reviews = isAdmin() ? $all_reviews : $user_reviews; ?>
            <?php foreach ($reviews as $review): ?>
                <tr>
                    <td><?php echo $review['id']; ?></td>
                    <?php if (isAdmin()): ?>
                        <td><?php echo htmlspecialchars($review['user']); ?></td>
                    <?php endif; ?>
                    <td><?php echo htmlspecialchars($review['hotel_name']); ?></td>
                    <td class="rating"><?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?> (<?php echo $review['rating']; ?>/5)</td>
                    <td><?php echo htmlspecialchars($review['comment']); ?></td>
                    <td><?php echo $review['reviewed_at']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>