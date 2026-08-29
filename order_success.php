<?php
session_start();
require __DIR__ . '/db.php';

$order = null;
$orderId = trim($_GET['order_id'] ?? '');
$sessionId = trim($_GET['session_id'] ?? '');
$pidx = trim($_GET['pidx'] ?? '');

if ($orderId !== '') {
    $order = getOrderById($orderId);
}

if (!$order && $sessionId !== '') {
    $order = getOrderByStripeSessionId($sessionId);
    if ($order && ($order['status'] ?? '') !== 'Paid') {
        $order['status'] = 'Paid';
        updateOrder($order);
        unset($_SESSION['cart']);
        unset($_SESSION['pending_order_id']);
    }
}

if (!$order && $pidx !== '') {
    $order = getOrderByKhaltiPidx($pidx);
    if ($order && ($order['status'] ?? '') !== 'Paid') {
        $verificationResult = verifyKhaltiPayment($pidx);
        if ($verificationResult && ($verificationResult['status'] ?? '') === 'Completed') {
            $order['status'] = 'Paid';
            $order['khalti_transaction_id'] = $verificationResult['transaction_id'] ?? '';
            updateOrder($order);
            unset($_SESSION['cart']);
            unset($_SESSION['pending_order_id']);
        } else {
            $order['status'] = 'Payment Failed';
            updateOrder($order);
        }
    }
}

if (!$order) {
    header('Location: index.php');
    exit();
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed - Miko</title>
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
                <a href="orders.php">My Orders</a>
                <?php if (!empty($_SESSION['is_admin'])): ?>
                    <a href="admin.php">Admin</a>
                <?php endif; ?>
                <?php if (!empty($_SESSION['loggedin'])): ?>
                    <a href="profile.php">Profile</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="order-success-page">
        <h2>💖 Thank you for your order!</h2>
        <p style="color: #4a77d4; font-weight: 600;">Your handmade items are being lovingly packed.</p>

        <section class="order-summary-card">
            <h3>Order Invoice & Details</h3>
            <p><strong>Order ID:</strong> <?php echo escape($order['id']); ?></p>
            <p><strong>Status:</strong> <span style="display:inline-block; padding: 0.2rem 0.6rem; border-radius: 6px; background: #e8f5e9; color: #2e7d32; font-weight: 600;"><?php echo escape($order['status'] ?? 'Confirmed'); ?></span></p>
            <p><strong>Payment Method:</strong> <?php echo escape($order['payment_method'] ?? 'Cash on Delivery'); ?></p>
            <p><strong>Total:</strong> <strong>Rs<?php echo escape(formatCurrency((float)$order['total'])); ?></strong></p>
            <p><strong>Placed on:</strong> <?php echo escape($order['created_at'] ?? ''); ?></p>

            <h4 style="margin-top: 1.5rem; color: #274067;">Shipping Address</h4>
            <p><?php echo escape($order['shipping']['name'] ?? ''); ?><br>
                <?php echo escape($order['shipping']['address'] ?? ''); ?><br>
                <?php echo escape($order['shipping']['city'] ?? ''); ?>, <?php echo escape($order['shipping']['state'] ?? ''); ?> <?php echo escape($order['shipping']['postal'] ?? ''); ?><br>
                <?php echo escape($order['shipping']['country'] ?? ''); ?><br>
                <strong>Email:</strong> <?php echo escape($order['shipping']['email'] ?? ''); ?><br>
                <strong>Phone:</strong> <?php echo escape($order['shipping']['phone'] ?? ''); ?></p>

            <h4 style="margin-top: 1.5rem; color: #274067;">Items Purchased</h4>
            <ul style="list-style: none; padding-left: 0;">
                <?php foreach ($order['items'] as $item): ?>
                    <li style="padding: 0.4rem 0; border-bottom: 1px dashed rgba(135,175,214,0.3);">
                        <strong><?php echo escape($item['name']); ?></strong> × <?php echo escape((string)$item['quantity']); ?> — 
                        <span style="color: #274067; font-weight: 600;">Rs<?php echo escape(formatCurrency((float)$item['subtotal'])); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <div style="margin-top: 2rem; display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="index.php" class="continue-shopping" style="text-decoration: none;">Continue Shopping</a>
            <a href="orders.php" class="detail-button" style="text-decoration: none; padding: 0.7rem 1.4rem;">View All Orders</a>
        </div>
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
