<?php
session_start();
require __DIR__ . '/db.php';

// Allow only local requests for safety
$allowed = ['127.0.0.1', '::1', 'localhost'];
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, $allowed, true)) {
    http_response_code(403);
    echo "Access denied. This tool is only available on the local machine.";
    exit();
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if ($email === '' || $password === '') {
        $message = 'Email and new password are required.';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        if (defined('USE_MYSQL') && USE_MYSQL) {
            try {
                $pdo = getPDO();
                $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $stmt->execute([':email' => $email]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $stmt = $pdo->prepare('UPDATE users SET password = :password WHERE email = :email');
                    $stmt->execute([':password' => $hashed, ':email' => $email]);
                    $message = 'Password updated successfully.';
                } else {
                    $message = 'User not found.';
                }
            } catch (Exception $e) {
                $message = 'Database error: ' . $e->getMessage();
            }
        } else {
            // JSON file fallback
            $users = loadUsers();
            $found = false;
            foreach ($users as &$u) {
                if (isset($u['email']) && $u['email'] === $email) {
                    $u['password'] = $hashed;
                    $found = true;
                    break;
                }
            }
            if ($found) {
                saveUsers($users);
                $message = 'Password updated successfully (file storage).';
            } else {
                $message = 'User not found.';
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reset Admin Password (Local)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { padding: 2rem; }
        .reset-card { max-width: 520px; margin: 2rem auto; padding: 1.5rem; border-radius: 12px; background: white; }
        label { display:block; margin-top: 0.8rem; font-weight:700; }
        input { width:100%; padding:0.8rem; margin-top:0.4rem; border-radius:8px; border:1px solid #ddd; }
        button { margin-top:1rem; }
    </style>
</head>
<body>
    <main>
        <section class="reset-card">
            <h2>Reset User Password (Local)</h2>
            <?php if ($message): ?>
                <div class="alert"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <form method="post" action="reset_admin.php">
                <label for="email">User Email</label>
                <input id="email" name="email" type="email" required placeholder="admin@mikoshop.test">

                <label for="password">New Password</label>
                <input id="password" name="password" type="password" required placeholder="New strong password">

                <button type="submit" class="btn btn-primary">Set Password</button>
            </form>
            <p style="margin-top:1rem;color:#666;font-size:0.9rem;">Note: This page is restricted to local requests only for safety.</p>
        </section>
    </main>
</body>
</html>
