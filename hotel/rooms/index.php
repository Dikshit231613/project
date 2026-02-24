<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$errors = [];
$success = '';
$hotel_id = isset($_GET['hotel_id']) ? (int)$_GET['hotel_id'] : 0;

$stmt = $pdo->query("SELECT id, name FROM Hotel ORDER BY name");
$hotels = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        if (!isAdmin()) {
            $errors[] = "Unauthorized action.";
        } else {
        $room_no = sanitize($_POST['room_no'] ?? '');
        $hotel_id_post = (int)($_POST['hotel_id'] ?? 0);
        $type = sanitize($_POST['type'] ?? '');
        $price = (float)($_POST['price'] ?? 0);

        if (empty($room_no) || empty($type) || $price <= 0 || $hotel_id_post <= 0) {
            $errors[] = "All fields are required and price must be positive.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO Room (room_no, hotel_id, type, price) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$room_no, $hotel_id_post, $type, $price])) {
                $success = "Room added successfully.";
            } else {
                $errors[] = "Failed to add room.";
            }
        }
        }
    } elseif (isset($_POST['edit'])) {
        if (!isAdmin()) {
            $errors[] = "Unauthorized action.";
        } else {
        $id = (int)($_POST['id'] ?? 0);
        $room_no = sanitize($_POST['room_no'] ?? '');
        $hotel_id_post = (int)($_POST['hotel_id'] ?? 0);
        $type = sanitize($_POST['type'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $is_available = isset($_POST['is_available']) ? 1 : 0;

        if (empty($room_no) || empty($type) || $price <= 0 || $hotel_id_post <= 0 || $id <= 0) {
            $errors[] = "Invalid data.";
        } else {
            $stmt = $pdo->prepare("UPDATE Room SET room_no = ?, hotel_id = ?, type = ?, price = ?, is_available = ? WHERE id = ?");
            if ($stmt->execute([$room_no, $hotel_id_post, $type, $price, $is_available, $id])) {
                $success = "Room updated successfully.";
            } else {
                $errors[] = "Failed to update room.";
            }
        }
        }
    } elseif (isset($_POST['delete'])) {
        if (!isAdmin()) {
            $errors[] = "Unauthorized action.";
        } else {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM Room WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Room deleted successfully.";
            } else {
                $errors[] = "Failed to delete room.";
            }
        }
        }
    }
}

$query = "SELECT r.*, h.name as hotel_name FROM Room r JOIN Hotel h ON r.hotel_id = h.id";
$params = [];
if ($hotel_id > 0) {
    $query .= " WHERE r.hotel_id = ?";
    $params[] = $hotel_id;
}
$query .= " ORDER BY h.name, r.room_no";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rooms = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rooms - Hotel Management</title>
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
        .filter {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .filter select {
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 16px;
            margin-left: 10px;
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
        input[type="text"], input[type="number"], select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        input[type="text"]:focus, input[type="number"]:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            padding: 10px 20px;
            background-color:green;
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
        .delete-btn {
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
        .edit-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
        }
        .checkbox-group input {
            width: auto;
            margin-right: 10px;
        }
    </style>
    <script>
        function showEditForm(id) {
            document.getElementById('edit-form-' + id).style.display = 'block';
        }
        function hideEditForm(id) {
            document.getElementById('edit-form-' + id).style.display = 'none';
        }
    </script>
</head>
<body>
    <h1>Rooms</h1>
    <a href="../dashboard.php">Back to Dashboard</a>

    <div class="filter">
        <form method="GET">
            <label for="hotel_id">Filter by Hotel:</label>
            <select name="hotel_id" id="hotel_id" onchange="this.form.submit()">
                <option value="">All Hotels</option>
                <?php foreach ($hotels as $hotel): ?>
                    <option value="<?php echo $hotel['id']; ?>" <?php echo $hotel_id == $hotel['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($hotel['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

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

    <?php if (isAdmin()): ?>
        <div class="form-container">
            <h2>Add New Room</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="hotel_id">Hotel:</label>
                    <select name="hotel_id" required>
                        <option value="">Select Hotel</option>
                        <?php foreach ($hotels as $hotel): ?>
                            <option value="<?php echo $hotel['id']; ?>"><?php echo htmlspecialchars($hotel['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="room_no">Room Number:</label>
                    <input type="text" name="room_no" required>
                </div>
                <div class="form-group">
                    <label for="type">Type:</label>
                    <input type="text" name="type" required>
                </div>
                <div class="form-group">
                    <label for="price">Price per night:</label>
                    <input type="number" name="price" step="0.01" min="0" required>
                </div>
                <button type="submit" name="add">Add Room</button>
            </form>
        </div>
    <?php endif; ?>

    <h2>Rooms</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Hotel</th>
                <th>Room No</th>
                <th>Type</th>
                <th>Price</th>
                <th>Available</th>
                <?php if (isAdmin()): ?>
                    <th>Actions</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rooms as $room): ?>
                <tr>
                    <td><?php echo $room['id']; ?></td>
                    <td><?php echo htmlspecialchars($room['hotel_name']); ?></td>
                    <td><?php echo htmlspecialchars($room['room_no']); ?></td>
                    <td><?php echo htmlspecialchars($room['type']); ?></td>
                    <td>Rs <?php echo number_format($room['price'], 2); ?></td>
                    <td><?php echo $room['is_available'] ? 'Yes' : 'No'; ?></td>
                    <?php if (isAdmin()): ?>
                        <td>
                            <button onclick="showEditForm(<?php echo $room['id']; ?>)">Edit</button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="id" value="<?php echo $room['id']; ?>">
                                <button type="submit" name="delete" onclick="return confirm('Are you sure?')">Delete</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if (isAdmin()): ?>
                    <tr id="edit-form-<?php echo $room['id']; ?>" class="edit-form">
                        <td colspan="7">
                            <form method="POST">
                                <input type="hidden" name="id" value="<?php echo $room['id']; ?>">
                                <div class="form-group">
                                    <label>Hotel:</label>
                                    <select name="hotel_id" required>
                                        <?php foreach ($hotels as $hotel): ?>
                                            <option value="<?php echo $hotel['id']; ?>" <?php echo $room['hotel_id'] == $hotel['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($hotel['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Room Number:</label>
                                    <input type="text" name="room_no" value="<?php echo htmlspecialchars($room['room_no']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Type:</label>
                                    <input type="text" name="type" value="<?php echo htmlspecialchars($room['type']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Price:</label>
                                    <input type="number" name="price" step="0.01" min="0" value="<?php echo $room['price']; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label><input type="checkbox" name="is_available" <?php echo $room['is_available'] ? 'checked' : ''; ?>> Available</label>
                                </div>
                                <button type="submit" name="edit">Update</button>
                                <button type="button" onclick="hideEditForm(<?php echo $room['id']; ?>)">Cancel</button>
                            </form>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>