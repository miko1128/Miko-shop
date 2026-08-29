<?php
session_start();
require __DIR__ . '/db.php';

$search = trim($_GET['q'] ?? '');
$filterCategory = trim($_GET['category'] ?? '');
$filterSubcategory = trim($_GET['subcategory'] ?? '');
$sort = trim($_GET['sort'] ?? 'relevance');

$products = loadProducts();
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;

$filteredProducts = array_filter($products, function ($product) use ($search, $filterCategory, $filterSubcategory) {
        $text = strtolower($product['name'] . ' ' . ($product['description'] ?? '') . ' ' . ($product['category'] ?? '') . ' ' . ($product['subcategory'] ?? ''));
        $matchesSearch = $search === '' || str_contains($text, strtolower($search));
        $matchesCategory = $filterCategory === '' || ($product['category'] ?? '') === $filterCategory;
        $matchesSubcategory = $filterSubcategory === '' || ($product['subcategory'] ?? '') === $filterSubcategory;

        return $matchesSearch && $matchesCategory && $matchesSubcategory;
});

if ($sort === 'price_asc') {
    usort($filteredProducts, fn($a, $b) => parsePrice($a['price']) <=> parsePrice($b['price']));
} elseif ($sort === 'price_desc') {
    usort($filteredProducts, fn($a, $b) => parsePrice($b['price']) <=> parsePrice($a['price']));
} elseif ($sort === 'name_asc') {
    usort($filteredProducts, fn($a, $b) => strcasecmp($a['name'], $b['name']));
} elseif ($sort === 'name_desc') {
    usort($filteredProducts, fn($a, $b) => strcasecmp($b['name'], $a['name']));
}

$totalProducts = count($filteredProducts);
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$pagedProducts = array_slice($filteredProducts, ($page - 1) * $perPage, $perPage);

$bestSellers = array_values(array_filter($products, fn($product) => isset($product['badge']) && strcasecmp($product['badge'], 'Best Seller') === 0));
$newArrivals = array_values(array_filter($products, fn($product) => isset($product['badge']) && strcasecmp($product['badge'], 'New Arrival') === 0));
$recommended = array_values(array_filter($products, fn($product) => isset($product['badge']) && strcasecmp($product['badge'], 'Recommended') === 0));
$trending = array_values(array_filter($products, fn($product) => isset($product['badge']) && strcasecmp($product['badge'], 'Trending') === 0));

if (empty($bestSellers)) {
    $bestSellers = array_slice($products, 0, 3);
}
if (empty($newArrivals)) {
    $newArrivals = array_slice($products, 0, 3);
}
if (empty($recommended)) {
    $recommended = array_slice($products, 0, 3);
}
if (empty($trending)) {
    $trending = array_slice($products, 0, 3);
}

$categories = [];
foreach ($products as $product) {
    $category = $product['category'] ?? 'Other';
    $subcategory = $product['subcategory'] ?? 'Other';
    $categories[$category]['name'] = $category;
    $categories[$category]['subcategories'][$subcategory][] = $product;
}

$recentlyViewedIds = $_SESSION['recently_viewed'] ?? [];
$recentlyViewedProducts = [];
foreach ($recentlyViewedIds as $viewedId) {
    foreach ($products as $product) {
        if (($product['id'] ?? '') === $viewedId) {
            $recentlyViewedProducts[] = $product;
            break;
        }
    }
}
$recentlyViewedProducts = array_values(array_unique($recentlyViewedProducts, SORT_REGULAR));

$loggedIn = !empty($_SESSION['loggedin']);
$isAdmin = !empty($_SESSION['is_admin']);
// quick cart count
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
    <title>Miko - Ecommerce</title>
    <link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>">
</head>
<body>
    <div id="loading-screen" class="loading-screen" aria-hidden="true">
        <div class="loading-shell">
            <div class="cat-face">
                <span class="ear ear-left"></span>
                <span class="ear ear-right"></span>
                <span class="eye eye-left"></span>
                <span class="eye eye-right"></span>
                <span class="nose"></span>
                <span class="mouth"></span>
            </div>
            <div class="paw-stack" aria-hidden="true">
                <span class="paw paw-1"></span>
                <span class="paw paw-2"></span>
                <span class="paw paw-3"></span>
                <span class="paw paw-4"></span>
            </div>
            <div class="loading-text">
                <h2>Preparing your dreamy shop</h2>
                <p>Baby blue treasures are arriving...</p>
            </div>
        </div>
    </div>

    <header class="site-header">
        <div class="brand-group">
            <div class="brand-copy">
                <h1>Miko</h1>
                 <p class="site-tagline">HANDMADE. ACCESSORIES. LIFESTYLE</p>
            </div>
            <nav class="main-nav">
                <a href="index.php">Home</a>
                <a href="#shop">Shop</a>
                <a href="about.php">About Us</a>
                <a href="contact.php">Contact</a>
                <a href="cart.php">🛒 Cart<span id="cartCount"><?php echo $cartCount > 0 ? " ($cartCount)" : ''; ?></span></a>
                <?php if ($loggedIn): ?>
                    <a href="orders.php">My Orders</a>
                    <?php if ($isAdmin): ?>
                        <a href="admin_login.php">Admin</a>
                    <?php endif; ?>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="signup.php">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main>
        <section class="hero" id="hero">
            <div class="hero-copy">
                <span class="eyebrow">Handmade & Whimsical</span>
                <h2>A little Magic in Every Find</h2>
                <p>At Miko, we began as a small crochet business and now offer a growing collection of cute, pastel essentials for everyday joy.</p>
                <div class="hero-buttons">
                    <a href="#shop" class="btn-secondary">Shop Now</a>
                    <?php if ($loggedIn): ?>
                        <a href="orders.php" class="btn btn-primary">My Orders</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>


        <section class="search-panel">
            <form class="search-form" method="get" action="index.php">
                <input type="search" name="q" placeholder="Search products, categories, or colors" value="<?php echo escape($search); ?>" aria-label="Search products">
                <select name="sort" aria-label="Sort products">
                    <option value="relevance" <?php echo $sort === 'relevance' ? 'selected' : ''; ?>>Sort by relevance</option>
                    <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: low to high</option>
                    <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: high to low</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                </select>
                <button type="submit">Filter</button>
            </form>
        </section>

        <?php if (!empty($recentlyViewedProducts)): ?>
            <section class="catalog-section">
                <h3>Recently Viewed</h3>
                <div class="products-grid">
                    <?php foreach ($recentlyViewedProducts as $product): ?>
                        <div class="product-card">
                            <a class="product-image-link" href="product.php?id=<?php echo urlencode($product['id']); ?>">
                                <?php if (!empty($product['image'])): ?>
                                    <div class="product-image"><img src="<?php echo escape($product['image']); ?>" alt="<?php echo escape($product['name']); ?>" onerror="this.style.display='none'"></div>
                                <?php else: ?>
                                    <div class="product-image placeholder">No photo</div>
                                <?php endif; ?>
                            </a>
                            <div class="product-info">
                                <h3><?php echo escape($product['name']); ?></h3>
                                <p class="product-price"><?php echo escape($product['price']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php
            // Load admin-defined categories, fallback to defaults if empty
            $siteCategories = loadCategories();
            // Deduplicate categories by slug or normalized name (avoid showing duplicates)
            if (!empty($siteCategories)) {
                $seen = [];
                $unique = [];
                foreach ($siteCategories as $c) {
                    $name = trim($c['name'] ?? ($c['title'] ?? ''));
                    $slug = trim($c['slug'] ?? strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name)));
                    $key = strtolower($slug !== '' ? $slug : preg_replace('/\s+/', '-', strtolower($name)));
                    if ($key === '') continue;
                    if (isset($seen[$key])) continue;
                    $seen[$key] = true;
                    $unique[] = $c;
                }
                $siteCategories = array_values($unique);
            }
            if (empty($siteCategories)) {
                $siteCategories = [
                    ['name' => 'Bouquet', 'slug' => 'bouquet'],
                    ['name' => 'Necklace', 'slug' => 'necklace'],
                    ['name' => 'Rings', 'slug' => 'rings'],
                    ['name' => 'Keychains', 'slug' => 'keychains'],
                    ['name' => 'Hairclips', 'slug' => 'hairclips'],
                    ['name' => 'Clothes', 'slug' => 'clothes'],
                    ['name' => 'Bags', 'slug' => 'bags'],
                    ['name' => 'Lego Set', 'slug' => 'lego-set'],
                    ['name' => 'Stockings', 'slug' => 'stockings'],
                    ['name' => 'Glasses', 'slug' => 'glasses'],
                ];
            }
        ?>
        <section class="all-categories" id="categories">
            <h2>ALL OUR CATEGORIES</h2>
            <div class="all-categories-grid">
            <?php foreach ($siteCategories as $cat):
                $catName = trim($cat['name'] ?? ($cat['title'] ?? 'Category'));
                if ($catName === '' || (strcasecmp($catName, 'Uncategorized') === 0 && empty($cat['image']))) {
                    continue;
                }
                $slug = $cat['slug'] ?? strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $catName));
                // Prefer category image set by admin, then images/categories/<slug>.[jpg|png|jpeg], then product matching category or subcategory
                $imgPath = '';
                if (!empty($cat['image']) && file_exists(__DIR__ . '/' . $cat['image'])) {
                    $imgPath = $cat['image'];
                } else {
                    foreach (['jpg', 'png', 'jpeg', 'webp'] as $ext) {
                        $fallback = 'images/categories/' . $slug . '.' . $ext;
                        if (file_exists(__DIR__ . '/' . $fallback)) {
                            $imgPath = $fallback;
                            break;
                        }
                    }
                    if ($imgPath === '') {
                        // find a product image matching this category or subcategory
                        foreach ($products as $p) {
                            if ((strcasecmp($p['category'] ?? '', $catName) === 0 || strcasecmp($p['subcategory'] ?? '', $catName) === 0) && !empty($p['image']) && file_exists(__DIR__ . '/' . $p['image'])) {
                                $imgPath = $p['image'];
                                break;
                            }
                        }
                    }
                }
                $hasImg = $imgPath !== '';
            ?>
                <a class="category-card-link" href="category.php?category=<?php echo urlencode($catName); ?>">
                    <article class="category-card category-card-large">
                        <div class="category-card-image">
                            <?php if ($hasImg): ?>
                                <img src="<?php echo escape($imgPath); ?>" alt="<?php echo escape($catName); ?>">
                            <?php else: ?>
                                <div class="category-card-placeholder"><?php echo escape($catName); ?></div>
                            <?php endif; ?>
                            <div class="category-card-overlay">
                                <div class="category-card-title"><h4><?php echo escape($catName); ?></h4></div>
                            </div>
                        </div>
                    </article>
                </a>
            <?php endforeach; ?>
            </div>
        </section>

        <section class="catalog-section" id="shop">
            <h3>Shop & Featured Picks</h3>
            <div class="catalog-layout">
                <div class="catalog-main">

                    <?php if ($search !== '' || $filterCategory !== '' || $filterSubcategory !== ''): ?>
                        <div class="products-grid">
                            <?php if (empty($filteredProducts)): ?>
                                <p class="empty-cart">No products match your criteria. Try a different search.</p>
                            <?php else: ?>
                                <?php foreach ($pagedProducts as $product): ?>
                                    <div class="product-card">
                                        <?php if (!empty($product['badge'])): 
                                            $b = strtolower($product['badge']);
                                            $map = [
                                                'best seller' => 'best-seller',
                                                'new arrival' => 'new-arrival',
                                                'popular' => 'popular',
                                                'trending' => 'trending',
                                            ];
                                            $cls = $map[strtolower($product['badge'])] ?? preg_replace('/[^a-z0-9\-]/','',str_replace(' ','-',strtolower($product['badge'])));
                                        ?>
                                            <span class="product-badge <?php echo $cls; ?>"><?php echo escape($product['badge']); ?></span>
                                        <?php endif; ?>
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
                                            <p class="product-desc"><?php echo escape($product['description']); ?></p>
                                            <div class="product-actions">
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
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <nav class="pagination" aria-label="Product pagination">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <a href="index.php?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="pagination-link <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                                <?php endfor; ?>
                            </nav>
                        <?php endif; ?>

                        <div class="pagination-summary">
                            Showing <?php echo min($perPage, $totalProducts - ($page - 1) * $perPage); ?> of <?php echo $totalProducts; ?> products
                        </div>
                    <?php else: ?>
                        <!-- No search/filter: show featured picks below categories -->
                        <section class="featured-picks">
                            <h3>Most Sold</h3>
                            <div class="products-grid">
                                <?php foreach ($bestSellers as $item): ?>
                                    <div class="product-card">
                                        <a class="product-image-link" href="product.php?id=<?php echo urlencode($item['id']); ?>">
                                            <?php if (!empty($item['image'])): ?>
                                                <div class="product-image"><img src="<?php echo escape($item['image']); ?>" alt="<?php echo escape($item['name']); ?>" onerror="this.style.display='none'"></div>
                                            <?php else: ?>
                                                <div class="product-image placeholder">No photo</div>
                                            <?php endif; ?>
                                        </a>
                                        <div class="product-info">
                                            <h3><?php echo escape($item['name']); ?></h3>
                                            <p class="product-price"><?php echo escape($item['price']); ?></p>
                                            <div class="product-actions" style="margin-top: 0.5rem;">
                                                <form action="cart.php" method="post" class="add-cart-form">
                                                    <input type="hidden" name="action" value="add">
                                                    <input type="hidden" name="product_id" value="<?php echo escape($item['id']); ?>">
                                                    <input type="hidden" name="product_name" value="<?php echo escape($item['name']); ?>">
                                                    <input type="hidden" name="product_price" value="<?php echo escape($item['price']); ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit">Add to Cart</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <h3>Recommended</h3>
                            <div class="products-grid">
                                <?php foreach ($recommended as $item): ?>
                                    <div class="product-card">
                                        <a class="product-image-link" href="product.php?id=<?php echo urlencode($item['id']); ?>">
                                            <?php if (!empty($item['image'])): ?>
                                                <div class="product-image"><img src="<?php echo escape($item['image']); ?>" alt="<?php echo escape($item['name']); ?>" onerror="this.style.display='none'"></div>
                                            <?php else: ?>
                                                <div class="product-image placeholder">No photo</div>
                                            <?php endif; ?>
                                        </a>
                                        <div class="product-info">
                                            <h3><?php echo escape($item['name']); ?></h3>
                                            <p class="product-price"><?php echo escape($item['price']); ?></p>
                                            <div class="product-actions" style="margin-top: 0.5rem;">
                                                <form action="cart.php" method="post" class="add-cart-form">
                                                    <input type="hidden" name="action" value="add">
                                                    <input type="hidden" name="product_id" value="<?php echo escape($item['id']); ?>">
                                                    <input type="hidden" name="product_name" value="<?php echo escape($item['name']); ?>">
                                                    <input type="hidden" name="product_price" value="<?php echo escape($item['price']); ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit">Add to Cart</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <h3>Trending</h3>
                            <div class="products-grid">
                                <?php foreach ($trending as $item): ?>
                                    <div class="product-card">
                                        <a class="product-image-link" href="product.php?id=<?php echo urlencode($item['id']); ?>">
                                            <?php if (!empty($item['image'])): ?>
                                                <div class="product-image"><img src="<?php echo escape($item['image']); ?>" alt="<?php echo escape($item['name']); ?>" onerror="this.style.display='none'"></div>
                                            <?php else: ?>
                                                <div class="product-image placeholder">No photo</div>
                                            <?php endif; ?>
                                        </a>
                                        <div class="product-info">
                                            <h3><?php echo escape($item['name']); ?></h3>
                                            <p class="product-price"><?php echo escape($item['price']); ?></p>
                                            <div class="product-actions" style="margin-top: 0.5rem;">
                                                <form action="cart.php" method="post" class="add-cart-form">
                                                    <input type="hidden" name="action" value="add">
                                                    <input type="hidden" name="product_id" value="<?php echo escape($item['id']); ?>">
                                                    <input type="hidden" name="product_name" value="<?php echo escape($item['name']); ?>">
                                                    <input type="hidden" name="product_price" value="<?php echo escape($item['price']); ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit">Add to Cart</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endif; ?>
                </div>

                <aside class="recommended-sidebar">
                    <div class="featured-heading">
                        <h4>Featured Picks</h4>
                        <p class="recommended-description">Best Sellers, Recommended, and Trending items together for quick selection.</p>
                    </div>
                    <div class="featured-grid sidebar-featured-grid">
                        <div class="feature-card">
                            <h4>Best Sellers</h4>
                            <p>Customer favorites and core collection stars.</p>
                            <div class="featured-products">
                                <?php foreach ($bestSellers as $item): ?>
                                    <article class="product-card">
                                        <a class="product-image-link" href="product.php?id=<?php echo urlencode($item['id']); ?>">
                                            <?php if (!empty($item['image'])): ?>
                                                <div class="product-image">
                                                    <img src="<?php echo escape($item['image']); ?>" alt="<?php echo escape($item['name']); ?>" onerror="this.style.display='none'">
                                                </div>
                                            <?php else: ?>
                                                <div class="product-image placeholder">No photo</div>
                                            <?php endif; ?>
                                        </a>
                                        <div class="product-info">
                                            <h3><?php echo escape($item['name']); ?></h3>
                                            <p class="product-price"><?php echo escape($item['price']); ?></p>
                                            <p class="product-desc"><?php echo escape($item['description'] ?? ''); ?></p>
                                            <div class="product-actions">
                                                <form action="cart.php" method="post" class="add-cart-form">
                                                    <input type="hidden" name="action" value="add">
                                                    <input type="hidden" name="product_id" value="<?php echo escape($item['id']); ?>">
                                                    <input type="hidden" name="product_name" value="<?php echo escape($item['name']); ?>">
                                                    <input type="hidden" name="product_price" value="<?php echo escape($item['price']); ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit">Add to Cart</button>
                                                </form>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="feature-card">
                            <h4>Recommended</h4>
                            <p>Curation of products we think you'll love right now.</p>
                            <div class="featured-products">
                                <?php foreach ($recommended as $item): ?>
                                    <article class="product-card">
                                        <a class="product-image-link" href="product.php?id=<?php echo urlencode($item['id']); ?>">
                                            <?php if (!empty($item['image'])): ?>
                                                <div class="product-image">
                                                    <img src="<?php echo escape($item['image']); ?>" alt="<?php echo escape($item['name']); ?>" onerror="this.style.display='none'">
                                                </div>
                                            <?php else: ?>
                                                <div class="product-image placeholder">No photo</div>
                                            <?php endif; ?>
                                        </a>
                                        <div class="product-info">
                                            <h3><?php echo escape($item['name']); ?></h3>
                                            <p class="product-price"><?php echo escape($item['price']); ?></p>
                                            <p class="product-desc"><?php echo escape($item['description'] ?? ''); ?></p>
                                            <div class="product-actions">
                                                <form action="cart.php" method="post" class="add-cart-form">
                                                    <input type="hidden" name="action" value="add">
                                                    <input type="hidden" name="product_id" value="<?php echo escape($item['id']); ?>">
                                                    <input type="hidden" name="product_name" value="<?php echo escape($item['name']); ?>">
                                                    <input type="hidden" name="product_price" value="<?php echo escape($item['price']); ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit">Add to Cart</button>
                                                </form>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="feature-card">
                            <h4>Trending</h4>
                            <p>Soft, dreamy picks that customers love right now.</p>
                            <div class="featured-products">
                                <?php foreach ($trending as $item): ?>
                                    <article class="product-card">
                                        <a class="product-image-link" href="product.php?id=<?php echo urlencode($item['id']); ?>">
                                            <?php if (!empty($item['image'])): ?>
                                                <div class="product-image">
                                                    <img src="<?php echo escape($item['image']); ?>" alt="<?php echo escape($item['name']); ?>" onerror="this.style.display='none'">
                                                </div>
                                            <?php else: ?>
                                                <div class="product-image placeholder">No photo</div>
                                            <?php endif; ?>
                                        </a>
                                        <div class="product-info">
                                            <h3><?php echo escape($item['name']); ?></h3>
                                            <p class="product-price"><?php echo escape($item['price']); ?></p>
                                            <p class="product-desc"><?php echo escape($item['description'] ?? ''); ?></p>
                                            <div class="product-actions">
                                                <form action="cart.php" method="post" class="add-cart-form">
                                                    <input type="hidden" name="action" value="add">
                                                    <input type="hidden" name="product_id" value="<?php echo escape($item['id']); ?>">
                                                    <input type="hidden" name="product_name" value="<?php echo escape($item['name']); ?>">
                                                    <input type="hidden" name="product_price" value="<?php echo escape($item['price']); ?>">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit">Add to Cart</button>
                                                </form>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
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
