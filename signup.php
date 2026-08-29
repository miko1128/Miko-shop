<?php
session_start();
require __DIR__ . '/db.php';

if (!empty($_SESSION['loggedin'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (!$username || !$password || !$confirmPassword || !$email) {
        $message = 'All fields are required.';
        $messageType = 'error';
    } elseif (strlen($username) < 3) {
        $message = 'Username must be at least 3 characters long.';
        $messageType = 'error';
    } elseif (strlen($password) < 6) {
        $message = 'Password must be at least 6 characters long.';
        $messageType = 'error';
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } else {
        if (userExists($username, $email)) {
            $message = 'Username or email already exists.';
            $messageType = 'error';
        } else {
            if (registerUser($username, $email, $password)) {
                $message = 'Account created successfully! You can now <a href="login.php">login</a>.';
                $messageType = 'success';
            } else {
                $message = 'Error creating account. Please try again.';
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Miko</title>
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
            <h2>Create Your Account</h2>
            <?php if ($message): ?>
                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">
                    <?php if ($messageType === 'success'): ?>
                        <strong>Success!</strong> <?php echo $message; ?>
                    <?php else: ?>
                        <strong>Error:</strong> <?php echo htmlspecialchars($message); ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <form action="signup.php" method="post" novalidate>
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required minlength="3" maxlength="30" placeholder="Choose a username">
                    <small>3-30 characters, letters and numbers only</small>
                </div>

                <div class="form-group">
                    <label for="email">Email Address:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required autocomplete="email" placeholder="your@email.com">
                </div>

                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required minlength="6" placeholder="At least 6 characters">
                    <small>Minimum 6 characters recommended</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6" placeholder="Re-enter your password">
                </div>

                <button type="submit" class="btn btn-primary">Create Account</button>
            </form>
            
            <div class="auth-divider">or</div>
            <p class="auth-link">Already have an account? <a href="login.php" class="link-primary">Sign in here</a></p>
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
