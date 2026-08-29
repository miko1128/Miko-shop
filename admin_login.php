<?php
session_start();
require __DIR__ . '/db.php';

if (!empty($_SESSION['loggedin']) && !empty($_SESSION['is_admin'])) {
    header('Location: admin.php');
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
        if ($user && !empty($user['is_admin'])) {
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['is_admin'] = true;
            header('Location: admin.php');
            exit();
        }

        $message = 'Invalid admin credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Miko</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="auth-page">
        <div class="auth-card">
            <h2>Admin Login</h2>
            <?php if ($message): ?>
                <div class="alert alert-error"><strong>Error:</strong> <?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <form action="admin_login.php" method="post" novalidate>
                <div class="form-group">
                    <label for="email">Admin Email</label>
                    <input type="email" id="email" name="email" required autocomplete="email" placeholder="admin@email.com">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </div>
                <button type="submit" class="btn btn-primary">Sign In</button>
            </form>
            <p class="auth-link"><a href="login.php" class="link-primary">Customer login</a></p>
        </div>
    </main>
    <script src="script.js"></script>
</body>
</html>
