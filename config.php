<?php

// Replace these values with your Stripe test keys.
// For local development, use Stripe test keys only.

if (!defined('STRIPE_PUBLISHABLE_KEY')) {
    define('STRIPE_PUBLISHABLE_KEY', 'pk_test_YOUR_PUBLISHABLE_KEY');
}
if (!defined('STRIPE_SECRET_KEY')) {
    define('STRIPE_SECRET_KEY', 'sk_test_YOUR_SECRET_KEY');
}

// Khalti payment gateway credentials
if (!defined('KHALTI_PUBLIC_KEY')) {
    define('KHALTI_PUBLIC_KEY', '0e7a4acef6194e0fb9b6c8feb62b1fa9');
}
if (!defined('KHALTI_SECRET_KEY')) {
    define('KHALTI_SECRET_KEY', 'efe3e06afb1e477baba936ca3886b841');
}
if (!defined('KHALTI_SANDBOX')) {
    define('KHALTI_SANDBOX', false); // Set to false for Live Production Mode
}

// Default currency used for prices and payments.
if (!defined('STORE_CURRENCY')) {
    define('STORE_CURRENCY', 'usd');
}

// Supported payment methods for checkout.
if (!defined('PAYMENT_METHODS')) {
    define('PAYMENT_METHODS', [
        'stripe' => 'Stripe (Test Mode)',
        'khalti' => 'Khalti',
        'esewa' => 'eSewa',
        'cod' => 'Cash on Delivery',
    ]);
}

// MySQL / phpMyAdmin configuration
// Set USE_MYSQL to true to enable database-backed storage.
if (!defined('USE_MYSQL')) {
    define('USE_MYSQL', true);
}
if (!defined('DB_HOST')) {
    define('DB_HOST', '127.0.0.1');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', 3306);
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'miko_db');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}
