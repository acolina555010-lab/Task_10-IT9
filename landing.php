<?php
require 'config.php';

// ----------------- USERS CRUD -----------------
// Add user
if (isset($_POST['add_user'])) {
    $stmt = $pdo->prepare("INSERT INTO users (name, email) VALUES (?, ?)");
    $stmt->execute([$_POST['name'], $_POST['email']]);
    header("Location: landing.php");
    exit;
}

// Update user
if (isset($_POST['update_user'])) {
    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE users_id = ?");
    $stmt->execute([$_POST['name'], $_POST['email'], $_POST['users_id']]);
    header("Location: landing.php");
    exit;
}

// Delete user
if (isset($_GET['delete_user'])) {
    // delete user and their orders
    $stmt = $pdo->prepare("DELETE FROM orders WHERE users_id = ?");
    $stmt->execute([$_GET['delete_user']]);
    $stmt = $pdo->prepare("DELETE FROM users WHERE users_id = ?");
    $stmt->execute([$_GET['delete_user']]);
    header("Location: landing.php");
    exit;
}

// ----------------- ORDERS CRUD -----------------
// Add order
if (isset($_POST['add_order'])) {
    $stmt = $pdo->prepare("INSERT INTO orders (users_id, product, amount) VALUES (?, ?, ?)");
    $stmt->execute([$_POST['users_id'], $_POST['product'], $_POST['amount']]);
    header("Location: landing.php");
    exit;
}

// Delete order
if (isset($_GET['delete_order'])) {
    $stmt = $pdo->prepare("DELETE FROM orders WHERE orders_id = ?");
    $stmt->execute([$_GET['delete_order']]);
    header("Location: landing.php");
    exit;
}

// ----------------- FETCH DATA -----------------
// Check edit user
$editUser = [];
if (isset($_GET['edit_user'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE users_id = ?");
    $stmt->execute([$_GET['edit_user']]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC) ?? [];
}

// Fetch all users and their orders (JOIN)
$records = $pdo->query("
    SELECT u.users_id, u.name, u.email, o.orders_id, o.product, o.amount
    FROM users u
    LEFT JOIN orders o ON u.users_id = o.users_id
    ORDER BY u.users_id DESC, o.orders_id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Users & Orders</title>
<style>
    body { font-family: Arial; background: #f5f5f5; padding: 20px; }
    h2, h3 { text-align: center; color: #333; }
    form {
        max-width: 500px; margin: 20px auto; padding: 20px;
        background: #fff; border-radius: 8px; box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    }
    form label { display: block; margin-top: 10px; font-weight: bold; }
    form input, form select { width: 100%; padding: 8px; margin-top: 5px; border-radius: 4px; border: 1px solid #ccc; }
    form button { margin-top: 15px; padding: 10px 20px; border: none; border-radius: 5px; background: #28a745; color: white; cursor: pointer; }
    form button:hover { background: #218838; }
    form a { margin-left: 10px; text-decoration: none; color: #dc3545; font-weight: bold; }
    table { width: 95%; margin: 20px auto; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
    table th, table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
    table th { background: #007bff; color: white; }
    table tr:hover { background: #f1f1f1; }
    .action-links a { margin-right: 10px; text-decoration: none; font-weight: bold; }
    .action-links a.edit { color: #007bff; }
    .action-links a.delete { color: #dc3545; }
</style>
</head>
<body>

<h2>Users & Orders</h2>

<!-- USER FORM -->
<h3><?= !empty($editUser) ? 'Update User' : 'Add User' ?></h3>
<form method="POST">
    <?php if(!empty($editUser)): ?>
        <input type="hidden" name="users_id" value="<?= htmlspecialchars($editUser['users_id'] ?? '') ?>">
    <?php endif; ?>
    <label>Name:</label>
    <input type="text" name="name" value="<?= htmlspecialchars($editUser['name'] ?? '') ?>" required>
    <label>Email:</label>
    <input type="email" name="email" value="<?= htmlspecialchars($editUser['email'] ?? '') ?>" required>
    <?php if(!empty($editUser)): ?>
        <button type="submit" name="update_user">Update</button>
        <a href="landing.php">Cancel</a>
    <?php else: ?>
        <button type="submit" name="add_user">Add</button>
    <?php endif; ?>
</form>

<!-- ADD ORDER FORM -->
<h3>Add Order</h3>
<form method="POST">
    <label>User:</label>
    <select name="users_id" required>
        <option value="">Select User</option>
        <?php
        $user_ids = [];
        foreach($records as $r){
            if(!in_array($r['users_id'],$user_ids)){
                $user_ids[] = $r['users_id'];
                echo '<option value="'. $r['users_id'] .'">'. htmlspecialchars($r['name']) .'</option>';
            }
        }
        ?>
    </select>
    <label>Product:</label>
    <input type="text" name="product" required>
    <label>Amount:</label>
    <input type="number" step="0.01" name="amount" required>
    <button type="submit" name="add_order">Add Order</button>
</form>

<!-- USERS + ORDERS TABLE -->
<h3>Users & Orders List</h3>
<table>
    <tr>
        <th>User ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Product</th>
        <th>Amount</th>
        <th>Actions</th>
    </tr>
    <?php foreach($records as $row): ?>
    <tr>
        <td><?= htmlspecialchars($row['users_id']) ?></td>
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td><?= htmlspecialchars($row['email']) ?></td>
        <td><?= htmlspecialchars($row['product'] ?? '') ?></td>
        <td><?= htmlspecialchars($row['amount'] ?? '') ?></td>
        <td class="action-links">
            <a class="edit" href="?edit_user=<?= $row['users_id'] ?>">Edit</a>
            <a class="delete" href="?delete_user=<?= $row['users_id'] ?>" onclick="return confirm('Delete this user and all orders?')">Delete</a>
            <?php if(!empty($row['orders_id'])): ?>
                <a class="delete" href="?delete_order=<?= $row['orders_id'] ?>" onclick="return confirm('Delete this order?')">Delete Order</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

</body>
</html>