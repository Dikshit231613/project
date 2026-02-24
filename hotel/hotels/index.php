<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        if (!isAdmin()) {
            $errors[] = "Unauthorized action.";
        } else {
        $name = sanitize($_POST['name'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if (empty($name) || empty($address)) {
            $errors[] = "Name and address are required.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO Hotel (name, address, phone) VALUES (?, ?, ?)");
            if ($stmt->execute([$name, $address, $phone])) {
                $success = "Hotel added successfully.";
            } else {
                $errors[] = "Failed to add hotel.";
            }
        }
        }
    } elseif (isset($_POST['edit'])) {
        if (!isAdmin()) {
            $errors[] = "Unauthorized action.";
        } else {
        $id = (int)($_POST['id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if (empty($name) || empty($address) || $id <= 0) {
            $errors[] = "Invalid data.";
        } else {
            $stmt = $pdo->prepare("UPDATE Hotel SET name = ?, address = ?, phone = ? WHERE id = ?");
            if ($stmt->execute([$name, $address, $phone, $id])) {
                $success = "Hotel updated successfully.";
            } else {
                $errors[] = "Failed to update hotel.";
            }
        }
        }
    } elseif (isset($_POST['delete'])) {
        if (!isAdmin()) {
            $errors[] = "Unauthorized action.";
        } else {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM Hotel WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Hotel deleted successfully.";
            } else {
                $errors[] = "Failed to delete hotel.";
            }
        }
        }
    }
}

$stmt = $pdo->query("SELECT * FROM Hotel ORDER BY name");
$hotels = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotels - Hotel Management</title>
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
        input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        input[type="text"]:focus {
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
    <h1>Hotels</h1>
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

    <?php if (isAdmin()): ?>
        <div class="form-container">
            <h2>Add New Hotel Branch</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="name">Hotel Name:</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="address">Address:</label>
                    <input type="text" id="address" name="address" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="text" id="phone" name="phone">
                </div>
                <button type="submit" name="add">Add Hotel</button>
            </form>
        </div>
    <?php endif; ?>

    <h2>All Hotels</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Address</th>
                <th>Phone</th>
                <?php if (isAdmin()): ?>
                    <th>Actions</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($hotels as $hotel): ?>
                <tr>
                    <td><?php echo $hotel['id']; ?></td>
                    <td><?php echo htmlspecialchars($hotel['name']); ?></td>
                    <td><?php echo htmlspecialchars($hotel['address']); ?></td>
                    <td><?php echo htmlspecialchars($hotel['phone']); ?></td>
                    <?php if (isAdmin()): ?>
                        <td>
                            <button onclick="showEditForm(<?php echo $hotel['id']; ?>)">Edit</button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="id" value="<?php echo $hotel['id']; ?>">
                                <button type="submit" name="delete" onclick="return confirm('Are you sure?')">Delete</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if (isAdmin()): ?>
                    <tr id="edit-form-<?php echo $hotel['id']; ?>" class="edit-form">
                        <td colspan="5">
                            <form method="POST">
                                <input type="hidden" name="id" value="<?php echo $hotel['id']; ?>">
                                <div class="form-group">
                                    <label>Name:</label>
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($hotel['name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Address:</label>
                                    <input type="text" name="address" value="<?php echo htmlspecialchars($hotel['address']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Phone:</label>
                                    <input type="text" name="phone" value="<?php echo htmlspecialchars($hotel['phone']); ?>">
                                </div>
                                <button type="submit" name="edit">Update</button>
                                <button type="button" onclick="hideEditForm(<?php echo $hotel['id']; ?>)">Cancel</button>
                            </form>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>