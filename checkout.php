<?php
session_start();
require __DIR__ . '/db.php';

if (empty($_SESSION['loggedin']) || empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit();
}

$currentUser = getUserById($_SESSION['user_id']);
$paymentMethods = PAYMENT_METHODS;
$message = '';
if (!empty($_GET['payment_error'])) {
    if ($_GET['payment_error'] === 'khalti_verification_failed') {
        $message = 'Khalti payment was not completed or was cancelled. Please try again or select Cash on Delivery.';
    } else {
        $message = 'Payment error: ' . htmlspecialchars((string)$_GET['payment_error'], ENT_QUOTES, 'UTF-8');
    }
}
$storedShipping = $_SESSION['shipping'] ?? [];

$shipping = [
    'name' => trim($_POST['name'] ?? $storedShipping['name'] ?? ($currentUser['full_name'] ?? $_SESSION['username'] ?? '')),
    'email' => trim($_POST['email'] ?? $storedShipping['email'] ?? ($currentUser['email'] ?? $_SESSION['email'] ?? '')),
    'phone' => trim($_POST['phone'] ?? $storedShipping['phone'] ?? ($currentUser['phone'] ?? '')),
    'address' => trim($_POST['address'] ?? $storedShipping['address'] ?? ($currentUser['address'] ?? '')),
    'city' => trim($_POST['city'] ?? $storedShipping['city'] ?? 'Kathmandu'),
    'state' => trim($_POST['state'] ?? $storedShipping['state'] ?? 'Bagmati'),
    'postal' => trim($_POST['postal'] ?? $storedShipping['postal'] ?? '44600'),
    'country' => trim($_POST['country'] ?? $storedShipping['country'] ?? 'Nepal'),
];
$selectedMethod = trim($_POST['payment_method'] ?? ($_SESSION['payment_method'] ?? 'cod'));

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$total = 0;
foreach ($cart as $item) {
    $total += parsePrice((string)($item['price'] ?? '0')) * (int)($item['quantity'] ?? 1);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$shipping['name'] || !$shipping['email'] || !$shipping['phone'] || !$shipping['address'] || !$shipping['city'] || !$shipping['postal'] || !$shipping['country']) {
        $message = 'Please fill in all shipping fields.';
    } elseif (!filter_var($shipping['email'], FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $shipping['phone'])) {
        $message = 'Please enter a valid phone number.';
    } elseif (!isset($paymentMethods[$selectedMethod])) {
        $message = 'Please select a valid payment method.';
    }

    if ($message === '') {
        $_SESSION['shipping'] = $shipping;
        $_SESSION['payment_method'] = $selectedMethod;

        // Also save profile info for future visits if currently blank
        if (!empty($currentUser) && empty($currentUser['phone'])) {
            updateUserProfile($_SESSION['user_id'], [
                'full_name' => $shipping['name'],
                'phone' => $shipping['phone'],
                'address' => $shipping['address'],
            ]);
        }

        $orderData = [
            'user_id' => $_SESSION['user_id'],
            'shipping' => $shipping,
            'payment_method' => $paymentMethods[$selectedMethod] ?? $selectedMethod,
            'status' => ($selectedMethod === 'cod') ? 'Confirmed' : 'Pending',
            'total' => $total,
            'currency' => STORE_CURRENCY,
            'items' => [],
        ];

        foreach ($cart as $item) {
            $unitP = parsePrice((string)($item['price'] ?? '0'));
            $qty = (int)($item['quantity'] ?? 1);
            $nameWithColor = $item['name'] ?? 'Handmade Item';
            if (!empty($item['color'])) {
                $nameWithColor .= ' (' . $item['color'] . ')';
            }
            $orderData['items'][] = [
                'id' => $item['id'] ?? '',
                'name' => $nameWithColor,
                'price' => $unitP,
                'quantity' => $qty,
                'subtotal' => $unitP * $qty,
            ];
        }

        if ($selectedMethod === 'stripe' && !str_contains(STRIPE_SECRET_KEY, 'YOUR_SECRET_KEY')) {
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http');
            $host = $_SERVER['HTTP_HOST'];
            $dir = rtrim(dirname($_SERVER['REQUEST_URI']), '/\\');
            $successUrl = "{$protocol}://{$host}{$dir}/order_success.php?session_id={CHECKOUT_SESSION_ID}";
            $cancelUrl = "{$protocol}://{$host}{$dir}/checkout.php";

            $checkoutSession = createStripeCheckoutSession($cart, $successUrl, $cancelUrl);
            if ($checkoutSession && isset($checkoutSession['id'], $checkoutSession['url'])) {
                $orderData['status'] = 'Pending Payment';
                $orderData['stripe_session_id'] = $checkoutSession['id'];
                $createdOrder = createOrder($orderData);
                $_SESSION['pending_order_id'] = $createdOrder['id'];
                header('Location: ' . $checkoutSession['url']);
                exit();
            }

            $message = 'Unable to start Stripe checkout. Processing standard order instead.';
        } elseif ($selectedMethod === 'khalti' && !str_contains(KHALTI_SECRET_KEY, 'YOUR_SECRET_KEY')) {
            $createdOrder = createOrder($orderData);
            $_SESSION['pending_order_id'] = $createdOrder['id'];

            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http');
            $host = $_SERVER['HTTP_HOST'];
            $dir = rtrim(dirname($_SERVER['REQUEST_URI']), '/\\');
            $returnUrl = "{$protocol}://{$host}{$dir}/khalti_verify.php";

            $customerInfo = [
                'name' => $shipping['name'] ?? 'Customer',
                'email' => $shipping['email'] ?? 'customer@example.com',
                'phone' => $shipping['phone'] ?? '9800000000',
            ];

            $khaltiPayment = initiateKhaltiPayment($cart, $total, $returnUrl, $createdOrder['id'], $customerInfo);
            if ($khaltiPayment && isset($khaltiPayment['payment_url'], $khaltiPayment['pidx'])) {
                $createdOrder['khalti_pidx'] = $khaltiPayment['pidx'];
                $createdOrder['status'] = 'Pending Payment';
                updateOrder($createdOrder);
                $_SESSION['pending_order_id'] = $createdOrder['id'];
                header('Location: ' . $khaltiPayment['payment_url']);
                exit();
            }

            $message = 'Unable to start Khalti checkout. Processing standard order instead.';
        }

        // Standard / COD / Test order creation
        $createdOrder = createOrder($orderData);
        unset($_SESSION['cart']);
        header('Location: order_success.php?order_id=' . urlencode($createdOrder['id']));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Miko</title>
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
                    <a href="admin.php">Admin Panel</a>
                <?php endif; ?>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="checkout-page">
        <h2>Secure Checkout</h2>
        <?php if ($message): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo escape($message); ?>
            </div>
        <?php endif; ?>

        <section class="checkout-grid">
            <div class="checkout-form-card">
                <h3>Shipping Address</h3>
                <form method="post" action="checkout.php">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" value="<?php echo escape($shipping['name']); ?>" required>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo escape($shipping['email']); ?>" required>

                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo escape($shipping['phone']); ?>" required>

                    <label for="address">Street Address</label>
                    <input type="text" id="address" name="address" value="<?php echo escape($shipping['address']); ?>" required>

                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?php echo escape($shipping['city']); ?>" required>

                    <label for="state">State / Province</label>
                    <input type="text" id="state" name="state" value="<?php echo escape($shipping['state']); ?>">

                    <label for="postal">Postal Code</label>
                    <input type="text" id="postal" name="postal" value="<?php echo escape($shipping['postal']); ?>" required>

                    <label for="country">Country</label>
                    <input type="text" id="country" name="country" value="<?php echo escape($shipping['country']); ?>" required>

                    <h3>Payment Method</h3>
                    <?php foreach ($paymentMethods as $key => $label): ?>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="<?php echo escape($key); ?>" <?php echo $selectedMethod === $key ? 'checked' : ''; ?>>
                            <?php echo escape($label); ?>
                        </label>
                    <?php endforeach; ?>

                    <button type="submit">Place Order</button>
                </form>
            </div>

            <aside class="checkout-summary">
                <h3>Order Summary</h3>
                <ul class="summary-items">
                    <?php foreach ($cart as $item): ?>
                        <li>
                            <span><?php echo escape($item['name']); ?> × <?php echo escape((string)$item['quantity']); ?></span>
                            <strong>Rs<?php echo escape(formatCurrency(parsePrice($item['price']) * $item['quantity'])); ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="summary-total">
                    <span>Total</span>
                    <strong>Rs<?php echo escape(formatCurrency($total)); ?></strong>
                </div>
            </aside>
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
