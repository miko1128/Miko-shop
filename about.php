<?php
session_start();

$loggedIn = !empty($_SESSION['loggedin']);
$isAdmin = !empty($_SESSION['is_admin']);

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cItem) {
        $cartCount += max(1, (int)($cItem['quantity'] ?? 1));
    }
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
    <title>About Us - Miko</title>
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
                <a href="cart.php">🛒 Cart<span id="cartCount"><?php echo $cartCount > 0 ? " ($cartCount)" : ''; ?></span></a>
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

    <main class="detail-page" style="max-width: 900px; margin: 2rem auto; padding: 0 1.5rem;">
        <section class="auth-card" style="margin-bottom: 2rem;">
            <h2 style="color: #274067; margin-bottom: 1rem;">About Miko</h2>
            <p style="line-height: 1.8; color: #475569; font-size: 1.05rem;">Miko is a handmade accessories and lifestyle shop dedicated to cute, pastel, and cozy designs. We blend artisan crochet craftsmanship with everyday essentials for everyone who cherishes soft, thoughtful living.</p>
            <p style="line-height: 1.8; color: #475569; font-size: 1.05rem;">From delicate bouquets, stylish tote bags, and charming jewelry to cozy anime-inspired scarves, every single item in our collection is created with immense passion, precision, and care.</p>
        </section>

        <section id="shipping" class="auth-card" style="margin-bottom: 2rem;">
            <h3 style="color: #274067; margin-bottom: 1rem;">📦 Shipping & Delivery Policy</h3>
            <p style="line-height: 1.8; color: #475569;">We deliver all across Nepal and partner with reliable local courier networks.</p>
            <ul style="line-height: 1.8; color: #475569; padding-left: 1.5rem;">
                <li><strong>Inside Kathmandu Valley:</strong> Delivered within 1–2 business days (Rs100).</li>
                <li><strong>Outside Kathmandu Valley:</strong> Delivered within 3–5 business days (Rs150).</li>
                <li><strong>Free Shipping:</strong> On all orders above Rs3,000!</li>
                <li><strong>Packaging:</strong> Every order arrives safely packed in our signature aesthetic pastel mailer with cute stickers.</li>
            </ul>
        </section>

        <section id="returns" class="auth-card">
            <h3 style="color: #274067; margin-bottom: 1rem;">🔄 Returns & Exchange Policy</h3>
            <p style="line-height: 1.8; color: #475569;">Customer happiness is our top priority. If there is any defect or damage upon arrival:</p>
            <ul style="line-height: 1.8; color: #475569; padding-left: 1.5rem;">
                <li>Notify us via our <a href="contact.php" style="color: #5391d1; font-weight: 600;">Contact Form</a> within 7 days of receiving your package.</li>
                <li>Items must remain unworn, unused, and in their original packaging.</li>
                <li>Replacements or refunds will be processed promptly once verified.</li>
            </ul>
        </section>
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
