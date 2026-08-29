<?php
session_start();
require __DIR__ . '/db.php';

$loggedIn = !empty($_SESSION['loggedin']);
$isAdmin = !empty($_SESSION['is_admin']);

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cItem) {
        $cartCount += max(1, (int)($cItem['quantity'] ?? 1));
    }
}

$currentUser = ($loggedIn && !empty($_SESSION['user_id'])) ? getUserById($_SESSION['user_id']) : null;
$defaultName = $currentUser['full_name'] ?? $_SESSION['username'] ?? '';
$defaultEmail = $currentUser['email'] ?? $_SESSION['email'] ?? '';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $body = trim($_POST['message'] ?? '');

    if (!$name || !$email || !$body) {
        $message = 'Please fill in your name, email, and message.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } else {
        $saved = saveContactMessage([
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $body,
        ]);
        $message = $saved ? 'Thank you! Your message was sent successfully. We will reply shortly.' : 'Your message could not be saved right now. Please try again.';
        $messageType = $saved ? 'success' : 'error';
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
    <title>Contact Us - Miko</title>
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

    <main class="auth-page">
        <div class="auth-card">
            <h2>Contact Us</h2>
            <p style="color: #64748b; margin-bottom: 1.5rem; text-align: center;">Have a custom order request or question? We'd love to hear from you!</p>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo escape($messageType === 'success' ? 'success' : 'error'); ?>" style="margin-bottom: 1.5rem;">
                    <strong><?php echo $messageType === 'success' ? '✨ Success!' : '⚠️ Notice:'; ?></strong> <?php echo escape($message); ?>
                </div>
            <?php endif; ?>

            <form action="contact.php" method="post">
                <label for="name">Your Name</label>
                <input type="text" id="name" name="name" value="<?php echo escape($_POST['name'] ?? $defaultName); ?>" required>

                <label for="email">Your Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo escape($_POST['email'] ?? $defaultEmail); ?>" required>

                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" value="<?php echo escape($_POST['subject'] ?? ''); ?>" placeholder="Custom crochet inquiry, order question, etc.">

                <label for="message">Your Message</label>
                <textarea id="message" name="message" rows="5" required placeholder="Write your message here..."><?php echo escape($_POST['message'] ?? ''); ?></textarea>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Send Message</button>
            </form>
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
