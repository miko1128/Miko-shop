<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $productId = trim((string)($_POST['product_id'] ?? ''));
        $productName = trim((string)($_POST['product_name'] ?? ''));
        $productPrice = trim((string)($_POST['product_price'] ?? '0'));
        $productColor = trim((string)($_POST['color'] ?? ''));
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        $productImage = '';

        if ($productId !== '') {
            $prod = getProductById($productId);
            if ($prod) {
                if ($productName === '') {
                    $productName = $prod['name'] ?? 'Handmade Product';
                }
                if ($productPrice === '0' || $productPrice === '') {
                    $productPrice = $prod['price'] ?? '0';
                }
                $productImage = $prod['image'] ?? '';
            }
        }

        $priceVal = parsePrice($productPrice);

        if ($productId !== '') {
            if ($productName === '') {
                $productName = 'Handmade Item';
            }
            $found = false;
            foreach ($_SESSION['cart'] as &$item) {
                if (($item['id'] ?? '') === $productId && (($item['color'] ?? '') === $productColor)) {
                    $item['name'] = $productName;
                    $item['price'] = $priceVal;
                    $item['color'] = $productColor;
                    if (!empty($productImage) && empty($item['image'])) {
                        $item['image'] = $productImage;
                    }
                    $item['quantity'] = (int)($item['quantity'] ?? 1) + $quantity;
                    $found = true;
                    break;
                }
            }
            unset($item);

            if (!$found) {
                $_SESSION['cart'][] = [
                    'id' => $productId,
                    'name' => $productName,
                    'price' => $priceVal,
                    'quantity' => $quantity,
                    'color' => $productColor,
                    'image' => $productImage,
                ];
            }
        }

        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            $count = 0;
            foreach ($_SESSION['cart'] as $it) {
                $count += max(1, (int)($it['quantity'] ?? 1));
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'count' => $count]);
            exit();
        }

        header('Location: cart.php');
        exit();
    }

    if ($action === 'remove') {
        $productId = trim((string)($_POST['product_id'] ?? ''));
        $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], function ($item) use ($productId) {
            return ($item['id'] ?? '') !== $productId;
        }));

        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            $count = 0;
            foreach ($_SESSION['cart'] as $it) {
                $count += max(1, (int)($it['quantity'] ?? 1));
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'count' => $count]);
            exit();
        }

        header('Location: cart.php');
        exit();
    }

    if ($action === 'update') {
        $productId = trim((string)($_POST['product_id'] ?? ''));
        $quantity = (int)($_POST['quantity'] ?? 0);

        // if quantity <= 0 treat as remove
        if ($quantity <= 0) {
            $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], function ($item) use ($productId) {
                return ($item['id'] ?? '') !== $productId;
            }));
        } else {
            foreach ($_SESSION['cart'] as &$item) {
                if (($item['id'] ?? '') === $productId) {
                    $item['quantity'] = $quantity;
                    // ensure price is numeric
                    $item['price'] = isset($item['price']) ? (float)$item['price'] : 0.0;
                    break;
                }
            }
            unset($item);
        }
        unset($item);

        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            $count = 0;
            foreach ($_SESSION['cart'] as $it) {
                $count += max(1, (int)($it['quantity'] ?? 1));
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'count' => $count]);
            exit();
        }

        header('Location: cart.php');
        exit();
    }
}

$loggedIn = !empty($_SESSION['loggedin']);
$isAdmin = !empty($_SESSION['is_admin']);

$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $itemPrice = parsePrice((string)($item['price'] ?? '0'));
    $itemQuantity = max(1, (int)($item['quantity'] ?? 1));
    $total += $itemPrice * $itemQuantity;
}

if (!function_exists('escape')) {
    function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Miko</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="decorations" aria-hidden="true">
        <div class="sticker miffy">💖<span>Miffy</span></div>
        <div class="sticker flower flower-1">🌸</div>
        <div class="sticker flower flower-2">✨</div>
        <div class="sticker flower flower-3">💜</div>
    </div>

    <header class="site-header">
        <div class="brand-group">
            <div class="brand-copy">
                <h1>Miko</h1>
                <p class="site-tagline">HANDMADE. ACCESSORIES. LIFESTYLE</p>
            </div>
            <nav class="main-nav">
                <a href="index.php">Home</a>
                <a href="index.php#shop">Shop</a>
                <a href="about.php">About Us</a>
                <a href="contact.php">Contact</a>
                <a href="cart.php">Cart</a>
                <?php if ($loggedIn): ?>
                    <a href="orders.php">My Orders</a>
                    <?php if ($isAdmin): ?>
                        <a href="admin.php">Admin</a>
                    <?php endif; ?>
                    <a href="profile.php">Profile</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="signup.php">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="cart-page">
        <h2>Shopping Cart</h2>

        <?php if (empty($_SESSION['cart'])): ?>
            <p class="empty-cart">Your cart is empty. <a href="index.php" style="color: #4a77d4; font-weight: 600;">Continue shopping</a></p>
        <?php else: ?>
            <div class="cart-container">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                            <?php
                                $unitPrice = parsePrice((string)($item['price'] ?? '0'));
                                $itemQty = max(1, (int)($item['quantity'] ?? 1));
                                $subtotal = $unitPrice * $itemQty;
                            ?>
                            <tr>
                                <td style="display: flex; align-items: center; gap: 0.75rem;">
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="<?php echo escape($item['image']); ?>" alt="" style="width: 50px; height: 50px; object-fit: contain; background: #fff; border: 1px solid rgba(135,175,214,0.25); border-radius: 8px; padding: 2px;">
                                    <?php endif; ?>
                                    <div>
                                        <strong><a href="product.php?id=<?php echo urlencode($item['id'] ?? ''); ?>" style="color: inherit; text-decoration: none;"><?php echo escape((string)($item['name'] ?? 'Unknown Product')); ?></a></strong>
                                        <?php if (!empty($item['color'])): ?>
                                            <br><small style="color: #5e7fa8; font-weight: 500;">Color: <?php echo escape($item['color']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>Rs<?php echo number_format($unitPrice, 2); ?></td>
                                <td>
                                    <form action="cart.php" method="post" class="qty-form">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?php echo escape((string)($item['id'] ?? '')); ?>">
                                        <input type="number" name="quantity" value="<?php echo $itemQty; ?>" min="1" max="999" required>
                                        <button type="submit" class="btn-small">Update</button>
                                    </form>
                                </td>
                                <td>Rs<?php echo number_format($subtotal, 2); ?></td>
                                <td>
                                    <form action="cart.php" method="post" class="remove-form" onsubmit="return confirm('Remove this item from your cart?');">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?php echo escape((string)($item['id'] ?? '')); ?>">
                                        <button type="submit" class="btn-danger">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-summary">
                    <p><strong>Total: Rs<?php echo number_format($total, 2); ?></strong></p>
                    <a href="checkout.php" class="checkout-btn">Proceed to Checkout</a>
                    <a href="index.php" class="continue-shopping">Continue Shopping</a>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <div class="footer-content">
            <p>&copy; 2026 Miko Ecommerce. All rights reserved.</p>
            <nav class="footer-nav">
                <a href="about.php">About Us</a>
                <a href="contact.php">Contact</a>
                <a href="about.php#shipping">Shipping Info</a>
                <a href="about.php#returns">Returns</a>
            </nav>
        </div>
    </footer>
    <script src="script.js"></script>
</body>
</html>
