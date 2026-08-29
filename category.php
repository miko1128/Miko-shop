<?php
session_start();
require __DIR__ . '/db.php';

$category = trim($_GET['category'] ?? '');
$subcategory = trim($_GET['subcategory'] ?? '');

$products = loadProducts();
$categories = loadCategories();

$items = [];
$subcategoriesList = [];

foreach ($products as $product) {
    $pCat = $product['category'] ?? '';
    $pSub = $product['subcategory'] ?? '';

    if ($category === '' || strcasecmp($pCat, $category) === 0) {
        if ($pSub !== '' && !in_array($pSub, $subcategoriesList, true)) {
            $subcategoriesList[] = $pSub;
        }

        if ($subcategory === '' || strcasecmp($pSub, $subcategory) === 0) {
            $items[] = $product;
        }
    }
}

$pageTitle = $subcategory ? $subcategory : ($category ? $category : 'All Categories');
$loggedIn = !empty($_SESSION['loggedin']);
$isAdmin = !empty($_SESSION['is_admin']);

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cItem) {
        $cartCount += max(1, (int)($cItem['quantity'] ?? 1));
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
    <title><?php echo escape($pageTitle); ?> - Miko</title>
    <link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>">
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

    <main class="category-detail">
        <section class="breadcrumb">
            <p>
                <a href="index.php" style="color: #5391d1; text-decoration: none;">Home</a> &raquo; 
                <?php if ($category): ?>
                    <a href="category.php?category=<?php echo urlencode($category); ?>" style="color: #5391d1; text-decoration: none;"><?php echo escape($category); ?></a>
                <?php else: ?>
                    <span>All Products</span>
                <?php endif; ?>
                <?php if ($subcategory): ?>
                    &raquo; <span><?php echo escape($subcategory); ?></span>
                <?php endif; ?>
            </p>
        </section>

        <h2><?php echo escape($pageTitle); ?></h2>
        <p class="category-intro">Browse our handcrafted collection of <?php echo escape(strtolower($pageTitle)); ?> in soft pastel hues.</p>

        <?php if (!empty($subcategoriesList) && count($subcategoriesList) > 1): ?>
            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; margin-bottom: 2rem;">
                <a href="category.php?category=<?php echo urlencode($category); ?>" class="pagination-link <?php echo $subcategory === '' ? 'active' : ''; ?>" style="text-decoration: none; padding: 0.5rem 1rem; font-size: 0.9rem;">All <?php echo escape($category ?: 'Products'); ?></a>
                <?php foreach ($subcategoriesList as $sub): ?>
                    <a href="category.php?category=<?php echo urlencode($category); ?>&subcategory=<?php echo urlencode($sub); ?>" class="pagination-link <?php echo strcasecmp($subcategory, $sub) === 0 ? 'active' : ''; ?>" style="text-decoration: none; padding: 0.5rem 1rem; font-size: 0.9rem;">
                        <?php echo escape($sub); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($items)): ?>
            <p class="empty-cart">No products found in this category right now. <a href="index.php">Browse all items</a>.</p>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($items as $product): ?>
                    <div class="product-card">
                        <a class="product-image-link" href="product.php?id=<?php echo urlencode($product['id']); ?>">
                            <?php if (!empty($product['image'])): ?>
                                <div class="product-image">
                                    <img src="<?php echo escape($product['image']); ?>" alt="<?php echo escape($product['name']); ?>" onerror="this.style.display='none'">
                                </div>
                            <?php else: ?>
                                <div class="product-image placeholder">No photo</div>
                            <?php endif; ?>
                        </a>
                        <div class="product-info">
                            <h3><?php echo escape($product['name']); ?></h3>
                            <p class="product-price"><?php echo escape($product['price']); ?></p>
                            <p class="product-desc"><?php echo escape($product['description'] ?? ''); ?></p>
                            <form action="cart.php" method="post" class="add-cart-form">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?php echo escape($product['id']); ?>">
                                <input type="hidden" name="product_name" value="<?php echo escape($product['name']); ?>">
                                <input type="hidden" name="product_price" value="<?php echo escape($product['price']); ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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
    <script src="script.js?v=<?php echo filemtime(__DIR__ . '/script.js'); ?>"></script>
</body>
</html>
