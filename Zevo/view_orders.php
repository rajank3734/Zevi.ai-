<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all orders for the logged-in user
$orders_sql = "SELECT id, total_amount, order_status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$orders_stmt = $conn->prepare($orders_sql);
$orders_stmt->bind_param("i", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();

$orders = [];
if ($orders_result->num_rows > 0) {
    while ($row = $orders_result->fetch_assoc()) {
        $orders[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link rel="stylesheet" href="./assets/css/style-prefix.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        .order-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            background-color: #fff;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .order-details {
            font-size: 1rem;
            color: #555;
        }
        .order-status {
            font-weight: 600;
            color: #28a745;
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px dashed #eee;
        }
        .order-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-main">
            <div class="container">
                <a href="products.php" class="header-logo">
                    <img src="./assets/images/logo/logo.svg" alt="Anon's logo" width="120" height="36">
                </a>
                <div class="header-user-actions">
                    <a href="products.php" class="action-btn">
                        <ion-icon name="home-outline"></ion-icon>
                    </a>
                    <a href="cart.php" class="action-btn">
                        <ion-icon name="cart-outline"></ion-icon>
                    </a>
                    <a href="logout.php" class="action-btn">
                        <ion-icon name="log-out-outline"></ion-icon>
                    </a>
                </div>
            </div>
        </div>
    </header>
    <main>
        <div class="container">
            <div class="product-box">
                <div class="product-main">
                    <h2 class="title">My Orders</h2>
                    <?php if (count($orders) > 0): ?>
                        <?php foreach ($orders as $order): ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <h3>Order #<?php echo htmlspecialchars($order['id']); ?></h3>
                                    <span class="order-status"><?php echo htmlspecialchars($order['order_status']); ?></span>
                                </div>
                                <div class="order-details">
                                    <p>Order Date: <?php echo htmlspecialchars($order['created_at']); ?></p>
                                    <p>Total Amount: $<?php echo htmlspecialchars(number_format($order['total_amount'], 2)); ?></p>
                                </div>
                                <hr style="margin-top: 1rem; margin-bottom: 1rem;">
                                <h4>Items:</h4>
                                <?php
                                    // Fetch items for this specific order
                                    $items_sql = "SELECT p.name, oi.quantity, oi.price FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
                                    $items_stmt = $conn->prepare($items_sql);
                                    $items_stmt->bind_param("i", $order['id']);
                                    $items_stmt->execute();
                                    $items_result = $items_stmt->get_result();
                                    while ($item = $items_result->fetch_assoc()):
                                ?>
                                    <div class="order-item">
                                        <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo htmlspecialchars($item['quantity']); ?></span>
                                        <span>$<?php echo htmlspecialchars(number_format($item['price'] * $item['quantity'], 2)); ?></span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center">You have not placed any orders yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    <script src="./assets/js/script.js"></script>
</body>
</html>
<?php $conn->close(); ?>
