<?php
session_start();
require __DIR__ . '/db.php';

if (!empty($_SESSION['loggedin'])) {
    if (!empty($_SESSION['is_admin'])) {
        header('Location: admin.php');
    } else {
        header('Location: index.php');
    }
    exit();
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $message = 'Please enter both email and password.';
    } else {
        $user = authenticateUser($email, $password);
        if ($user) {
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['is_admin'] = !empty($user['is_admin']);
            if (!empty($user['is_admin'])) {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit();
        } else {
            $message = 'Invalid credentials. Please check your email and password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Miko</title>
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
                <a href="login.php">Login</a>
                <a href="signup.php">Sign Up</a>
            </nav>
        </div>
    </header>

    <main class="auth-page">
        <div class="auth-card">
            <h2>Login to Your Account</h2>
            <?php if ($message): ?>
                <div class="alert alert-error">
                    <strong>Error:</strong> <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="post" novalidate>
                <div class="form-group">
                    <label for="email">Email Address:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required autocomplete="email" placeholder="your@email.com">
                </div>

                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </div>

                <button type="submit" class="btn btn-primary">Sign In</button>
            </form>
            
            <div class="auth-divider">or</div>
            <p class="auth-link">New to Miko? <a href="signup.php" class="link-primary">Create an account</a></p>
            <p class="auth-link"><a href="admin_login.php" class="link-primary">Admin Portal Login</a></p>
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
