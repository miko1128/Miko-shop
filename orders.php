<?php
session_start();
require __DIR__ . '/db.php';

if (empty($_SESSION['loggedin']) || empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$orders = getOrdersByUserId($userId);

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
    <title>My Orders - Miko</title>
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
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="orders-page">
        <h2>My Order History</h2>

        <?php if (empty($orders)): ?>
            <p class="empty-cart">You don't have any orders yet. <a href="index.php" style="color: #4a77d4; font-weight: 600;">Start shopping</a> and place your first order!</p>
        <?php else: ?>
            <div class="orders-table-wrap">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Items</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong><?php echo escape($order['id']); ?></strong></td>
                                <td><?php echo escape($order['created_at']); ?></td>
                                <td><strong>Rs<?php echo escape(formatCurrency($order['total'])); ?></strong></td>
                                <td><?php echo escape($order['payment_method'] ?? 'N/A'); ?></td>
                                <td>
                                    <span style="display:inline-block; padding: 0.2rem 0.6rem; border-radius: 6px; font-weight: 600; font-size: 0.85rem; <?php echo strtolower($order['status'] ?? '') === 'delivered' || strtolower($order['status'] ?? '') === 'confirmed' || strtolower($order['status'] ?? '') === 'paid' ? 'background: #e8f5e9; color: #2e7d32;' : 'background: #fff3e0; color: #e65100;'; ?>">
                                        <?php echo escape($order['status'] ?? 'Pending'); ?>
                                    </span>
                                </td>
                                <td>
                                    <ul style="list-style: none; padding-left: 0; margin: 0;">
                                        <?php foreach ($order['items'] as $item): ?>
                                            <li><?php echo escape($item['name']); ?> × <?php echo escape((string)$item['quantity']); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
