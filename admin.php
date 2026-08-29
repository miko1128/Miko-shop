<?php
session_start();
require __DIR__ . '/db.php';

// Separate admin guard so only the admin login route can access this panel
if (empty($_SESSION['loggedin'])) {
    header('Location: admin_login.php');
    exit();
}

if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit();
}

$products = loadProducts();
$orders = loadOrders();
$users = loadUsers();
$categories = loadCategories();
$contactMessages = loadContactMessages();
$message = '';
if (!empty($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message'];
    unset($_SESSION['admin_message']);
}
$activeSection = $_GET['section'] ?? 'dashboard';
$editingProduct = null;
$editingCategory = null;

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? '';
    $productId = trim($_POST['product_id'] ?? '');
    $categoryId = trim($_POST['category_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $subcategory = trim($_POST['subcategory'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $userId = trim($_POST['user_id'] ?? '');
    $stock = max(0, (int)($_POST['stock'] ?? 0));
    $availability = trim($_POST['availability'] ?? 'In Stock');
    $badge = trim($_POST['badge'] ?? '');

    // Parse each color option and its individual quantity
    $colorsList = [];
    if (!empty($_POST['color_names']) && is_array($_POST['color_names'])) {
        $cNames = $_POST['color_names'];
        $cStocks = (array)($_POST['color_stocks'] ?? []);
        foreach ($cNames as $idx => $cn) {
            $cn = trim((string)$cn);
            if ($cn !== '') {
                $cQty = isset($cStocks[$idx]) && $cStocks[$idx] !== '' ? max(0, (int)$cStocks[$idx]) : 10;
                $colorsList[] = [
                    'color' => $cn,
                    'stock' => $cQty
                ];
            }
        }
    }

    if (empty($colorsList) && !empty($_POST['colors'])) {
        $colorsList = parseColorVariants(trim($_POST['colors']), $stock);
    }

    // If color variants exist, calculate total product stock from all color quantities
    if (!empty($colorsList)) {
        $sumColorStock = 0;
        foreach ($colorsList as $cl) {
            $sumColorStock += (int)($cl['stock'] ?? 0);
        }
        if ($sumColorStock > 0 || $stock === 0) {
            $stock = $sumColorStock;
        }
    }

    $categoryName = trim($_POST['category_name'] ?? '');
    $categorySlug = trim($_POST['category_slug'] ?? '');
    $categoryDescription = trim($_POST['category_description'] ?? '');
    $categoryBulk = trim($_POST['category_bulk'] ?? '');
    $imagePath = '';

    if (!empty($_FILES['image']['name'])) {
        $imagePath = moveUploadedImage($_FILES['image']);
    }

    // Handle multiple gallery photos
    $galleryImages = [];
    if (!empty($_FILES['gallery_images']['name'])) {
        $gNames = $_FILES['gallery_images']['name'];
        $fileCount = is_array($gNames) ? count($gNames) : 0;
        for ($i = 0; $i < $fileCount; $i++) {
            if (!empty($gNames[$i]) && isset($_FILES['gallery_images']['error'][$i]) && $_FILES['gallery_images']['error'][$i] === UPLOAD_ERR_OK) {
                $singleFile = [
                    'name' => $_FILES['gallery_images']['name'][$i],
                    'type' => $_FILES['gallery_images']['type'][$i] ?? '',
                    'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                    'error' => $_FILES['gallery_images']['error'][$i],
                    'size' => $_FILES['gallery_images']['size'][$i],
                ];
                $up = moveUploadedImage($singleFile);
                if ($up !== '') {
                    $galleryImages[] = $up;
                }
            }
        }
    }

    $categoryCustom = trim($_POST['category_custom'] ?? '');

    if ($mode === 'product_add') {
        $finalCategory = $categoryCustom !== '' ? $categoryCustom : $category;
        $products = loadProducts();
        
        // Prevent duplicate product submissions
        $isDuplicate = false;
        foreach ($products as $p) {
            if (strcasecmp(trim($p['name'] ?? ''), trim($name)) === 0 && strcasecmp(trim($p['category'] ?? ''), trim($finalCategory)) === 0) {
                $isDuplicate = true;
                break;
            }
        }

        if (!$isDuplicate) {
            $newProduct = [
                'id' => generateProductId(),
                'name' => $name,
                'category' => $finalCategory,
                'subcategory' => $subcategory,
                'price' => $price,
                'description' => $description,
                'image' => $imagePath,
                'images' => $galleryImages,
                'badge' => $badge,
                'colors' => $colorsList,
                'stock' => $stock,
                'availability' => $availability,
            ];
            $products[] = $newProduct;
            saveProducts($products);
            $message = 'Product added successfully.';
        } else {
            $message = 'A product with this name already exists in this category.';
        }
        $activeSection = 'products';
    }

    if ($mode === 'product_edit' && $productId) {
        $productIndex = findProductIndex($products, $productId);
        if ($productIndex !== false) {
            $products[$productIndex]['name'] = $name;
            $finalCategory = $categoryCustom !== '' ? $categoryCustom : $category;
            $products[$productIndex]['category'] = $finalCategory;
            $products[$productIndex]['subcategory'] = $subcategory;
            $products[$productIndex]['price'] = $price;
            $products[$productIndex]['description'] = $description;
            $products[$productIndex]['badge'] = $badge;
            $products[$productIndex]['colors'] = $colorsList;
            $products[$productIndex]['stock'] = $stock;
            $products[$productIndex]['availability'] = $availability;
            if ($imagePath !== '') {
                $products[$productIndex]['image'] = $imagePath;
            }

            // Existing gallery images handling: remove selected, append new
            $removeImages = (array)($_POST['remove_images'] ?? []);
            $currentImages = isset($products[$productIndex]['images']) && is_array($products[$productIndex]['images']) ? $products[$productIndex]['images'] : [];
            $keptImages = [];
            foreach ($currentImages as $img) {
                if (in_array($img, $removeImages, true)) {
                    deleteImageFile($img);
                } else {
                    $keptImages[] = $img;
                }
            }
            $products[$productIndex]['images'] = array_values(array_unique(array_merge($keptImages, $galleryImages)));

            saveProducts($products);
            $message = 'Product updated successfully.';
            $activeSection = 'products';
        }
    }

    if ($mode === 'product_delete' && $productId) {
        $prod = findProductById($products, $productId);
        if ($prod) {
            if (!empty($prod['image'])) {
                deleteImageFile($prod['image']);
            }
            if (!empty($prod['images']) && is_array($prod['images'])) {
                foreach ($prod['images'] as $gImg) {
                    deleteImageFile($gImg);
                }
            }
        }
        deleteProduct($productId);
        $products = loadProducts();
        $message = 'Product deleted successfully.';
        $activeSection = 'products';
    }

    if ($mode === 'order_status' && $productId) {
        $order = getOrderById($productId);
        if ($order) {
            $order['status'] = $status;
            updateOrder($order);
            $message = 'Order status updated to ' . htmlspecialchars($status) . '.';
            $activeSection = 'orders';
        }
    }

    if ($mode === 'order_delete' && !empty($_POST['order_id'])) {
        $orderIdToDelete = trim($_POST['order_id']);
        deleteOrder($orderIdToDelete);
        $message = 'Order deleted successfully.';
        $activeSection = 'orders';
    }

    if ($mode === 'user_toggle' && $userId) {
        $users = loadUsers();
        foreach ($users as $index => $user) {
            if (($user['id'] ?? '') === $userId) {
                $users[$index]['is_admin'] = empty($user['is_admin']);
                saveUsers($users);
                $message = 'User role updated.';
                break;
            }
        }
        $activeSection = 'users';
    }

    if ($mode === 'category_add') {
        $added = 0;
        if ($categoryBulk !== '') {
            $lines = preg_split('/\r?\n/', $categoryBulk);
            $existing = array_map(fn($c) => mb_strtolower(trim($c['name'] ?? '')), loadCategories());
            $skipped = [];
            $addedNames = [];
            foreach ($lines as $ln) {
                $nameLine = trim($ln);
                if ($nameLine === '') continue;
                if (in_array(mb_strtolower($nameLine), $existing, true)) {
                    $skipped[] = $nameLine;
                    continue;
                }
                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $nameLine));
                $newCategory = [
                    'id' => 'cat_' . md5($nameLine . uniqid()),
                    'name' => $nameLine,
                    'slug' => trim($slug, '-'),
                    'description' => $categoryDescription,
                ];
                saveCategory($newCategory);
                $existing[] = mb_strtolower($nameLine);
                $added++;
                $addedNames[] = $nameLine;
            }
            if ($added > 0) {
                $message = $added . ' categories added successfully.';
            } else {
                $message = 'No new categories added (already exist).';
            }
        } elseif ($categoryName !== '') {
            $slug = $categorySlug !== '' ? $categorySlug : strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $categoryName));
            $newCategory = [
                'id' => 'cat_' . md5($categoryName . uniqid()),
                'name' => $categoryName,
                'slug' => trim($slug, '-'),
                'description' => $categoryDescription,
            ];
            if (!empty($_FILES['category_image']['name'])) {
                $catImgPath = moveUploadedImage($_FILES['category_image']);
                if ($catImgPath !== '') {
                    $newCategory['image'] = $catImgPath;
                }
            }
            saveCategory($newCategory);
            $message = 'Category saved successfully.';
        }
        $activeSection = 'categories';
    }

    if ($mode === 'category_edit' && $categoryId) {
        $all = loadCategories();
        foreach ($all as $idx => $cat) {
            if (($cat['id'] ?? '') === $categoryId) {
                $oldName = $cat['name'] ?? '';
                $updated = $cat;
                // replace image if uploaded
                if (!empty($_FILES['category_image']['name'])) {
                    $newPath = moveUploadedImage($_FILES['category_image']);
                    if ($newPath !== '') {
                        if (!empty($updated['image'])) {
                            deleteImageFile($updated['image']);
                        }
                        $updated['image'] = $newPath;
                    }
                }
                // update textual fields
                if ($categoryName !== '') {
                    $updated['name'] = $categoryName;
                    // update products referencing old category name
                    if ($oldName !== '' && $oldName !== $categoryName) {
                        $prods = loadProducts();
                        $pUpdated = false;
                        foreach ($prods as $pi => $pr) {
                            if (($pr['category'] ?? '') === $oldName) {
                                $prods[$pi]['category'] = $categoryName;
                                $pUpdated = true;
                            }
                        }
                        if ($pUpdated) {
                            saveProducts($prods);
                        }
                    }
                }
                if ($categorySlug !== '') {
                    $updated['slug'] = trim($categorySlug, '-');
                } else if ($categoryName !== '') {
                    $updated['slug'] = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $categoryName));
                }
                $updated['description'] = $categoryDescription;
                saveCategory($updated);
                $message = 'Category updated successfully.';
                break;
            }
        }
        $activeSection = 'categories';
    }

    if ($mode === 'category_remove_image' && $categoryId) {
        $all = loadCategories();
        foreach ($all as $cat) {
            if (($cat['id'] ?? '') === $categoryId) {
                if (!empty($cat['image'])) {
                    deleteImageFile($cat['image']);
                    $cat['image'] = '';
                    saveCategory($cat);
                    $message = 'Category image removed.';
                }
                break;
            }
        }
        $activeSection = 'categories';
    }

    if ($mode === 'category_delete' && $categoryId) {
        $allCats = loadCategories();
        $delName = '';
        foreach ($allCats as $c) {
            if (($c['id'] ?? '') === $categoryId) {
                $delName = $c['name'] ?? '';
                if (!empty($c['image'])) {
                    deleteImageFile($c['image']);
                }
                break;
            }
        }
        if ($delName !== '') {
            $updated = false;
            foreach ($products as $pidx => $p) {
                if (($p['category'] ?? '') === $delName) {
                    $products[$pidx]['category'] = 'Uncategorized';
                    $updated = true;
                }
            }
            if ($updated) {
                saveProducts($products);
            }
        }
        deleteCategory($categoryId);
        $message = 'Category removed and products reassigned.';
        $activeSection = 'categories';
    }

    // Post-Redirect-Get: Redirect to prevent duplicate form submissions on browser refresh
    $_SESSION['admin_message'] = $message;
    header('Location: admin.php?section=' . urlencode($activeSection));
    exit();
}

if (($activeSection === 'products' || $activeSection === 'dashboard') && isset($_GET['edit'])) {
    $editId = $_GET['edit'];
    $productIndex = findProductIndex($products, $editId);
    if ($productIndex !== false) {
        $editingProduct = $products[$productIndex];
        $activeSection = 'products';
    }
}

if ($activeSection === 'categories' && isset($_GET['edit'])) {
    $editCatId = $_GET['edit'];
    foreach ($categories as $cat) {
        if (($cat['id'] ?? '') === $editCatId) {
            $editingCategory = $cat;
            $activeSection = 'categories';
            break;
        }
    }
}

$totalProducts = count($products);
$totalOrders = count($orders);
$totalUsers = count($users);
$pendingOrders = count(array_filter($orders, fn($order) => ($order['status'] ?? '') !== 'Paid' && ($order['status'] ?? '') !== 'Shipped'));
$totalSales = array_sum(array_map(fn($order) => (float)($order['total'] ?? 0), $orders));
$paidOrders = array_values(array_filter($orders, fn($order) => in_array(($order['status'] ?? ''), ['Paid', 'Shipped'], true)));
$totalPaidOrders = count($paidOrders);
$totalPaidAmount = array_sum(array_map(fn($order) => (float)($order['total'] ?? 0), $paidOrders));
$totalAdmins = count(array_filter($users, fn($user) => !empty($user['is_admin'])));
$recentOrders = array_slice($orders, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Miko Admin Dashboard</title>
    <link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>">
<body>
    <div class="decorations" aria-hidden="true">
        <div class="sticker miffy">💖<span>Miffy</span></div>
        <div class="sticker flower flower-1">🌸</div>
        <div class="sticker flower flower-2">✨</div>
        <div class="sticker flower flower-3">💜</div>
    </div>
    <header class="admin-header">
        <div>
            <h1>Miko Admin Dashboard</h1>
            <p class="admin-tagline">Manage products, orders, categories, messages, and users from one place.</p>
        </div>
        <nav class="admin-nav">
            <a href="index.php">View Store</a>
            <a href="profile.php">My Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main class="admin-page">
        <section class="admin-summary-grid">
            <article class="summary-card">
                <h3>Total products</h3>
                <strong><?php echo $totalProducts; ?></strong>
            </article>
            <article class="summary-card">
                <h3>Total orders</h3>
                <strong><?php echo $totalOrders; ?></strong>
            </article>
            <article class="summary-card">
                <h3>Paid payments</h3>
                <strong><?php echo $totalPaidOrders; ?></strong>
                <small>Rs<?php echo escape(formatCurrency($totalPaidAmount)); ?></small>
            </article>
            <article class="summary-card">
                <h3>Admin registrations</h3>
                <strong><?php echo $totalAdmins; ?></strong>
                <small>Active admins</small>
            </article>
            <article class="summary-card">
                <h3>Active users</h3>
                <strong><?php echo $totalUsers; ?></strong>
            </article>
            <article class="summary-card">
                <h3>Pending orders</h3>
                <strong><?php echo $pendingOrders; ?></strong>
            </article>
        </section>

        <section class="admin-tabs">
            <a class="tab-link <?php echo $activeSection === 'dashboard' ? 'active' : ''; ?>" href="admin.php?section=dashboard">Dashboard</a>
            <a class="tab-link <?php echo $activeSection === 'products' ? 'active' : ''; ?>" href="admin.php?section=products">Products</a>
            <a class="tab-link <?php echo $activeSection === 'orders' ? 'active' : ''; ?>" href="admin.php?section=orders">Orders</a>
            <a class="tab-link <?php echo $activeSection === 'categories' ? 'active' : ''; ?>" href="admin.php?section=categories">Categories</a>
            <a class="tab-link <?php echo $activeSection === 'users' ? 'active' : ''; ?>" href="admin.php?section=users">Users</a>
            <a class="tab-link <?php echo $activeSection === 'messages' ? 'active' : ''; ?>" href="admin.php?section=messages">Messages</a>
        </section>

        <?php if ($message): ?>
            <p class="alert"><?php echo escape($message); ?></p>
        <?php endif; ?>

        <?php if ($activeSection === 'dashboard'): ?>
            <section class="admin-panel admin-dashboard-card">
                <h2>Dashboard overview</h2>
                <p>Use the tabs above to manage products, track orders, review customer accounts, and keep the store running smoothly.</p>
                <div class="admin-dashboard-stats">
                    <div class="summary-card">
                        <h3>Total sales</h3>
                        <strong>Rs<?php echo escape(formatCurrency($totalSales)); ?></strong>
                    </div>
                    <div class="summary-card">
                        <h3>Paid payments</h3>
                        <strong><?php echo $totalPaidOrders; ?></strong>
                    </div>
                    <div class="summary-card">
                        <h3>Admin registrations</h3>
                        <strong><?php echo $totalAdmins; ?></strong>
                    </div>
                    <div class="summary-card">
                        <h3>Recent orders</h3>
                        <strong><?php echo count($recentOrders); ?></strong>
                    </div>
                </div>
                <div class="admin-recent-orders">
                    <h3>Latest order payments</h3>
                    <ul>
                        <?php foreach ($recentOrders as $order): ?>
                            <li><?php echo escape($order['id']); ?> — <?php echo escape($order['status'] ?? 'Pending'); ?> — <?php echo escape($order['payment_method'] ?? 'N/A'); ?> — Rs<?php echo escape(formatCurrency((float)($order['total'] ?? 0))); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($activeSection === 'products'): ?>
            <section class="admin-panel">
                <h2><?php echo $editingProduct ? 'Edit Product' : 'Add New Product'; ?></h2>
                <form action="admin.php?section=products" method="post" enctype="multipart/form-data" class="admin-form">
                    <input type="hidden" name="mode" value="<?php echo $editingProduct ? 'product_edit' : 'product_add'; ?>">
                    <input type="hidden" name="product_id" value="<?php echo escape($editingProduct['id'] ?? ''); ?>">

                    <label for="name">Product Name</label>
                    <input type="text" id="name" name="name" value="<?php echo escape($editingProduct['name'] ?? ''); ?>" required>

                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">Uncategorized</option>
                        <?php foreach ($categories as $catOption): ?>
                            <option value="<?php echo escape($catOption['name'] ?? ''); ?>" <?php echo (($editingProduct['category'] ?? '') === ($catOption['name'] ?? '')) ? 'selected' : ''; ?>><?php echo escape($catOption['name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="category_custom">Or enter custom category</label>
                    <input type="text" id="category_custom" name="category_custom" placeholder="Custom category name (optional)">

                    <label for="subcategory">Subcategory</label>
                    <input type="text" id="subcategory" name="subcategory" value="<?php echo escape($editingProduct['subcategory'] ?? ''); ?>" required>

                    <label for="price">Price</label>
                    <input type="text" id="price" name="price" value="<?php echo escape($editingProduct['price'] ?? ''); ?>" required>

                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?php echo escape($editingProduct['description'] ?? ''); ?></textarea>

                    <div style="background: #f7faff; border: 1.5px solid rgba(135,175,214,0.35); border-radius: 16px; padding: 1.25rem; margin: 1rem 0 1.25rem;">
                        <label style="font-weight: 700; color: #243c66; font-size: 1rem; margin-bottom: 0.25rem; display: block;">
                            🎨 Color Options & Quantities
                        </label>
                        <p style="font-size: 0.84rem; color: #5c6b8c; margin-top: 0; margin-bottom: 0.9rem;">
                            Add specific color options with their individual stock quantities.
                        </p>

                        <div id="colorVariantsContainer" style="display: flex; flex-direction: column; gap: 0.6rem; margin-bottom: 0.85rem;">
                            <?php 
                                $existingColors = !empty($editingProduct['colors']) && is_array($editingProduct['colors']) ? $editingProduct['colors'] : [];
                                if (empty($existingColors)): 
                            ?>
                                <div class="color-variant-row" style="display: flex; gap: 0.6rem; align-items: center;">
                                    <input type="text" name="color_names[]" placeholder="Color Name (e.g. Baby Blue)" style="flex: 2; padding: 0.6rem 0.85rem; border-radius: 10px; border: 1px solid rgba(135,175,214,0.4); background: #fff;">
                                    <input type="number" name="color_stocks[]" placeholder="Qty" min="0" value="10" style="flex: 1; max-width: 110px; padding: 0.6rem 0.85rem; border-radius: 10px; border: 1px solid rgba(135,175,214,0.4); background: #fff; text-align: center;">
                                    <button type="button" onclick="removeColorRow(this)" style="background: #ffe8ec; color: #d63353; border: 1px solid #ffd0d8; border-radius: 10px; padding: 0.6rem 0.85rem; cursor: pointer; font-size: 0.85rem;">✕</button>
                                </div>
                            <?php else: ?>
                                <?php foreach ($existingColors as $ec): ?>
                                    <?php 
                                        $ecName = is_array($ec) ? ($ec['color'] ?? '') : (string)$ec;
                                        $ecQty = is_array($ec) ? (int)($ec['stock'] ?? 0) : max(0, (int)($editingProduct['stock'] ?? 10));
                                    ?>
                                    <div class="color-variant-row" style="display: flex; gap: 0.6rem; align-items: center;">
                                        <input type="text" name="color_names[]" value="<?php echo escape($ecName); ?>" placeholder="Color Name (e.g. Baby Blue)" style="flex: 2; padding: 0.6rem 0.85rem; border-radius: 10px; border: 1px solid rgba(135,175,214,0.4); background: #fff;">
                                        <input type="number" name="color_stocks[]" value="<?php echo $ecQty; ?>" placeholder="Qty" min="0" style="flex: 1; max-width: 110px; padding: 0.6rem 0.85rem; border-radius: 10px; border: 1px solid rgba(135,175,214,0.4); background: #fff; text-align: center;">
                                        <button type="button" onclick="removeColorRow(this)" style="background: #ffe8ec; color: #d63353; border: 1px solid #ffd0d8; border-radius: 10px; padding: 0.6rem 0.85rem; cursor: pointer; font-size: 0.85rem;">✕</button>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <button type="button" onclick="addColorRow()" style="background: #eaf3ff; color: #2b6cb0; border: 1.5px dashed #87afd6; border-radius: 10px; padding: 0.55rem 1.1rem; font-size: 0.88rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            + Add Another Color Option
                        </button>
                    </div>

                    <script>
                        function addColorRow() {
                            const container = document.getElementById('colorVariantsContainer');
                            const div = document.createElement('div');
                            div.className = 'color-variant-row';
                            div.style.cssText = 'display: flex; gap: 0.6rem; align-items: center;';
                            div.innerHTML = `
                                <input type="text" name="color_names[]" placeholder="Color Name (e.g. Pastel Pink)" style="flex: 2; padding: 0.6rem 0.85rem; border-radius: 10px; border: 1px solid rgba(135,175,214,0.4); background: #fff;">
                                <input type="number" name="color_stocks[]" placeholder="Qty" min="0" value="10" style="flex: 1; max-width: 110px; padding: 0.6rem 0.85rem; border-radius: 10px; border: 1px solid rgba(135,175,214,0.4); background: #fff; text-align: center;">
                                <button type="button" onclick="removeColorRow(this)" style="background: #ffe8ec; color: #d63353; border: 1px solid #ffd0d8; border-radius: 10px; padding: 0.6rem 0.85rem; cursor: pointer; font-size: 0.85rem;">✕</button>
                            `;
                            container.appendChild(div);
                        }
                        function removeColorRow(btn) {
                            const row = btn.closest('.color-variant-row');
                            const container = document.getElementById('colorVariantsContainer');
                            if (container.querySelectorAll('.color-variant-row').length > 1) {
                                row.remove();
                            } else {
                                row.querySelectorAll('input').forEach(i => i.value = '');
                            }
                        }
                    </script>

                    <label for="stock">Overall Stock Quantity</label>
                    <input type="number" id="stock" name="stock" value="<?php echo escape((string)($editingProduct['stock'] ?? 0)); ?>" min="0">

                    <label for="availability">Availability</label>
                    <select id="availability" name="availability">
                        <option value="In Stock" <?php echo (($editingProduct['availability'] ?? 'In Stock') === 'In Stock') ? 'selected' : ''; ?>>In Stock</option>
                        <option value="Low Stock" <?php echo (($editingProduct['availability'] ?? 'In Stock') === 'Low Stock') ? 'selected' : ''; ?>>Low Stock</option>
                        <option value="Out of Stock" <?php echo (($editingProduct['availability'] ?? 'In Stock') === 'Out of Stock') ? 'selected' : ''; ?>>Out of Stock</option>
                    </select>

                    <label for="badge">Featured Badge / Section</label>
                    <select id="badge" name="badge" style="padding: 0.65rem 1rem; border-radius: 10px; border: 1.5px solid rgba(135,175,214,0.4); background: #fff; font-size: 0.95rem;">
                        <option value="" <?php echo empty($editingProduct['badge']) ? 'selected' : ''; ?>>None (Standard Product)</option>
                        <option value="Trending" <?php echo (($editingProduct['badge'] ?? '') === 'Trending') ? 'selected' : ''; ?>>🔥 Trending Product</option>
                        <option value="Recommended" <?php echo (($editingProduct['badge'] ?? '') === 'Recommended') ? 'selected' : ''; ?>>⭐ Recommended for You</option>
                        <option value="Best Seller" <?php echo (($editingProduct['badge'] ?? '') === 'Best Seller') ? 'selected' : ''; ?>>🏆 Best Seller</option>
                        <option value="New Arrival" <?php echo (($editingProduct['badge'] ?? '') === 'New Arrival') ? 'selected' : ''; ?>>✨ New Arrival</option>
                        <option value="Hot Pick" <?php echo (($editingProduct['badge'] ?? '') === 'Hot Pick') ? 'selected' : ''; ?>>💖 Hot Pick</option>
                        <option value="Popular" <?php echo (($editingProduct['badge'] ?? '') === 'Popular') ? 'selected' : ''; ?>>🌟 Popular Item</option>
                    </select>

                    <label for="image">Main Cover Photo</label>
                    <input type="file" id="image" name="image" accept="image/*">
                    <?php if (!empty($editingProduct['image'])): ?>
                        <div style="margin: 0.5rem 0 1rem; display: flex; align-items: center; gap: 0.75rem;">
                            <img src="<?php echo escape($editingProduct['image']); ?>" alt="" style="width: 60px; height: 60px; object-fit: contain; background: #fff; border: 1px solid rgba(135,175,214,0.4); border-radius: 8px; padding: 2px;">
                            <span class="current-file" style="margin: 0;">Current Cover: <?php echo escape($editingProduct['image']); ?></span>
                        </div>
                    <?php endif; ?>

                    <label for="gallery_images">Additional Gallery Photos (Upload up to 10 photos)</label>
                    <input type="file" id="gallery_images" name="gallery_images[]" multiple accept="image/*">
                    <small style="color: #5e7fa8; display: block; margin-top: -0.35rem; margin-bottom: 0.85rem; font-size: 0.82rem;">You can select and upload up to 10 photo files at once to showcase different angles, details, and color variations.</small>
                    
                    <?php if (!empty($editingProduct['images']) && is_array($editingProduct['images'])): ?>
                        <div style="margin: 0.5rem 0 1.25rem;">
                            <strong style="font-size: 0.88rem; color: #243c66; display: block; margin-bottom: 6px;">Current Gallery Photos (<?php echo count($editingProduct['images']); ?>/10 photos — Check to delete):</strong>
                            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                <?php foreach ($editingProduct['images'] as $gImg): ?>
                                    <div style="text-align: center; background: #ffffff; border: 1px solid rgba(135,175,214,0.35); border-radius: 10px; padding: 6px; width: 85px;">
                                        <img src="<?php echo escape($gImg); ?>" alt="" style="width: 70px; height: 70px; object-fit: contain; display: block; margin: 0 auto 4px; border-radius: 6px;">
                                        <label style="font-size: 0.75rem; color: #c53030; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 3px;">
                                            <input type="checkbox" name="remove_images[]" value="<?php echo escape($gImg); ?>"> Delete
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="display: flex; gap: 1rem; align-items: center; margin-top: 1rem;">
                        <button type="submit" class="btn btn-primary"><?php echo $editingProduct ? 'Update Product' : 'Add Product'; ?></button>
                        <?php if ($editingProduct): ?>
                            <a href="admin.php?section=products" class="btn-secondary" style="padding: 0.75rem 1.4rem; border-radius: 999px; text-decoration: none;">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="admin-list">
                <h2>Product catalog (<?php echo count($products); ?> items)</h2>
                <div class="product-table-wrap">
                    <table class="product-table">
                        <thead>
                            <tr>
                                <th>Photos</th>
                                <th>Name & Colors (Qty)</th>
                                <th>Category</th>
                                <th>Subcategory</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Badge</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 6px;">
                                            <?php if (!empty($product['image'])): ?>
                                                <img src="<?php echo escape($product['image']); ?>" alt="" style="width: 46px; height: 46px; object-fit: contain; background: #fff; border: 1px solid #eee; border-radius: 6px; padding: 2px;" onerror="this.style.display='none'">
                                            <?php else: ?>
                                                <span style="font-size: 0.8rem; color: #999;">None</span>
                                            <?php endif; ?>
                                            <?php if (!empty($product['images']) && is_array($product['images'])): ?>
                                                <span style="font-size: 0.75rem; background: #e3efff; color: #2b6cb0; font-weight: 600; padding: 2px 6px; border-radius: 8px; white-space: nowrap;">+<?php echo count($product['images']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?php echo escape($product['name']); ?></strong>
                                        <?php if (!empty($product['colors']) && is_array($product['colors'])): ?>
                                            <div style="margin-top: 5px; display: flex; gap: 4px; flex-wrap: wrap;">
                                                <?php foreach ($product['colors'] as $col): ?>
                                                    <?php 
                                                        $colName = is_array($col) ? ($col['color'] ?? '') : (string)$col;
                                                        $colStock = is_array($col) ? (int)($col['stock'] ?? 0) : null;
                                                    ?>
                                                    <span style="font-size: 0.75rem; background: #f0f7ff; color: #2b6cb0; border: 1px solid rgba(135,175,214,0.35); border-radius: 12px; padding: 1px 7px;">
                                                        <?php echo escape($colName); ?><?php echo $colStock !== null ? " ($colStock)" : ''; ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo escape($product['category']); ?></td>
                                    <td><?php echo escape($product['subcategory']); ?></td>
                                    <td><?php echo escape($product['price']); ?></td>
                                    <td><?php echo escape((string)($product['stock'] ?? 0)); ?> (<?php echo escape($product['availability'] ?? 'In Stock'); ?>)</td>
                                    <td>
                                        <?php if (!empty($product['badge'])): ?>
                                            <span class="product-badge" style="font-size: 0.75rem; padding: 0.2rem 0.5rem; border-radius: 4px;"><?php echo escape($product['badge']); ?></span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a class="admin-action" href="admin.php?section=products&edit=<?php echo urlencode($product['id']); ?>">Edit</a>
                                        <form action="admin.php?section=products" method="post" class="inline-form" onsubmit="return confirm('Delete this product?');">
                                            <input type="hidden" name="mode" value="product_delete">
                                            <input type="hidden" name="product_id" value="<?php echo escape($product['id']); ?>">
                                            <button type="submit" class="admin-action delete">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($activeSection === 'orders'): ?>
            <section class="admin-list">
                <h2>Orders (<?php echo count($orders); ?> total)</h2>
                <?php if (empty($orders)): ?>
                    <p class="empty-cart">No orders have been placed yet.</p>
                <?php else: ?>
                    <div class="order-table-wrap">
                        <table class="order-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer & Phone</th>
                                    <th>Items Ordered</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <?php 
                                        $customer = $order['shipping']['name'] ?? 'Unknown';
                                        $phone = $order['shipping']['phone'] ?? '';
                                    ?>
                                    <tr>
                                        <td><strong><?php echo escape($order['id']); ?></strong><br><small style="color:#888;"><?php echo escape($order['created_at'] ?? ''); ?></small></td>
                                        <td>
                                            <strong><?php echo escape($customer); ?></strong><br>
                                            <small><?php echo escape($phone); ?></small><br>
                                            <small style="color:#666;"><?php echo escape($order['shipping']['address'] ?? ''); ?>, <?php echo escape($order['shipping']['city'] ?? ''); ?></small>
                                        </td>
                                        <td>
                                            <ul style="list-style: none; padding-left: 0; margin: 0; font-size: 0.85rem;">
                                                <?php foreach ($order['items'] as $it): ?>
                                                    <li><?php echo escape($it['name'] ?? ''); ?> × <?php echo escape((string)($it['quantity'] ?? 1)); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </td>
                                        <td><strong>Rs<?php echo escape(formatCurrency((float)$order['total'])); ?></strong></td>
                                        <td><?php echo escape($order['payment_method'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span style="display:inline-block; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight:600; font-size: 0.85rem; <?php echo strtolower($order['status'] ?? '') === 'delivered' || strtolower($order['status'] ?? '') === 'paid' || strtolower($order['status'] ?? '') === 'confirmed' ? 'background:#e8f5e9;color:#2e7d32;' : 'background:#fff3e0;color:#e65100;'; ?>">
                                                <?php echo escape($order['status'] ?? 'Pending'); ?>
                                            </span>
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <form action="admin.php?section=orders" method="post" class="order-status-form" style="display:inline-flex; gap:4px; align-items:center;">
                                                <input type="hidden" name="mode" value="order_status">
                                                <input type="hidden" name="product_id" value="<?php echo escape($order['id']); ?>">
                                                <select name="status" aria-label="Update order status" style="padding:4px 8px; border-radius:6px; font-size:0.85rem;">
                                                    <?php foreach (['Pending','Confirmed','Processing','Pending Payment','Paid','Shipped','Delivered','Cancelled'] as $statusOption): ?>
                                                        <option value="<?php echo escape($statusOption); ?>" <?php echo ($order['status'] ?? '') === $statusOption ? 'selected' : ''; ?>><?php echo escape($statusOption); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="admin-action" style="padding:4px 10px; font-size:0.85rem;">Update</button>
                                            </form>
                                            <form action="admin.php?section=orders" method="post" class="inline-form" onsubmit="return confirm('Permanently delete order #<?php echo escape($order['id']); ?>?');" style="display:inline-block; margin-left:6px;">
                                                <input type="hidden" name="mode" value="order_delete">
                                                <input type="hidden" name="order_id" value="<?php echo escape($order['id']); ?>">
                                                <button type="submit" class="admin-action delete" style="padding:4px 10px; font-size:0.85rem;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($activeSection === 'messages'): ?>
            <section class="admin-list">
                <h2>Contact Messages</h2>
                <?php if (empty($contactMessages)): ?>
                    <p class="empty-cart">No messages yet.</p>
                <?php else: ?>
                    <div class="product-table-wrap">
                        <table class="product-table">
                            <thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>Date</th></tr></thead>
                            <tbody>
                                <?php foreach ($contactMessages as $messageItem): ?>
                                    <tr>
                                        <td><?php echo escape($messageItem['name'] ?? ''); ?></td>
                                        <td><?php echo escape($messageItem['email'] ?? ''); ?></td>
                                        <td><?php echo escape($messageItem['subject'] ?? ''); ?></td>
                                        <td><?php echo escape($messageItem['message'] ?? ''); ?></td>
                                        <td><?php echo escape($messageItem['created_at'] ?? ''); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($activeSection === 'categories'): ?>
            <section class="admin-panel">
                <h2><?php echo $editingCategory ? 'Edit Category: ' . escape($editingCategory['name'] ?? '') : 'Add Category'; ?></h2>
                <form action="admin.php?section=categories" method="post" enctype="multipart/form-data" class="admin-form">
                    <input type="hidden" name="mode" value="<?php echo $editingCategory ? 'category_edit' : 'category_add'; ?>">
                    <input type="hidden" name="category_id" value="<?php echo escape($editingCategory['id'] ?? ''); ?>">

                    <label for="category_name">Category Name</label>
                    <input type="text" id="category_name" name="category_name" value="<?php echo escape($editingCategory['name'] ?? ''); ?>" required placeholder="e.g. Crochet Bouquets">

                    <?php if (!$editingCategory): ?>
                        <label for="category_bulk">Or add multiple categories (one per line)</label>
                        <textarea id="category_bulk" name="category_bulk" placeholder="Bouquets&#10;Keychains&#10;Tote Bags"></textarea>
                    <?php endif; ?>

                    <label for="category_slug">Slug (Optional URL identifier)</label>
                    <input type="text" id="category_slug" name="category_slug" placeholder="e.g. bouquets" value="<?php echo escape($editingCategory['slug'] ?? ''); ?>">

                    <label for="category_description">Description</label>
                    <textarea id="category_description" name="category_description" placeholder="Brief category description..."><?php echo escape($editingCategory['description'] ?? ''); ?></textarea>

                    <label for="category_image"><?php echo $editingCategory ? 'Replace Category Photo (Optional)' : 'Category Photo (Optional)'; ?></label>
                    <input type="file" id="category_image" name="category_image" accept="image/*">

                    <?php if (!empty($editingCategory['image'])): ?>
                        <div style="margin: 0.75rem 0; display: flex; align-items: center; gap: 1rem;">
                            <img src="<?php echo escape($editingCategory['image']); ?>" alt="" style="width: 70px; height: 70px; object-fit: contain; background: #fff; border: 1px solid rgba(135,175,214,0.4); border-radius: 12px; padding: 4px;">
                            <span class="current-file" style="margin: 0;">Current: <?php echo escape($editingCategory['image']); ?></span>
                        </div>
                    <?php endif; ?>

                    <div style="display: flex; gap: 1rem; align-items: center; margin-top: 1rem;">
                        <button type="submit" class="btn btn-primary"><?php echo $editingCategory ? 'Update Category' : 'Save Category'; ?></button>
                        <?php if ($editingCategory): ?>
                            <a href="admin.php?section=categories" class="btn-secondary" style="padding: 0.75rem 1.4rem; border-radius: 999px; text-decoration: none;">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="admin-list">
                <h2>Category List (<?php echo count($categories); ?> total)</h2>
                <div class="product-table-wrap">
                    <table class="product-table">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Description</th>
                                <th>Products</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                                <?php 
                                    $catProductCount = 0;
                                    foreach ($products as $p) {
                                        if (strcasecmp($p['category'] ?? '', $category['name'] ?? '') === 0) {
                                            $catProductCount++;
                                        }
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($category['image'])): ?>
                                            <img src="<?php echo escape($category['image']); ?>" alt="" style="width:48px;height:48px;object-fit:contain;background:#fff;border:1px solid rgba(135,175,214,0.3);border-radius:8px;padding:2px;" onerror="this.style.display='none'">
                                        <?php else: ?>
                                            <span style="font-size:0.8rem; color:#888;">No photo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo escape($category['name'] ?? ''); ?></strong></td>
                                    <td><code><?php echo escape($category['slug'] ?? ''); ?></code></td>
                                    <td><small><?php echo escape($category['description'] ?? ''); ?></small></td>
                                    <td><span style="display:inline-block; padding:2px 8px; border-radius:12px; background:#eaf2ff; color:#2b6cb0; font-weight:600; font-size:0.85rem;"><?php echo $catProductCount; ?> item(s)</span></td>
                                    <td style="white-space: nowrap;">
                                        <a class="admin-action" href="admin.php?section=categories&edit=<?php echo urlencode($category['id'] ?? ''); ?>" style="display:inline-block; margin-right:4px;">Edit</a>
                                        <form action="admin.php?section=categories" method="post" class="inline-form" onsubmit="return confirm('Delete this category? Products in this category will be set to Uncategorized.');" style="display:inline-block;">
                                            <input type="hidden" name="mode" value="category_delete">
                                            <input type="hidden" name="category_id" value="<?php echo escape($category['id'] ?? ''); ?>">
                                            <button type="submit" class="admin-action delete">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($activeSection === 'users'): ?>
            <section class="admin-list">
                <h2>Users</h2>
                <div class="product-table-wrap">
                    <table class="product-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo escape($user['username'] ?? ''); ?></td>
                                    <td><?php echo escape($user['email'] ?? ''); ?></td>
                                    <td><?php echo !empty($user['is_admin']) ? 'Admin' : 'Customer'; ?></td>
                                    <td>
                                        <?php if (($user['id'] ?? '') !== ($_SESSION['user_id'] ?? '')): ?>
                                            <form action="admin.php?section=users" method="post" class="inline-form">
                                                <input type="hidden" name="mode" value="user_toggle">
                                                <input type="hidden" name="user_id" value="<?php echo escape($user['id']); ?>">
                                                <button type="submit" class="admin-action"><?php echo !empty($user['is_admin']) ? 'Demote' : 'Promote'; ?></button>
                                            </form>
                                        <?php else: ?>
                                            <span class="status-badge current-user">Current</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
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
    <script src="script.js"></script>
</body>
</html>
