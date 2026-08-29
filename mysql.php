<?php

require_once __DIR__ . '/config.php';

function getPDO()
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        // If DB does not exist, attempt to create it when using root like access
        throw $e;
    }

    return $pdo;
}

function initDatabase()
{
    if (!USE_MYSQL) {
        return;
    }

    // Create tables if they don't exist
    $pdo = null;
    try {
        $pdo = getPDO();
    } catch (PDOException $e) {
        // Try connecting to server without DB and create the DB
        $dsnHost = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DB_HOST, DB_PORT);
        $tmp = new PDO($dsnHost, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $tmp->exec('CREATE DATABASE IF NOT EXISTS ' . preg_replace('/[^a-zA-Z0-9_]/', '', DB_NAME) . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
        $pdo = getPDO();
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id VARCHAR(64) PRIMARY KEY,
        username VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        is_admin TINYINT(1) DEFAULT 0,
        full_name VARCHAR(150) DEFAULT NULL,
        phone VARCHAR(30) DEFAULT NULL,
        address TEXT DEFAULT NULL,
        wishlist TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id VARCHAR(64) PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(100) NOT NULL UNIQUE,
        description TEXT DEFAULT NULL,
        image VARCHAR(255) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id VARCHAR(64) PRIMARY KEY,
        category VARCHAR(100),
        subcategory VARCHAR(100),
        name VARCHAR(255) NOT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        image VARCHAR(255) DEFAULT NULL,
        images TEXT DEFAULT NULL,
        description TEXT DEFAULT NULL,
        rating FLOAT DEFAULT NULL,
        badge VARCHAR(100) DEFAULT NULL,
        colors TEXT DEFAULT NULL,
        stock INT DEFAULT 0,
        availability VARCHAR(50) DEFAULT 'In Stock',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS cart_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(64) NOT NULL,
        product_id VARCHAR(64) NOT NULL,
        product_name VARCHAR(255) NOT NULL,
        product_price DECIMAL(10,2) DEFAULT 0,
        quantity INT DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_user_product (user_id, product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id VARCHAR(64) PRIMARY KEY,
        user_id VARCHAR(64) DEFAULT NULL,
        shipping TEXT DEFAULT NULL,
        payment_method VARCHAR(100) DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'Pending',
        total DECIMAL(10,2) DEFAULT 0,
        currency VARCHAR(10) DEFAULT NULL,
        stripe_session_id VARCHAR(255) DEFAULT NULL,
        khalti_pidx VARCHAR(255) DEFAULT NULL,
        khalti_transaction_id VARCHAR(255) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id VARCHAR(64) NOT NULL,
        product_id VARCHAR(64) DEFAULT NULL,
        name VARCHAR(255) DEFAULT NULL,
        price DECIMAL(10,2) DEFAULT 0,
        quantity INT DEFAULT 1,
        subtotal DECIMAL(10,2) DEFAULT 0,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id VARCHAR(64) PRIMARY KEY,
        order_id VARCHAR(64) NOT NULL,
        method VARCHAR(100) DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'Pending',
        amount DECIMAL(10,2) DEFAULT 0,
        currency VARCHAR(10) DEFAULT NULL,
        transaction_id VARCHAR(255) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        subject VARCHAR(150) DEFAULT NULL,
        message TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
        id VARCHAR(64) PRIMARY KEY,
        product_id VARCHAR(64) NOT NULL,
        user_id VARCHAR(64) DEFAULT NULL,
        username VARCHAR(100) NOT NULL,
        rating INT NOT NULL DEFAULT 5,
        comment TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Migration helper for existing tables
    $migrations = [
        "ALTER TABLE products ADD COLUMN IF NOT EXISTS availability VARCHAR(50) DEFAULT 'In Stock'",
        "ALTER TABLE products ADD COLUMN IF NOT EXISTS images TEXT DEFAULT NULL",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(150) DEFAULT NULL",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(30) DEFAULT NULL",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS address TEXT DEFAULT NULL",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS wishlist TEXT DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS stripe_session_id VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS khalti_pidx VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS khalti_transaction_id VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE categories ADD COLUMN IF NOT EXISTS image VARCHAR(255) DEFAULT NULL",
    ];

    foreach ($migrations as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Exception $e) {
            // ignore if already exists or syntax variation
        }
    }

    return true;
}

// Initialize DB on include
try {
    initDatabase();
} catch (Exception $e) {
    // Fail silently — the app will fall back to file storage when possible.
}
