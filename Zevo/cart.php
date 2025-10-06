<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle item removal from cart
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['remove_item'])) {
    $product_id = $_POST['product_id'];
    $sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $_SESSION['notification'] = "Item removed from cart.";
    header("Location: cart.php");
    exit();
}

// Handle quantity update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_quantity'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    if ($quantity > 0) {
        $sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
        $stmt->execute();
        $_SESSION['notification'] = "Cart updated successfully!";
    } else {
        // If quantity is 0 or less, remove the item
        $sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $_SESSION['notification'] = "Item removed from cart.";
    }
    header("Location: cart.php");
    exit();
}

// Fetch cart items
$cart_sql = "SELECT p.name, p.price, p.image_url, c.quantity, c.product_id
             FROM cart c JOIN products p ON c.product_id = p.id
             WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

$cart_items = [];
$total_price = 0;
if ($cart_result->num_rows > 0) {
    while ($row = $cart_result->fetch_assoc()) {
        $cart_items[] = $row;
        $total_price += $row['price'] * $row['quantity'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart</title>
    <link rel="stylesheet" href="./assets/css/style-prefix.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        .cart-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 1rem;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .cart-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        .cart-item-details {
            flex-grow: 1;
        }
        .cart-item-details h4 {
            font-size: 1.25rem;
            font-weight: 600;
        }
        .cart-item-details p {
            font-size: 1rem;
            color: #555;
        }
        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .cart-summary {
            margin-top: 2rem;
            padding: 1.5rem;
            background-color: #f0f0f0;
            border-radius: 8px;
            text-align: right;
        }
        .cart-summary h3 {
            font-size: 1.5rem;
            font-weight: 700;
        }
        .checkout-btn {
            background-color: #007bff;
            color: #fff;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            transition: background-color 0.2s;
        }
        .checkout-btn:hover {
            background-color: #0056b3;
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
                    <a href="view_orders.php" class="action-btn">
                        <ion-icon name="bag-handle-outline"></ion-icon>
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
                    <h2 class="title">Your Cart</h2>
                    <?php if (count($cart_items) > 0): ?>
                        <div class="cart-list">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="cart-item">
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <div class="cart-item-details">
                                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <p>Price: $<?php echo htmlspecialchars(number_format($item['price'], 2)); ?></p>
                                        <p>Quantity: <?php echo htmlspecialchars($item['quantity']); ?></p>
                                    </div>
                                    <div class="cart-item-actions">
                                        <form action="cart.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                            <input type="hidden" name="update_quantity" value="1">
                                            <input type="number" name="quantity" value="<?php echo htmlspecialchars($item['quantity']); ?>" min="1" class="w-16 text-center border rounded">
                                            <button type="submit" class="btn">Update</button>
                                        </form>
                                        <form action="cart.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                            <button type="submit" name="remove_item" class="btn btn-danger">Remove</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="cart-summary">
                            <h3>Total: $<?php echo number_format($total_price, 2); ?></h3>
                            <a href="checkout.php" class="checkout-btn">Proceed to Checkout (COD)</a>
                        </div>
                    <?php else: ?>
                        <p class="text-center">Your cart is empty.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    <script src="./assets/js/script.js"></script>
    <script>
        <?php if (isset($_SESSION['notification'])): ?>
            alert("<?php echo htmlspecialchars($_SESSION['notification']); ?>");
            <?php unset($_SESSION['notification']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
<?php $conn->close(); ?>