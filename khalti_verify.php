<?php
session_start();
require __DIR__ . '/db.php';

$pidx = trim($_GET['pidx'] ?? '');
$transactionId = trim($_GET['transaction_id'] ?? '');
$amount = trim($_GET['amount'] ?? '');

if (empty($pidx)) {
    header('Location: checkout.php');
    exit();
}

// Get the order with this pidx
$order = getOrderByKhaltiPidx($pidx);
if (!$order) {
    // If order not found by pidx, try to get the pending order
    if (!empty($_SESSION['pending_order_id'])) {
        $order = getOrderById($_SESSION['pending_order_id']);
    }
}

if (!$order) {
    header('Location: checkout.php');
    exit();
}

// Verify the payment with Khalti
$verificationResult = verifyKhaltiPayment($pidx);

if ($verificationResult && ($verificationResult['status'] ?? '') === 'Completed') {
    // Payment verified successfully
    $order['status'] = 'Paid';
    $order['khalti_transaction_id'] = $verificationResult['transaction_id'] ?? $transactionId;
    $order['khalti_pidx'] = $pidx;
    updateOrder($order);
    unset($_SESSION['cart']);
    unset($_SESSION['pending_order_id']);
    
    // Redirect to success page with order ID
    header('Location: order_success.php?order_id=' . urlencode($order['id']) . '&pidx=' . urlencode($pidx));
    exit();
} else {
    // Payment verification failed
    if ($order) {
        $order['status'] = 'Payment Failed';
        updateOrder($order);
    }
    
    // Redirect back to checkout with error message
    header('Location: checkout.php?payment_error=khalti_verification_failed');
    exit();
}
