<?php
session_start();
require __DIR__ . '/db.php';

$productId = trim($_GET['id'] ?? '');
$products = loadProducts();
$product = null;
foreach ($products as $item) {
    if (($item['id'] ?? '') === $productId) {
        $product = $item;
        break;
    }
}

if (!$product) {
    header('Location: index.php');
    exit();
}

$loggedIn = !empty($_SESSION['loggedin']);
$isAdmin = !empty($_SESSION['is_admin']);

// Cart count
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cItem) {
        $cartCount += max(1, (int)($cItem['quantity'] ?? 1));
    }
}

// Track recently viewed products
$recentlyViewed = $_SESSION['recently_viewed'] ?? [];
if (!in_array($productId, $recentlyViewed, true)) {
    array_unshift($recentlyViewed, $productId);
    $recentlyViewed = array_slice($recentlyViewed, 0, 5);
    $_SESSION['recently_viewed'] = $recentlyViewed;
}

$message = '';
$reviews = getReviewsByProductId($productId);
$isWishlisted = false;
if ($loggedIn && !empty($_SESSION['user_id'])) {
    $wishlist = getWishlistForUser($_SESSION['user_id']);
    $isWishlisted = in_array($productId, $wishlist, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_wishlist' && $loggedIn && !empty($_SESSION['user_id'])) {
        if ($isWishlisted) {
            removeWishlistItem($_SESSION['user_id'], $productId);
            $message = 'Removed from wishlist.';
            $isWishlisted = false;
        } else {
            addWishlistItem($_SESSION['user_id'], $productId);
            $message = 'Added to wishlist.';
            $isWishlisted = true;
        }
    }

    if ($action === 'add_review' && $loggedIn && !empty($_SESSION['user_id'])) {
        $rating = min(5, max(1, (int)($_POST['rating'] ?? 0)));
        $comment = trim($_POST['comment'] ?? '');
        if ($rating > 0 && $comment !== '') {
            addReview($productId, $_SESSION['user_id'], $_SESSION['username'], $rating, $comment);
            $reviews = getReviewsByProductId($productId);
            $message = 'Thank you! Your review has been submitted.';
        } else {
            $message = 'Please add a rating and a comment.';
        }
    }
}

$reviewCount = count($reviews);
$averageRating = $reviewCount ? array_sum(array_column($reviews, 'rating')) / $reviewCount : 0.0;

// Related products
$relatedProducts = [];
foreach ($products as $p) {
    if (($p['id'] ?? '') !== $productId && (($p['category'] ?? '') === ($product['category'] ?? '') || ($p['subcategory'] ?? '') === ($product['subcategory'] ?? ''))) {
        $relatedProducts[] = $p;
        if (count($relatedProducts) >= 4) {
            break;
        }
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
    <title><?php echo escape($product['name']); ?> - Miko</title>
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

    <main class="detail-page">
        <section class="product-detail">
            <?php
                $allImages = [];
                if (!empty($product['image'])) {
                    $allImages[] = $product['image'];
                }
                if (!empty($product['images']) && is_array($product['images'])) {
                    foreach ($product['images'] as $gImg) {
                        if (!in_array($gImg, $allImages, true)) {
                            $allImages[] = $gImg;
                        }
                    }
                }
            ?>
            <div class="product-detail-gallery" style="background: #ffffff; border-radius: 28px; overflow: hidden; border: 1px solid rgba(135, 190, 255, 0.4); box-shadow: 0 16px 48px rgba(80, 135, 220, 0.1); padding: 1.25rem;">
                <?php if (!empty($allImages)): ?>
                    <div class="gallery-main" style="width: 100%; height: 440px; max-height: 70vh; display: flex; align-items: center; justify-content: center; background: #ffffff; padding: 1rem; box-sizing: border-box; overflow: hidden; border-radius: 18px; border: 1px solid rgba(135,175,214,0.2);">
                        <img id="mainGalleryImg" src="<?php echo escape($allImages[0]); ?>" alt="<?php echo escape($product['name']); ?>" style="max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; display: block; margin: auto; border-radius: 12px; transition: opacity 0.2s ease;">
                    </div>
                    <?php if (count($allImages) > 1): ?>
                        <div class="gallery-thumbnails" style="display: flex; gap: 10px; margin-top: 1rem; overflow-x: auto; padding-bottom: 6px;">
                            <?php foreach ($allImages as $idx => $imgUrl): ?>
                                <button type="button" onclick="swapMainImage('<?php echo escape($imgUrl); ?>', this)" class="thumb-btn" style="border: 2px solid <?php echo $idx === 0 ? '#4a8bf5' : 'rgba(135,175,214,0.3)'; ?>; background: #fff; padding: 3px; border-radius: 10px; cursor: pointer; width: 68px; height: 68px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease;">
                                    <img src="<?php echo escape($imgUrl); ?>" alt="" style="max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 6px;">
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <script>
                            function swapMainImage(src, btn) {
                                const mainImg = document.getElementById('mainGalleryImg');
                                if (mainImg) {
                                    mainImg.style.opacity = '0.3';
                                    setTimeout(() => {
                                        mainImg.src = src;
                                        mainImg.style.opacity = '1';
                                    }, 120);
                                }
                                document.querySelectorAll('.thumb-btn').forEach(b => {
                                    b.style.borderColor = 'rgba(135,175,214,0.3)';
                                });
                                if (btn) btn.style.borderColor = '#4a8bf5';
                            }
                        </script>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="product-image placeholder" style="height: 350px; display: flex; align-items: center; justify-content: center; color: #888;">No photo</div>
                <?php endif; ?>
            </div>

            <div class="product-detail-info">
                <p class="breadcrumb">
                    <a href="index.php">Home</a> &raquo; 
                    <a href="category.php?category=<?php echo urlencode($product['category'] ?? ''); ?>"><?php echo escape($product['category'] ?? 'Category'); ?></a> &raquo; 
                    <a href="category.php?category=<?php echo urlencode($product['category'] ?? ''); ?>&subcategory=<?php echo urlencode($product['subcategory'] ?? ''); ?>"><?php echo escape($product['subcategory'] ?? 'Subcategory'); ?></a>
                </p>
                <h2><?php echo escape($product['name']); ?></h2>
                <p class="product-price"><?php echo escape($product['price']); ?></p>
                <p class="product-long-desc"><?php echo escape($product['description']); ?></p>

                <p style="margin: 0.5rem 0 1rem; color: #5c6b8c; font-size: 0.95rem;">
                    Status: <strong style="color: #2e7d32;"><?php echo escape($product['availability'] ?? 'In Stock'); ?></strong>
                </p>

                <form action="cart.php" method="post" class="product-add-form">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?php echo escape($product['id']); ?>">
                    <input type="hidden" name="product_name" value="<?php echo escape($product['name']); ?>">
                    <input type="hidden" name="product_price" value="<?php echo escape($product['price']); ?>">
                    
                    <?php if (!empty($product['colors']) && is_array($product['colors'])): ?>
                        <div style="margin: 0.85rem 0 1.25rem;">
                            <label for="product_color" style="font-weight: 600; display: block; margin-bottom: 0.4rem; color: #243c66; font-size: 0.95rem;">Choose Color / Style:</label>
                            <select id="product_color" name="color" onchange="updateColorStock(this)" style="padding: 0.65rem 1rem; border-radius: 12px; border: 1.5px solid rgba(135,175,214,0.45); background: #ffffff; font-family: inherit; font-size: 0.95rem; width: 100%; max-width: 320px; outline: none; cursor: pointer;">
                                <?php foreach ($product['colors'] as $col): ?>
                                    <?php 
                                        $colName = is_array($col) ? ($col['color'] ?? '') : (string)$col;
                                        $colStock = is_array($col) ? (int)($col['stock'] ?? 0) : max(1, (int)($product['stock'] ?? 10));
                                        $isOut = ($colStock <= 0);
                                    ?>
                                    <option value="<?php echo escape($colName); ?>" data-stock="<?php echo $colStock; ?>" <?php echo $isOut ? 'disabled style="color:#999;"' : ''; ?>>
                                        <?php echo escape($colName); ?><?php echo $isOut ? ' (Out of Stock)' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span id="colorStockNotice" style="display: block; font-size: 0.84rem; color: #2e7d32; font-weight: 600; margin-top: 0.4rem;"></span>
                        </div>
                        <script>
                            function updateColorStock(sel) {
                                const opt = sel.options[sel.selectedIndex];
                                if (!opt) return;
                                const stock = parseInt(opt.getAttribute('data-stock'), 10);
                                const notice = document.getElementById('colorStockNotice');
                                const qtyInput = document.getElementById('quantity');
                                if (isNaN(stock) || stock <= 0) {
                                    if (notice) {
                                        notice.textContent = '❌ Currently out of stock in this color';
                                        notice.style.color = '#c53030';
                                    }
                                    if (qtyInput) qtyInput.max = 0;
                                } else {
                                    if (notice) {
                                        notice.textContent = '✓ In Stock';
                                        notice.style.color = '#2e7d32';
                                    }
                                    if (qtyInput) {
                                        qtyInput.max = stock;
                                        if (parseInt(qtyInput.value, 10) > stock) {
                                            qtyInput.value = stock;
                                        }
                                    }
                                }
                            }
                            document.addEventListener('DOMContentLoaded', () => {
                                const sel = document.getElementById('product_color');
                                if (sel) updateColorStock(sel);
                            });
                        </script>
                    <?php endif; ?>

                    <div style="display: flex; gap: 0.8rem; align-items: center; margin-bottom: 1rem;">
                        <label for="quantity" style="font-weight: 600;">Quantity:</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="99" style="width: 70px; padding: 0.5rem; border-radius: 8px; border: 1px solid rgba(135,175,214,0.4); text-align: center;">
                        <button type="submit">Add to Cart</button>
                    </div>
                </form>

                <?php if ($message): ?>
                    <p class="alert alert-info" style="margin-top: 1rem;"><?php echo escape($message); ?></p>
                <?php endif; ?>

                <div style="display: flex; gap: 1rem; align-items: center; margin-top: 1rem; flex-wrap: wrap;">
                    <?php if ($loggedIn): ?>
                        <form action="product.php?id=<?php echo urlencode($productId); ?>" method="post" class="wishlist-form" style="margin:0;">
                            <input type="hidden" name="action" value="toggle_wishlist">
                            <button type="submit" class="wishlist-button"><?php echo $isWishlisted ? '❤️ In Wishlist (Remove)' : '🤍 Add to Wishlist'; ?></button>
                        </form>
                    <?php else: ?>
                        <p class="wishlist-note" style="margin:0;">Want to save favorites? <a href="login.php" style="color: #4a77d4; font-weight: 600;">Login</a> to use your wishlist.</p>
                    <?php endif; ?>

                    <a href="cart.php" class="continue-shopping" style="padding: 0.65rem 1.2rem; font-size: 0.95rem;">View Shopping Cart</a>
                </div>
            </div>
        </section>

        <?php if (!empty($relatedProducts)): ?>
            <section class="catalog-section" style="margin-top: 3rem;">
                <h3 style="color: #274067; margin-bottom: 1.5rem;">You Might Also Love</h3>
                <div class="products-grid">
                    <?php foreach ($relatedProducts as $rel): ?>
                        <div class="product-card">
                            <a class="product-image-link" href="product.php?id=<?php echo urlencode($rel['id']); ?>">
                                <?php if (!empty($rel['image'])): ?>
                                    <div class="product-image"><img src="<?php echo escape($rel['image']); ?>" alt="<?php echo escape($rel['name']); ?>" onerror="this.style.display='none'"></div>
                                <?php else: ?>
                                    <div class="product-image placeholder">No photo</div>
                                <?php endif; ?>
                            </a>
                            <div class="product-info">
                                <h3><?php echo escape($rel['name']); ?></h3>
                                <p class="product-price"><?php echo escape($rel['price']); ?></p>
                                <form action="cart.php" method="post" class="add-cart-form">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?php echo escape($rel['id']); ?>">
                                    <input type="hidden" name="product_name" value="<?php echo escape($rel['name']); ?>">
                                    <input type="hidden" name="product_price" value="<?php echo escape($rel['price']); ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit">Add to Cart</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="reviews-section" style="margin-top: 3rem;">
            <div class="review-summary">
                <h3>Customer Reviews</h3>
                <?php if ($reviewCount): ?>
                    <p style="font-size: 1.1rem; color: #4a77d4; font-weight: 600;">⭐ <?php echo number_format($averageRating, 1); ?> / 5 based on <?php echo $reviewCount; ?> review<?php echo $reviewCount === 1 ? '' : 's'; ?></p>
                <?php else: ?>
                    <p>No reviews yet. Be the first to share your experience with this item!</p>
                <?php endif; ?>
            </div>

            <?php if ($loggedIn): ?>
                <form action="product.php?id=<?php echo urlencode($productId); ?>" method="post" class="review-form" style="margin: 1.5rem 0;">
                    <input type="hidden" name="action" value="add_review">
                    <label for="rating" style="font-weight: 600; display:block; margin-bottom: 0.4rem;">Your Rating:</label>
                    <select id="rating" name="rating" required style="padding: 0.6rem 1rem; border-radius: 8px; border: 1px solid rgba(135,175,214,0.4); margin-bottom: 1rem;">
                        <option value="">Select rating</option>
                        <option value="5">⭐⭐⭐⭐⭐ (5 Stars - Amazing)</option>
                        <option value="4">⭐⭐⭐⭐ (4 Stars - Very Good)</option>
                        <option value="3">⭐⭐⭐ (3 Stars - Good)</option>
                        <option value="2">⭐⭐ (2 Stars - Fair)</option>
                        <option value="1">⭐ (1 Star - Poor)</option>
                    </select>
                    <label for="comment" style="font-weight: 600; display:block; margin-bottom: 0.4rem;">Your Review / Comment:</label>
                    <textarea id="comment" name="comment" rows="4" required style="width: 100%; box-sizing: border-box; padding: 0.8rem; border-radius: 10px; border: 1px solid rgba(135,175,214,0.4); font-family: inherit; margin-bottom: 1rem;"></textarea>
                    <button type="submit">Submit Review</button>
                </form>
            <?php else: ?>
                <p class="review-login-note" style="margin: 1rem 0;">Please <a href="login.php" style="color: #4a77d4; font-weight: 600;">login</a> to leave a review.</p>
            <?php endif; ?>

            <?php if ($reviewCount): ?>
                <div class="review-list">
                    <?php foreach ($reviews as $review): ?>
                        <article class="review-card" style="margin-bottom: 1rem; padding: 1.2rem; border-radius: 14px; background: rgba(255,255,255,0.9); border: 1px solid rgba(135,175,214,0.2);">
                            <div class="review-header" style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <strong><?php echo escape($review['username'] ?? 'Anonymous'); ?></strong>
                                <span class="review-rating" style="color: #f59e0b; font-weight: 700;">
                                    <?php echo str_repeat('⭐', (int)($review['rating'] ?? 5)); ?>
                                </span>
                            </div>
                            <p class="review-comment" style="margin: 0.4rem 0;"><?php echo escape($review['comment'] ?? ''); ?></p>
                            <p class="review-date" style="font-size: 0.85rem; color: #8898aa; margin: 0;"><?php echo escape($review['created_at'] ?? ''); ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
    <script src="script.js?v=<?php echo filemtime(__DIR__ . '/script.js'); ?>"></script>
</body>
</html>
