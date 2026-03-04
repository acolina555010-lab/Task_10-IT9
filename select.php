<?php
require 'config.php';

$stmt = $pdo->prepare("
    SELECT users.users_id, users.name, users.email,
           orders.product, orders.amount
    FROM users
    LEFT JOIN orders 
    ON users.users_id = orders.users_id
");

$stmt->execute();
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>