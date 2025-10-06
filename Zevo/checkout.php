<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch cart items
$cart_sql = "SELECT p.id, p.name, p.price, c.quantity FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

if ($cart_result->num_rows == 0) {
    $_SESSION['error_message'] = "Your cart is empty. Please add items before checking out.";
    header("Location: cart.php");
    exit();
}

$cart_items = [];
$total_amount = 0;
while ($row = $cart_result->fetch_assoc()) {
    $cart_items[] = $row;
    $total_amount += $row['price'] * $row['quantity'];
}

// Start a transaction
$conn->begin_transaction();

try {
    // 1. Create a new order
    $order_sql = "INSERT INTO orders (user_id, total_amount, order_status) VALUES (?, ?, 'Pending')";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("id", $user_id, $total_amount);
    $order_stmt->execute();
    $order_id = $conn->insert_id;

    // 2. Add order items
    $order_item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
    $order_item_stmt = $conn->prepare($order_item_sql);
    foreach ($cart_items as $item) {
        $order_item_stmt->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
        $order_item_stmt->execute();
    }

    // 3. Clear the user's cart
    $clear_cart_sql = "DELETE FROM cart WHERE user_id = ?";
    $clear_cart_stmt = $conn->prepare($clear_cart_sql);
    $clear_cart_stmt->bind_param("i", $user_id);
    $clear_cart_stmt->execute();

    // Commit the transaction
    $conn->commit();

    $_SESSION['notification'] = "Order placed successfully! Your order number is: " . $order_id . ". You will pay cash on delivery.";

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    $_SESSION['error_message'] = "Error placing order: " . $e->getMessage();
}

$conn->close();

header("Location: products.php");
exit();
?>
