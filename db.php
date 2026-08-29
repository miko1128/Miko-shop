<?php

require_once __DIR__ . '/config.php';
if (defined('USE_MYSQL') && USE_MYSQL) {
    require_once __DIR__ . '/mysql.php';
}

const PRODUCTS_FILE = __DIR__ . '/products.json';
const USERS_FILE = __DIR__ . '/users.json';
const ORDERS_FILE = __DIR__ . '/orders.json';
const REVIEWS_FILE = __DIR__ . '/reviews.json';
const CATEGORIES_FILE = __DIR__ . '/categories.json';
const MESSAGES_FILE = __DIR__ . '/messages.json';

function parsePrice(string $priceStr): float
{
    $clean = str_replace(',', '', $priceStr);
    $num = preg_replace('/[^0-9.]/', '', $clean);
    return (float)$num;
}

function formatCurrency(float $amount): string
{
    return number_format($amount, 2);
}

function sanitizeFileName(string $name): string
{
    return preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $name);
}

function moveUploadedImage(array $file): string
{
    if (empty($file['name']) || empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
        return '';
    }

    // basic file size limit (5MB)
    if (isset($file['size']) && $file['size'] > 5 * 1024 * 1024) {
        return '';
    }

    if (!is_dir(__DIR__ . '/images')) {
        @mkdir(__DIR__ . '/images', 0777, true);
    }

    $targetName = sanitizeFileName(pathinfo($file['name'], PATHINFO_FILENAME));
    $targetName = time() . '_' . $targetName . '.' . $extension;
    $targetPath = __DIR__ . '/images/' . $targetName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // attempt basic resize to max width 1200px to save space
        if (function_exists('getimagesize') && function_exists('imagecreatetruecolor')) {
            $info = @getimagesize($targetPath);
            if (!empty($info) && isset($info[0]) && $info[0] > 1200) {
                $width = $info[0];
                $height = $info[1];
                $ratio = $height / $width;
                $newW = 1200;
                $newH = (int)round($newW * $ratio);

                $src = null;
                switch ($extension) {
                    case 'jpg': case 'jpeg': $src = @imagecreatefromjpeg($targetPath); break;
                    case 'png': $src = @imagecreatefrompng($targetPath); break;
                    case 'gif': $src = @imagecreatefromgif($targetPath); break;
                    case 'webp': $src = @imagecreatefromwebp($targetPath); break;
                }
                if ($src) {
                    $dst = imagecreatetruecolor($newW, $newH);
                    // preserve transparency for png/webp/gif
                    if (in_array($extension, ['png','gif','webp'], true)) {
                        imagecolortransparent($dst, imagecolorallocatealpha($dst, 0, 0, 0, 127));
                        imagealphablending($dst, false);
                        imagesavealpha($dst, true);
                    }
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
                    switch ($extension) {
                        case 'jpg': case 'jpeg': imagejpeg($dst, $targetPath, 85); break;
                        case 'png': imagepng($dst, $targetPath, 6); break;
                        case 'gif': imagegif($dst, $targetPath); break;
                        case 'webp': imagewebp($dst, $targetPath, 85); break;
                    }
                    imagedestroy($src);
                    imagedestroy($dst);
                }
            }
        }
        return 'images/' . $targetName;
    }

    return '';
}

function deleteImageFile(string $path): bool
{
    // only allow deleting files inside the images folder
    $path = trim($path);
    if ($path === '') {
        return false;
    }
    // allow stored paths like 'images/123.jpg' or full paths
    $base = __DIR__ . '/images/';
    if (strpos($path, $base) === 0) {
        $filePath = $path;
    } else {
        $filePath = $base . ltrim($path, '/');
    }
    if (file_exists($filePath) && is_file($filePath)) {
        return @unlink($filePath);
    }
    return false;
}

function loadProductsFromFile(): array
{
    if (!file_exists(PRODUCTS_FILE)) {
        return [];
    }
    $content = file_get_contents(PRODUCTS_FILE);
    $products = json_decode($content, true);
    return is_array($products) ? $products : [];
}

function saveProductsToFile(array $products): void
{
    file_put_contents(PRODUCTS_FILE, json_encode(array_values($products), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function loadProducts(): array
{
    $fileProducts = loadProductsFromFile();

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->query('SELECT * FROM products ORDER BY created_at DESC');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // If MySQL table is empty or has fewer items than products.json, seed MySQL from products.json
            if (count($rows) < count($fileProducts) && !empty($fileProducts)) {
                saveProducts($fileProducts);
                $stmt = $pdo->query('SELECT * FROM products ORDER BY created_at DESC');
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            if (!empty($rows)) {
                $products = [];
                foreach ($rows as $r) {
                    $priceVal = (float)$r['price'];
                    $priceStr = 'Rs ' . (fmod($priceVal, 1) === 0.0 ? number_format($priceVal, 0) : number_format($priceVal, 2));
                    $r['price'] = $priceStr;
                    $r['colors'] = !empty($r['colors']) ? json_decode($r['colors'], true) : [];
                    $r['images'] = !empty($r['images']) ? json_decode($r['images'], true) : [];
                    if (!is_array($r['images'])) {
                        $r['images'] = [];
                    }
                    $products[] = $r;
                }
                return $products;
            }
        } catch (Exception $e) {
            // fallback to file storage
        }
    }

    foreach ($fileProducts as &$fp) {
        if (!isset($fp['images']) || !is_array($fp['images'])) {
            $fp['images'] = [];
        }
    }

    return $fileProducts;
}

function parseColorVariants($input, int $defaultStock = 10): array
{
    if (is_array($input)) {
        $normalized = [];
        foreach ($input as $k => $v) {
            if (is_array($v) && isset($v['color'])) {
                $cName = trim((string)$v['color']);
                $cStock = isset($v['stock']) ? max(0, (int)$v['stock']) : $defaultStock;
                if ($cName !== '') {
                    $normalized[] = ['color' => $cName, 'stock' => $cStock];
                }
            } elseif (is_string($k) && is_numeric($v)) {
                $cName = trim($k);
                if ($cName !== '') {
                    $normalized[] = ['color' => $cName, 'stock' => max(0, (int)$v)];
                }
            } elseif (is_string($v)) {
                $subParsed = parseColorVariants($v, $defaultStock);
                foreach ($subParsed as $sub) {
                    $normalized[] = $sub;
                }
            }
        }
        return $normalized;
    }

    $str = trim((string)$input);
    if ($str === '') {
        return [];
    }

    $parts = explode(',', $str);
    $variants = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') continue;

        // Matches: "Baby Blue: 10", "Baby Blue (10)", "Baby Blue = 10", "Baby Blue - 10"
        if (preg_match('/^(.*?)(?::|=| -|\()\s*(\d+)\s*\)?$/i', $part, $m)) {
            $colName = trim($m[1]);
            $colStock = max(0, (int)$m[2]);
            if ($colName !== '') {
                $variants[] = ['color' => $colName, 'stock' => $colStock];
            }
        } else {
            $variants[] = ['color' => $part, 'stock' => $defaultStock];
        }
    }
    return $variants;
}

function formatColorVariants(array $colors): string
{
    if (empty($colors)) return '';
    $formatted = [];
    foreach ($colors as $c) {
        if (is_array($c) && isset($c['color'])) {
            $formatted[] = $c['color'] . ': ' . ($c['stock'] ?? 0);
        } elseif (is_string($c)) {
            $formatted[] = $c;
        }
    }
    return implode(', ', $formatted);
}

function saveProducts(array $products): void
{
    // Always persist to JSON file for backup & portability
    saveProductsToFile($products);

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $pdo->beginTransaction();

            $currentIds = array_filter(array_map(fn($p) => $p['id'] ?? null, $products));
            if (!empty($currentIds)) {
                $placeholders = implode(',', array_fill(0, count($currentIds), '?'));
                $delStmt = $pdo->prepare("DELETE FROM products WHERE id NOT IN ($placeholders)");
                $delStmt->execute(array_values($currentIds));
            } else {
                $pdo->exec("DELETE FROM products");
            }

            $stmt = $pdo->prepare('REPLACE INTO products (id, category, subcategory, name, price, image, images, description, rating, badge, colors, stock, availability, created_at) VALUES (:id,:category,:subcategory,:name,:price,:image,:images,:description,:rating,:badge,:colors,:stock,:availability, NOW())');
            foreach ($products as $p) {
                $price = parsePrice((string)($p['price'] ?? '0'));
                $colors = isset($p['colors']) && is_array($p['colors']) ? json_encode($p['colors'], JSON_UNESCAPED_UNICODE) : null;
                $images = isset($p['images']) && is_array($p['images']) ? json_encode(array_values($p['images']), JSON_UNESCAPED_UNICODE) : null;
                $stmt->execute([
                    ':id' => $p['id'] ?? generateProductId(),
                    ':category' => $p['category'] ?? 'General',
                    ':subcategory' => $p['subcategory'] ?? 'General',
                    ':name' => $p['name'] ?? '',
                    ':price' => $price,
                    ':image' => $p['image'] ?? '',
                    ':images' => $images,
                    ':description' => $p['description'] ?? '',
                    ':rating' => isset($p['rating']) ? (float)$p['rating'] : 5.0,
                    ':badge' => $p['badge'] ?? null,
                    ':colors' => $colors,
                    ':stock' => isset($p['stock']) ? (int)$p['stock'] : 10,
                    ':availability' => $p['availability'] ?? 'In Stock',
                ]);
            }
            $pdo->commit();
        } catch (Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }
}

function deleteProduct(string $id): bool
{
    $products = loadProductsFromFile();
    $products = array_values(array_filter($products, fn($p) => ($p['id'] ?? '') !== $id));
    saveProductsToFile($products);

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
            $stmt->execute([':id' => $id]);
        } catch (Exception $e) {
            // fallback
        }
    }
    return true;
}

function findProductIndex(array $products, string $id)
{
    foreach ($products as $index => $product) {
        if (isset($product['id']) && $product['id'] === $id) {
            return $index;
        }
    }
    return false;
}

function findProductById(array $products, string $id): ?array
{
    $index = findProductIndex($products, $id);
    return $index !== false ? $products[$index] : null;
}

function getProductById(string $id): ?array
{
    $id = trim($id);
    if ($id === '') {
        return null;
    }
    $products = loadProducts();
    return findProductById($products, $id);
}

function generateProductId(): string
{
    return 'prod_' . uniqid();
}

function ensureUserStore(): void
{
    $defaultAdmin = [
        'id' => 'user_admin',
        'username' => 'admin',
        'email' => 'admin@mikoshop.test',
        'password' => password_hash('password', PASSWORD_DEFAULT),
        'is_admin' => true,
        'full_name' => 'Store Administrator',
        'phone' => '9800000000',
        'address' => 'Miko Studio, Kathmandu, Nepal',
        'wishlist' => [],
        'created_at' => date('Y-m-d H:i:s'),
    ];

    if (!file_exists(USERS_FILE)) {
        file_put_contents(USERS_FILE, json_encode([$defaultAdmin], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
            $stmt->execute([':email' => 'admin@mikoshop.test']);
            if (!$stmt->fetchColumn()) {
                $stmtInsert = $pdo->prepare('INSERT INTO users (id, username, email, password, is_admin, full_name, phone, address, created_at) VALUES (:id,:username,:email,:password,1,:full_name,:phone,:address,NOW())');
                $stmtInsert->execute([
                    ':id' => $defaultAdmin['id'],
                    ':username' => $defaultAdmin['username'],
                    ':email' => $defaultAdmin['email'],
                    ':password' => $defaultAdmin['password'],
                    ':full_name' => $defaultAdmin['full_name'],
                    ':phone' => $defaultAdmin['phone'],
                    ':address' => $defaultAdmin['address'],
                ]);
            }
        } catch (Exception $e) {
            // fallback
        }
    }
}

function loadUsers(): array
{
    ensureUserStore();

    $fileUsers = [];
    if (file_exists(USERS_FILE)) {
        $content = file_get_contents(USERS_FILE);
        $decoded = json_decode($content, true);
        $fileUsers = is_array($decoded) ? $decoded : [];
    }

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->query('SELECT * FROM users ORDER BY created_at DESC');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($rows) < count($fileUsers) && !empty($fileUsers)) {
                saveUsers($fileUsers);
                $stmt = $pdo->query('SELECT * FROM users ORDER BY created_at DESC');
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            if (!empty($rows)) {
                foreach ($rows as &$r) {
                    $r['is_admin'] = (bool)$r['is_admin'];
                    $r['wishlist'] = !empty($r['wishlist']) ? json_decode($r['wishlist'], true) : [];
                }
                return $rows;
            }
        } catch (Exception $e) {
            // fallback
        }
    }

    foreach ($fileUsers as &$u) {
        $u['is_admin'] = !empty($u['is_admin']);
        $u['wishlist'] = isset($u['wishlist']) && is_array($u['wishlist']) ? $u['wishlist'] : [];
    }
    return $fileUsers;
}

function saveUsers(array $users): void
{
    file_put_contents(USERS_FILE, json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('REPLACE INTO users (id, username, email, password, is_admin, full_name, phone, address, wishlist, created_at) VALUES (:id,:username,:email,:password,:is_admin,:full_name,:phone,:address,:wishlist,NOW())');
            foreach ($users as $u) {
                $stmt->execute([
                    ':id' => $u['id'] ?? ('user_' . uniqid()),
                    ':username' => $u['username'] ?? '',
                    ':email' => $u['email'] ?? '',
                    ':password' => $u['password'] ?? '',
                    ':is_admin' => !empty($u['is_admin']) ? 1 : 0,
                    ':full_name' => $u['full_name'] ?? null,
                    ':phone' => $u['phone'] ?? null,
                    ':address' => $u['address'] ?? null,
                    ':wishlist' => isset($u['wishlist']) ? json_encode($u['wishlist'], JSON_UNESCAPED_UNICODE) : null,
                ]);
            }
        } catch (Exception $e) {
            // fallback
        }
    }
}

function userExists(string $username, string $email): bool
{
    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username OR email = :email');
            $stmt->execute([':username' => $username, ':email' => $email]);
            return (bool)$stmt->fetchColumn();
        } catch (Exception $e) {
            // fallback
        }
    }

    $users = loadUsers();
    foreach ($users as $user) {
        if (strcasecmp($user['username'] ?? '', $username) === 0 || strcasecmp($user['email'] ?? '', $email) === 0) {
            return true;
        }
    }
    return false;
}

function registerUser(string $username, string $email, string $password): bool
{
    if (userExists($username, $email)) {
        return false;
    }

    $newUser = [
        'id' => 'user_' . uniqid(),
        'username' => $username,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'is_admin' => false,
        'full_name' => '',
        'phone' => '',
        'address' => '',
        'wishlist' => [],
        'created_at' => date('Y-m-d H:i:s'),
    ];

    $users = loadUsers();
    $users[] = $newUser;
    saveUsers($users);
    return true;
}

function authenticateUser(string $email, string $password): ?array
{
    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            ensureUserStore();
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && password_verify($password, $user['password'])) {
                $user['is_admin'] = (bool)$user['is_admin'];
                $user['wishlist'] = !empty($user['wishlist']) ? json_decode($user['wishlist'], true) : [];
                return $user;
            }
            return null;
        } catch (Exception $e) {
            // fallback
        }
    }

    $users = loadUsers();
    foreach ($users as $user) {
        if (strcasecmp($user['email'] ?? '', $email) === 0 && password_verify($password, $user['password'] ?? '')) {
            return $user;
        }
    }
    return null;
}

function getUserById(string $userId): ?array
{
    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                $user['is_admin'] = (bool)$user['is_admin'];
                $user['wishlist'] = !empty($user['wishlist']) ? json_decode($user['wishlist'], true) : [];
                return $user;
            }
        } catch (Exception $e) {
            // fallback
        }
    }

    $users = loadUsers();
    foreach ($users as $user) {
        if (($user['id'] ?? '') === $userId) {
            return $user;
        }
    }
    return null;
}

function updateUserProfile(string $userId, array $data): bool
{
    $users = loadUsers();
    $found = false;
    foreach ($users as $index => $u) {
        if (($u['id'] ?? '') === $userId) {
            $users[$index]['full_name'] = $data['full_name'] ?? ($u['full_name'] ?? '');
            $users[$index]['phone'] = $data['phone'] ?? ($u['phone'] ?? '');
            $users[$index]['address'] = $data['address'] ?? ($u['address'] ?? '');
            $found = true;
            break;
        }
    }

    if ($found) {
        saveUsers($users);
        return true;
    }

    return false;
}

function updateUserPassword(string $userId, string $newPassword): bool
{
    $users = loadUsers();
    foreach ($users as $index => $user) {
        if (($user['id'] ?? '') === $userId) {
            $users[$index]['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            saveUsers($users);
            return true;
        }
    }
    return false;
}

function loadCategories(): array
{
    $fileCategories = [];
    if (file_exists(CATEGORIES_FILE)) {
        $content = file_get_contents(CATEGORIES_FILE);
        $decoded = json_decode($content, true);
        if (is_array($decoded)) {
            $fileCategories = $decoded;
        }
    }

    $dbCategories = [];
    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->query('SELECT * FROM categories ORDER BY name ASC');
            $dbCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            // fallback
        }
    }

    // Merge categories from DB and file, keeping the last occurrence when names collide.
    // Use case-insensitive name key to remove duplicates reliably.
    $categoriesMap = [];
    $combined = array_merge($dbCategories, $fileCategories);
    foreach ($combined as $c) {
        if (empty($c['name'])) {
            continue;
        }
        $key = mb_strtolower(trim($c['name']));
        $categoriesMap[$key] = $c; // later items overwrite earlier ones
    }

    // Auto-discover any new categories from products in memory
    $products = loadProducts();
    foreach ($products as $p) {
        $catName = trim($p['category'] ?? '');
        $catKey = mb_strtolower($catName);
        if ($catName !== '' && !isset($categoriesMap[$catKey])) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $catName));
            $categoriesMap[$catKey] = [
                'id' => 'cat_' . md5($catName),
                'name' => $catName,
                'slug' => trim($slug, '-'),
                'description' => 'Collection of ' . htmlspecialchars($catName) . ' items.',
            ];
        }
    }

    return array_values($categoriesMap);
}

function saveCategory(array $category): bool
{
    $category['id'] = !empty($category['id']) ? trim($category['id']) : ('cat_' . uniqid());
    $category['name'] = trim($category['name'] ?? '');
    if ($category['name'] === '') {
        return false;
    }
    $category['slug'] = !empty($category['slug']) ? trim($category['slug']) : strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $category['name']));
    $category['slug'] = trim($category['slug'], '-');
    $category['description'] = $category['description'] ?? '';
    $category['image'] = $category['image'] ?? '';

    $categories = [];
    if (file_exists(CATEGORIES_FILE)) {
        $content = file_get_contents(CATEGORIES_FILE);
        $categories = json_decode($content, true) ?: [];
    }

    $found = false;
    foreach ($categories as $idx => $c) {
        if ((!empty($c['id']) && $c['id'] === $category['id']) || (strcasecmp(trim($c['name'] ?? ''), $category['name']) === 0)) {
            $category['id'] = !empty($category['id']) ? $category['id'] : ($c['id'] ?? ('cat_' . uniqid()));
            $categories[$idx] = $category;
            $found = true;
            break;
        }
    }
    if (!$found) {
        $categories[] = $category;
    }

    // Deduplicate array by case-insensitive name before saving
    $unique = [];
    $seen = [];
    foreach ($categories as $c) {
        $k = mb_strtolower(trim($c['name'] ?? ''));
        if ($k === '' || isset($seen[$k])) continue;
        $seen[$k] = true;
        $unique[] = $c;
    }
    $categories = $unique;

    file_put_contents(CATEGORIES_FILE, json_encode(array_values($categories), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('REPLACE INTO categories (id, name, slug, description, image, created_at) VALUES (:id,:name,:slug,:description,:image,NOW())');
            $stmt->execute([
                ':id' => $category['id'],
                ':name' => $category['name'],
                ':slug' => $category['slug'],
                ':description' => $category['description'],
                ':image' => $category['image'] ?: null,
            ]);
        } catch (Exception $e) {
            // fallback
        }
    }

    return true;
}


function deleteCategory(string $id): bool
{
    if (file_exists(CATEGORIES_FILE)) {
        $content = file_get_contents(CATEGORIES_FILE);
        $categories = json_decode($content, true) ?: [];
        $categories = array_values(array_filter($categories, fn($c) => ($c['id'] ?? '') !== $id));
        file_put_contents(CATEGORIES_FILE, json_encode($categories, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
            $stmt->execute([':id' => $id]);
        } catch (Exception $e) {
            // fallback
        }
    }

    return true;
}

function saveContactMessage(array $data): bool
{
    $entry = [
        'id' => uniqid(),
        'name' => trim($data['name'] ?? ''),
        'email' => trim($data['email'] ?? ''),
        'subject' => trim($data['subject'] ?? ''),
        'message' => trim($data['message'] ?? ''),
        'created_at' => date('Y-m-d H:i:s'),
    ];

    $messages = [];
    if (file_exists(MESSAGES_FILE)) {
        $content = file_get_contents(MESSAGES_FILE);
        $messages = json_decode($content, true) ?: [];
    }
    array_unshift($messages, $entry);
    file_put_contents(MESSAGES_FILE, json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (:name,:email,:subject,:message,NOW())');
            $stmt->execute([
                ':name' => $entry['name'],
                ':email' => $entry['email'],
                ':subject' => $entry['subject'],
                ':message' => $entry['message'],
            ]);
            return true;
        } catch (Exception $e) {
            // fallback handled
        }
    }

    return true;
}

function loadContactMessages(): array
{
    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                return $rows;
            }
        } catch (Exception $e) {
            // fallback
        }
    }

    if (file_exists(MESSAGES_FILE)) {
        $content = file_get_contents(MESSAGES_FILE);
        $messages = json_decode($content, true);
        return is_array($messages) ? $messages : [];
    }

    return [];
}

function loadOrdersFromFile(): array
{
    if (!file_exists(ORDERS_FILE)) {
        return [];
    }
    $content = file_get_contents(ORDERS_FILE);
    $orders = json_decode($content, true);
    return is_array($orders) ? $orders : [];
}

function saveOrdersToFile(array $orders): void
{
    file_put_contents(ORDERS_FILE, json_encode(array_values($orders), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function loadOrders(): array
{
    $fileOrders = loadOrdersFromFile();

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($rows) < count($fileOrders) && !empty($fileOrders)) {
                saveOrders($fileOrders);
                $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC');
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            if (!empty($rows)) {
                $orders = [];
                foreach ($rows as $r) {
                    $order = $r;
                    $order['shipping'] = !empty($r['shipping']) ? json_decode($r['shipping'], true) : [];
                    $stmtItems = $pdo->prepare('SELECT product_id as id, name, price, quantity, subtotal FROM order_items WHERE order_id = :order_id');
                    $stmtItems->execute([':order_id' => $r['id']]);
                    $order['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
                    $orders[] = $order;
                }
                return $orders;
            }
        } catch (Exception $e) {
            // fallback
        }
    }

    return $fileOrders;
}

function saveOrders(array $orders): void
{
    saveOrdersToFile($orders);

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $pdo->beginTransaction();
            $stmtOrder = $pdo->prepare('REPLACE INTO orders (id, user_id, shipping, payment_method, status, total, currency, stripe_session_id, khalti_pidx, khalti_transaction_id, created_at) VALUES (:id,:user_id,:shipping,:payment_method,:status,:total,:currency,:stripe_session_id,:khalti_pidx,:khalti_transaction_id,NOW())');
            $stmtItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, name, price, quantity, subtotal) VALUES (:order_id,:product_id,:name,:price,:quantity,:subtotal)');

            foreach ($orders as $o) {
                $stmtOrder->execute([
                    ':id' => $o['id'] ?? ('order_' . uniqid()),
                    ':user_id' => $o['user_id'] ?? null,
                    ':shipping' => isset($o['shipping']) ? json_encode($o['shipping'], JSON_UNESCAPED_UNICODE) : null,
                    ':payment_method' => $o['payment_method'] ?? 'Cash on Delivery',
                    ':status' => $o['status'] ?? 'Pending',
                    ':total' => (float)($o['total'] ?? 0),
                    ':currency' => $o['currency'] ?? STORE_CURRENCY,
                    ':stripe_session_id' => $o['stripe_session_id'] ?? null,
                    ':khalti_pidx' => $o['khalti_pidx'] ?? null,
                    ':khalti_transaction_id' => $o['khalti_transaction_id'] ?? null,
                ]);

                // Clear old items then re-insert
                $pdo->prepare('DELETE FROM order_items WHERE order_id = :order_id')->execute([':order_id' => $o['id']]);
                foreach ($o['items'] ?? [] as $it) {
                    $stmtItem->execute([
                        ':order_id' => $o['id'],
                        ':product_id' => $it['id'] ?? null,
                        ':name' => $it['name'] ?? 'Product',
                        ':price' => parsePrice((string)($it['price'] ?? '0')),
                        ':quantity' => (int)($it['quantity'] ?? 1),
                        ':subtotal' => parsePrice((string)($it['price'] ?? '0')) * (int)($it['quantity'] ?? 1),
                    ]);
                }
            }
            $pdo->commit();
        } catch (Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }
}

function createOrder(array $orderData): array
{
    $orderData['id'] = $orderData['id'] ?? ('order_' . uniqid());
    $orderData['created_at'] = date('Y-m-d H:i:s');

    $orders = loadOrders();
    array_unshift($orders, $orderData);
    saveOrders($orders);

    return $orderData;
}

function getOrderById(string $orderId): ?array
{
    $orders = loadOrders();
    foreach ($orders as $order) {
        if (($order['id'] ?? '') === $orderId) {
            return $order;
        }
    }
    return null;
}

function getOrdersByUserId(string $userId): array
{
    $orders = loadOrders();
    return array_values(array_filter($orders, fn($order) => ($order['user_id'] ?? '') === $userId));
}

function updateOrder(array $updatedOrder): bool
{
    $orders = loadOrders();
    $found = false;
    foreach ($orders as $index => $order) {
        if (($order['id'] ?? '') === ($updatedOrder['id'] ?? '')) {
            $orders[$index] = $updatedOrder;
            $found = true;
            break;
        }
    }

    if ($found) {
        saveOrders($orders);
        return true;
    }
    return false;
}

function deleteOrder(string $orderId): bool
{
    $orders = loadOrdersFromFile();
    $orders = array_values(array_filter($orders, fn($o) => ($o['id'] ?? '') !== $orderId));
    saveOrdersToFile($orders);

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmtItems = $pdo->prepare('DELETE FROM order_items WHERE order_id = :order_id');
            $stmtItems->execute([':order_id' => $orderId]);
            $stmt = $pdo->prepare('DELETE FROM orders WHERE id = :id');
            $stmt->execute([':id' => $orderId]);
        } catch (Exception $e) {
            // fallback
        }
    }
    return true;
}

function getOrderByStripeSessionId(string $sessionId): ?array
{
    $orders = loadOrders();
    foreach ($orders as $order) {
        if (($order['stripe_session_id'] ?? '') === $sessionId) {
            return $order;
        }
    }
    return null;
}

function getOrderByKhaltiPidx(string $pidx): ?array
{
    $orders = loadOrders();
    foreach ($orders as $order) {
        if (($order['khalti_pidx'] ?? '') === $pidx) {
            return $order;
        }
    }
    return null;
}

function loadReviews(): array
{
    if (!file_exists(REVIEWS_FILE)) {
        file_put_contents(REVIEWS_FILE, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->query('SELECT * FROM reviews ORDER BY created_at DESC');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                return $rows;
            }
        } catch (Exception $e) {
            // fallback
        }
    }

    $content = file_get_contents(REVIEWS_FILE);
    $reviews = json_decode($content, true);
    return is_array($reviews) ? $reviews : [];
}

function saveReviews(array $reviews): void
{
    file_put_contents(REVIEWS_FILE, json_encode(array_values($reviews), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    if (defined('USE_MYSQL') && USE_MYSQL) {
        try {
            $pdo = getPDO();
            $stmt = $pdo->prepare('REPLACE INTO reviews (id, product_id, user_id, username, rating, comment, created_at) VALUES (:id,:product_id,:user_id,:username,:rating,:comment,NOW())');
            foreach ($reviews as $r) {
                $stmt->execute([
                    ':id' => $r['id'] ?? ('review_' . uniqid()),
                    ':product_id' => $r['product_id'] ?? '',
                    ':user_id' => $r['user_id'] ?? null,
                    ':username' => $r['username'] ?? 'Customer',
                    ':rating' => (int)($r['rating'] ?? 5),
                    ':comment' => $r['comment'] ?? '',
                ]);
            }
        } catch (Exception $e) {
            // fallback
        }
    }
}

function getReviewsByProductId(string $productId): array
{
    $reviews = loadReviews();
    return array_values(array_filter($reviews, fn($review) => ($review['product_id'] ?? '') === $productId));
}

function addReview(string $productId, string $userId, string $username, int $rating, string $comment): bool
{
    $reviews = loadReviews();
    $reviews[] = [
        'id' => 'review_' . uniqid(),
        'product_id' => $productId,
        'user_id' => $userId,
        'username' => $username,
        'rating' => max(1, min(5, $rating)),
        'comment' => trim($comment),
        'created_at' => date('Y-m-d H:i:s'),
    ];
    saveReviews($reviews);
    return true;
}

function getWishlistForUser(string $userId): array
{
    $user = getUserById($userId);
    return is_array($user['wishlist'] ?? null) ? $user['wishlist'] : [];
}

function addWishlistItem(string $userId, string $productId): bool
{
    $users = loadUsers();
    foreach ($users as $index => $user) {
        if (($user['id'] ?? '') === $userId) {
            $wishlist = is_array($user['wishlist'] ?? null) ? $user['wishlist'] : [];
            if (!in_array($productId, $wishlist, true)) {
                $wishlist[] = $productId;
            }
            $users[$index]['wishlist'] = $wishlist;
            saveUsers($users);
            return true;
        }
    }
    return false;
}

function removeWishlistItem(string $userId, string $productId): bool
{
    $users = loadUsers();
    foreach ($users as $index => $user) {
        if (($user['id'] ?? '') === $userId) {
            $wishlist = is_array($user['wishlist'] ?? null) ? $user['wishlist'] : [];
            $wishlist = array_values(array_filter($wishlist, fn($item) => $item !== $productId));
            $users[$index]['wishlist'] = $wishlist;
            saveUsers($users);
            return true;
        }
    }
    return false;
}

function createStripeCheckoutSession(array $cartItems, string $successUrl, string $cancelUrl): ?array
{
    if (empty(STRIPE_SECRET_KEY) || str_contains(STRIPE_SECRET_KEY, 'YOUR_SECRET_KEY')) {
        $simId = 'sim_sess_' . uniqid();
        $simUrl = str_replace('{CHECKOUT_SESSION_ID}', $simId, $successUrl);
        return [
            'id' => $simId,
            'url' => $simUrl,
        ];
    }

    $fields = [
        'payment_method_types[]' => 'card',
        'mode' => 'payment',
        'success_url' => $successUrl,
        'cancel_url' => $cancelUrl,
    ];

    foreach ($cartItems as $index => $item) {
        $unitAmount = round(parsePrice((string)($item['price'] ?? '0')) * 100);
        $fields["line_items[{$index}][price_data][currency]"] = STORE_CURRENCY;
        $fields["line_items[{$index}][price_data][product_data][name]"] = $item['name'] ?? 'Item';
        $fields["line_items[{$index}][price_data][unit_amount]"] = $unitAmount;
        $fields["line_items[{$index}][quantity]"] = (int)($item['quantity'] ?? 1);
    }

    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, STRIPE_SECRET_KEY . ':');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return null;
    }

    $result = json_decode($response, true);
    if (isset($result['id']) && isset($result['url'])) {
        return $result;
    }

    return null;
}

function getKhaltiApiBaseUrl(): string
{
    if (defined('KHALTI_SANDBOX') && !KHALTI_SANDBOX) {
        return 'https://khalti.com/api/v2/';
    }
    return 'https://dev.khalti.com/api/v2/';
}

function initiateKhaltiPayment(array $cartItems, float $total, string $returnUrl, string $orderId, array $customerInfo = []): ?array
{
    if (empty(KHALTI_SECRET_KEY) || str_contains(KHALTI_SECRET_KEY, 'YOUR_SECRET_KEY')) {
        $simPidx = 'sim_pidx_' . uniqid();
        $simUrl = $returnUrl . (str_contains($returnUrl, '?') ? '&' : '?') . 'pidx=' . urlencode($simPidx) . '&amount=' . urlencode((string)round($total * 100)) . '&purchase_order_id=' . urlencode($orderId);
        return [
            'payment_url' => $simUrl,
            'pidx' => $simPidx,
        ];
    }

    $amount = max(1000, (int)round($total * 100)); // paisa (minimum 1000 paisa = Rs 10)

    $productDetails = [];
    foreach ($cartItems as $it) {
        $unitPricePaisa = (int)round(parsePrice((string)($it['price'] ?? '0')) * 100);
        $qty = max(1, (int)($it['quantity'] ?? 1));
        $productDetails[] = [
            'identity' => (string)($it['id'] ?? uniqid()),
            'name' => (string)($it['name'] ?? 'Handmade Item'),
            'total_price' => $unitPricePaisa * $qty,
            'quantity' => $qty,
            'unit_price' => $unitPricePaisa,
        ];
    }

    $payload = [
        'return_url' => $returnUrl,
        'website_url' => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        'amount' => $amount,
        'purchase_order_id' => $orderId,
        'purchase_order_name' => 'Miko Order #' . substr($orderId, -6),
    ];

    if (!empty($customerInfo)) {
        $payload['customer_info'] = [
            'name' => $customerInfo['name'] ?? 'Customer',
            'email' => $customerInfo['email'] ?? 'customer@example.com',
            'phone' => $customerInfo['phone'] ?? '9800000000',
        ];
    }

    if (!empty($productDetails)) {
        $payload['product_details'] = $productDetails;
    }

    $endpoints = [
        getKhaltiApiBaseUrl() . 'epayment/initiate/',
        'https://a.khalti.com/api/v2/epayment/initiate/',
    ];

    foreach ($endpoints as $url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Key ' . KHALTI_SECRET_KEY,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!$error && ($httpCode === 200 || $httpCode === 201)) {
            $result = json_decode((string)$response, true);
            if (isset($result['payment_url'], $result['pidx'])) {
                return $result;
            }
        }
    }

    return null;
}

function verifyKhaltiPayment(string $pidx): ?array
{
    if (empty(KHALTI_SECRET_KEY) || str_contains(KHALTI_SECRET_KEY, 'YOUR_SECRET_KEY') || str_starts_with($pidx, 'sim_')) {
        return [
            'status' => 'Completed',
            'transaction_id' => 'sim_tx_' . uniqid(),
            'pidx' => $pidx,
        ];
    }

    $payload = ['pidx' => $pidx];

    $endpoints = [
        getKhaltiApiBaseUrl() . 'epayment/lookup/',
        'https://a.khalti.com/api/v2/epayment/lookup/',
    ];

    foreach ($endpoints as $url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Key ' . KHALTI_SECRET_KEY,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!$error && $httpCode === 200) {
            $result = json_decode((string)$response, true);
            if (!empty($result) && is_array($result)) {
                return $result;
            }
        }
    }

    return null;
}
