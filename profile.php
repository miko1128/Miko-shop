<?php
session_start();
require __DIR__ . '/db.php';

if (empty($_SESSION['loggedin']) || empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user = getUserById($_SESSION['user_id']);
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'profile';
    if ($mode === 'profile') {
        $updated = updateUserProfile($_SESSION['user_id'], [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
        ]);
        $message = $updated ? 'Profile updated.' : 'Unable to update profile.';
        $messageType = $updated ? 'success' : 'error';
    }

    if ($mode === 'password') {
        $currentPassword = trim($_POST['current_password'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');
        if ($newPassword !== $confirmPassword) {
            $message = 'New passwords do not match.';
            $messageType = 'error';
        } elseif (strlen($newPassword) < 6) {
            $message = 'New password must be at least 6 characters.';
            $messageType = 'error';
        } elseif ($user && password_verify($currentPassword, $user['password'] ?? '')) {
            $updated = updateUserPassword($_SESSION['user_id'], $newPassword);
            $message = $updated ? 'Password changed.' : 'Unable to change password.';
            $messageType = $updated ? 'success' : 'error';
        } else {
            $message = 'Current password is incorrect.';
            $messageType = 'error';
        }
    }

    $user = getUserById($_SESSION['user_id']);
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
    <title>My Profile - Miko</title>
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

    <main class="auth-page">
        <div class="auth-card">
            <div class="profile-avatar">
                <?php if (!empty($user['full_name'])): ?>
                    <?php echo strtoupper(substr($user['full_name'],0,1)); ?>
                <?php else: ?>
                    <?php echo strtoupper(substr($user['username'] ?? 'U',0,1)); ?>
                <?php endif; ?>
            </div>
            <div>
                <h2>My Account Profile</h2>
                <p style="color: #64748b; margin-bottom: 1rem;">Account: <strong><?php echo escape($user['username'] ?? ''); ?></strong> — <?php echo escape($user['email'] ?? ''); ?></p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo escape($messageType === 'success' ? 'success' : 'error'); ?>" style="margin-bottom: 1.5rem;">
                    <strong><?php echo $messageType === 'success' ? '✨ Success!' : '⚠️ Notice:'; ?></strong> <?php echo escape($message); ?>
                </div>
            <?php endif; ?>

            <form action="profile.php" method="post" style="margin-bottom: 2rem;">
                <input type="hidden" name="mode" value="profile">
                <h3 style="color: #274067; margin-bottom: 1rem; font-size: 1.15rem;">Contact & Shipping Info</h3>

                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo escape($user['full_name'] ?? ''); ?>" placeholder="Your full name">

                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" value="<?php echo escape($user['phone'] ?? ''); ?>" placeholder="98XXXXXXXX">

                <label for="address">Default Shipping Address</label>
                <textarea id="address" name="address" rows="3" placeholder="Street, City, Area"><?php echo escape($user['address'] ?? ''); ?></textarea>

                <button type="submit" class="btn btn-primary">Save Profile Changes</button>
            </form>

            <hr style="border: none; border-top: 1px solid rgba(135,175,214,0.3); margin: 2rem 0;">

            <form action="profile.php" method="post">
                <input type="hidden" name="mode" value="password">
                <h3 style="color: #274067; margin-bottom: 1rem; font-size: 1.15rem;">Change Password</h3>

                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required>

                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required placeholder="Minimum 6 characters">

                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.8rem;">Update Password</button>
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
