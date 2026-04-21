<?php
// Core Functions for Decentrazie E-Commerce

// Database connection
function connectDB() {
    try {
        $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $conn;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// User Functions
function registerUser($username, $email, $password, $wallet_address = null) {
    $conn = connectDB();
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    
    if($stmt->rowCount() > 0) {
        return false;
    }
    
    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Generate referral code
    $referral_code = generateReferralCode();
    
    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, wallet_address, referral_code) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$username, $email, $password_hash, $wallet_address, $referral_code]);
}

function loginUser($email, $password) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($user && password_verify($password, $user['password_hash'])) {
        // Update last login
        $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        return $user;
    }
    
    return false;
}

function generateReferralCode() {
    return strtoupper(substr(md5(uniqid()), 0, 8));
}

// Product Functions
function getFeaturedProducts($limit = 8) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.id 
                           WHERE p.is_featured = 1 AND p.is_active = 1 
                           ORDER BY p.created_at DESC 
                           LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getLatestProducts($limit = 8) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.id 
                           WHERE p.is_active = 1 
                           ORDER BY p.created_at DESC 
                           LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductsByCategory($category_slug, $limit = 20) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.id 
                           WHERE c.slug = ? AND p.is_active = 1 
                           ORDER BY p.created_at DESC 
                           LIMIT ?");
    $stmt->execute([$category_slug, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductById($id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.id 
                           WHERE p.id = ? AND p.is_active = 1");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProductImage($product_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT image_url FROM product_images 
                           WHERE product_id = ? AND is_main = 1");
    $stmt->execute([$product_id]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $image ? $image['image_url'] : 'assets/images/placeholder.jpg';
}

function searchProducts($query, $category_id = null, $min_price = null, $max_price = null, $sort = 'relevance') {
    $conn = connectDB();
    
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE p.is_active = 1 AND (p.name LIKE ? OR p.description LIKE ?)";
    
    $params = ["%$query%", "%$query%"];
    
    if($category_id) {
        $sql .= " AND p.category_id = ?";
        $params[] = $category_id;
    }
    
    if($min_price) {
        $sql .= " AND p.price_usd >= ?";
        $params[] = $min_price;
    }
    
    if($max_price) {
        $sql .= " AND p.price_usd <= ?";
        $params[] = $max_price;
    }
    
    switch($sort) {
        case 'price_low':
            $sql .= " ORDER BY p.price_usd ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY p.price_usd DESC";
            break;
        case 'newest':
            $sql .= " ORDER BY p.created_at DESC";
            break;
        case 'rating':
            $sql .= " ORDER BY p.rating_average DESC";
            break;
        default:
            $sql .= " ORDER BY p.name ASC";
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Category Functions
function getCategories() {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoryIcon($category_name) {
    $icons = [
        'Electronics' => 'laptop',
        'Fashion' => 'tshirt',
        'Home & Garden' => 'home',
        'Sports' => 'football-ball',
        'Books' => 'book'
    ];
    
    return $icons[$category_name] ?? 'box';
}

// Cart Functions
function addToCart($user_id, $product_id, $quantity = 1, $variation_id = null) {
    $conn = connectDB();
    
    // Get product info
    $product = getProductById($product_id);
    if(!$product) {
        return false;
    }
    
    // Check if item already in cart
    $stmt = $conn->prepare("SELECT id, quantity FROM shopping_cart 
                           WHERE user_id = ? AND product_id = ? AND variation_id = ?");
    $stmt->execute([$user_id, $product_id, $variation_id]);
    $cart_item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($cart_item) {
        // Update quantity
        $new_quantity = $cart_item['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE shopping_cart SET quantity = ?, updated_at = NOW() 
                               WHERE id = ?");
        return $stmt->execute([$new_quantity, $cart_item['id']]);
    } else {
        // Add new item
        $stmt = $conn->prepare("INSERT INTO shopping_cart 
                               (user_id, product_id, variation_id, quantity, price_usd, price_eth) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$user_id, $product_id, $variation_id, $quantity, 
                              $product['price_usd'], $product['price_eth']]);
    }
}

function getCartItems($user_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT ci.*, p.name as product_name, p.image_url 
                           FROM shopping_cart ci 
                           JOIN products p ON ci.product_id = p.id 
                           WHERE ci.user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCartCount($user_id = null) {
    if(!$user_id && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    
    if(!$user_id) {
        return 0;
    }
    
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT SUM(quantity) as count FROM shopping_cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['count'] ?: 0;
}

function removeFromCart($user_id, $product_id, $variation_id = null) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("DELETE FROM shopping_cart 
                           WHERE user_id = ? AND product_id = ? AND variation_id = ?");
    return $stmt->execute([$user_id, $product_id, $variation_id]);
}

function updateCartItemQuantity($user_id, $product_id, $quantity, $variation_id = null) {
    $conn = connectDB();
    
    if($quantity <= 0) {
        return removeFromCart($user_id, $product_id, $variation_id);
    }
    
    $stmt = $conn->prepare("UPDATE shopping_cart SET quantity = ?, updated_at = NOW() 
                           WHERE user_id = ? AND product_id = ? AND variation_id = ?");
    return $stmt->execute([$quantity, $user_id, $product_id, $variation_id]);
}

// Wishlist Functions
function addToWishlist($user_id, $product_id) {
    $conn = connectDB();
    
    // Check if already in wishlist
    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    
    if($stmt->rowCount() > 0) {
        return false; // Already in wishlist
    }
    
    $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    return $stmt->execute([$user_id, $product_id]);
}

function getWishlistItems($user_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT w.*, p.name, p.price_usd, p.price_eth, p.image_url 
                           FROM wishlist w 
                           JOIN products p ON w.product_id = p.id 
                           WHERE w.user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Order Functions
function createOrder($user_id, $cart_items, $shipping_address, $payment_method, $currency = 'USD') {
    $conn = connectDB();
    
    try {
        $conn->beginTransaction();
        
        // Calculate totals
        $subtotal_usd = 0;
        $subtotal_eth = 0;
        
        foreach($cart_items as $item) {
            $subtotal_usd += $item['price_usd'] * $item['quantity'];
            $subtotal_eth += $item['price_eth'] * $item['quantity'];
        }
        
        $tax_usd = $subtotal_usd * 0.08; // 8% tax
        $shipping_usd = 10.00; // Fixed shipping
        $total_usd = $subtotal_usd + $tax_usd + $shipping_usd;
        
        $tax_eth = $subtotal_eth * 0.08;
        $shipping_eth = 0.003; // Fixed ETH shipping
        $total_eth = $subtotal_eth + $tax_eth + $shipping_eth;
        
        // Generate order number
        $order_number = 'ORD' . date('Y') . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        
        // Create order
        $stmt = $conn->prepare("INSERT INTO orders 
                               (order_number, user_id, payment_method, currency, 
                                subtotal_usd, tax_usd, shipping_usd, total_usd,
                                subtotal_eth, tax_eth, shipping_eth, total_eth,
                                shipping_address, billing_address) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([$order_number, $user_id, $payment_method, $currency,
                       $subtotal_usd, $tax_usd, $shipping_usd, $total_usd,
                       $subtotal_eth, $tax_eth, $shipping_eth, $total_eth,
                       json_encode($shipping_address), json_encode($shipping_address)]);
        
        $order_id = $conn->lastInsertId();
        
        // Add order items
        foreach($cart_items as $item) {
            $stmt = $conn->prepare("INSERT INTO order_items 
                                   (order_id, product_id, product_name, product_sku, quantity, 
                                    price_usd, price_eth, total_usd, total_eth) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $product_total_usd = $item['price_usd'] * $item['quantity'];
            $product_total_eth = $item['price_eth'] * $item['quantity'];
            
            $stmt->execute([$order_id, $item['product_id'], $item['product_name'], 
                          $item['sku'], $item['quantity'], $item['price_usd'], 
                          $item['price_eth'], $product_total_usd, $product_total_eth]);
            
            // Update product stock
            $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ?, 
                                   sales_count = sales_count + ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['quantity'], $item['product_id']]);
        }
        
        // Clear cart
        $stmt = $conn->prepare("DELETE FROM shopping_cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $conn->commit();
        return $order_id;
        
    } catch(Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function getUserOrders($user_id, $limit = 10) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? 
                           ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Review Functions
function addProductReview($product_id, $user_id, $rating, $title, $review_text) {
    $conn = connectDB();
    
    try {
        $conn->beginTransaction();
        
        // Check if user has purchased the product
        $stmt = $conn->prepare("SELECT oi.id FROM order_items oi 
                               JOIN orders o ON oi.order_id = o.id 
                               WHERE oi.product_id = ? AND o.user_id = ? AND o.status = 'delivered'");
        $stmt->execute([$product_id, $user_id]);
        $is_verified_purchase = $stmt->rowCount() > 0;
        
        // Add review
        $stmt = $conn->prepare("INSERT INTO product_reviews 
                               (product_id, user_id, rating, title, review_text, is_verified_purchase) 
                               VALUES (?, ?, ?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE 
                               rating = VALUES(rating), title = VALUES(title), 
                               review_text = VALUES(review_text), updated_at = NOW()");
        
        $stmt->execute([$product_id, $user_id, $rating, $title, $review_text, $is_verified_purchase]);
        
        // Update product rating
        $stmt = $conn->prepare("UPDATE products p SET 
                               rating_average = (SELECT AVG(rating) FROM product_reviews pr 
                                              WHERE pr.product_id = p.id AND pr.is_active = 1),
                               rating_count = (SELECT COUNT(*) FROM product_reviews pr 
                                             WHERE pr.product_id = p.id AND pr.is_active = 1)
                               WHERE p.id = ?");
        $stmt->execute([$product_id]);
        
        $conn->commit();
        return true;
        
    } catch(Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

function getProductReviews($product_id, $limit = 10) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT pr.*, u.username 
                           FROM product_reviews pr 
                           JOIN users u ON pr.user_id = u.id 
                           WHERE pr.product_id = ? AND pr.is_active = 1 
                           ORDER BY pr.created_at DESC LIMIT ?");
    $stmt->execute([$product_id, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Currency Functions
function getCurrencyRates() {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT * FROM currency_rates");
    $stmt->execute();
    $rates = [];
    
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rates[$row['from_currency'] . '_' . $row['to_currency']] = $row['rate'];
    }
    
    return $rates;
}

function convertCurrency($amount, $from_currency, $to_currency) {
    if($from_currency === $to_currency) {
        return $amount;
    }
    
    $rates = getCurrencyRates();
    $key = $from_currency . '_' . $to_currency;
    
    if(isset($rates[$key])) {
        return $amount * $rates[$key];
    }
    
    return $amount;
}

// Statistics Functions
function getTotalProducts($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE is_active = 1");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getTotalUsers($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getTotalOrders($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE status != 'cancelled'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

// Utility Functions
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function formatPrice($price, $currency = 'USD') {
    $symbols = [
        'USD' => '$',
        'EUR' => 'â¬',
        'GBP' => 'Â£',
        'ETH' => 'ETH',
        'BTC' => 'BTC'
    ];
    
    $symbol = $symbols[$currency] ?? $currency;
    
    if($currency === 'ETH' || $currency === 'BTC') {
        return number_format($price, 6) . ' ' . $symbol;
    }
    
    return $symbol . number_format($price, 2);
}

function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function requireLogin() {
    if(!isUserLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Security Functions
function logActivity($user_id, $action, $details = null) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("INSERT INTO audit_log 
                           (user_id, action, details, ip_address, user_agent) 
                           VALUES (?, ?, ?, ?, ?)");
    
    $stmt->execute([$user_id, $action, json_encode($details), 
                   $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function generateCSRFToken() {
    if(!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateToken();
    }
    return $_SESSION['csrf_token'];
}

// Notification Functions
function showNotification($message, $type = 'info') {
    $_SESSION['notification'] = [
        'message' => $message,
        'type' => $type
    ];
}

function getNotification() {
    if(isset($_SESSION['notification'])) {
        $notification = $_SESSION['notification'];
        unset($_SESSION['notification']);
        return $notification;
    }
    return null;
}

// Pagination Function
function paginate($query, $page = 1, $per_page = 10) {
    $offset = ($page - 1) * $per_page;
    
    // Add LIMIT and OFFSET to query
    $paginated_query = $query . " LIMIT $per_page OFFSET $offset";
    
    return $paginated_query;
}

// File Upload Function
function uploadFile($file, $target_dir, $allowed_types = ['jpg', 'jpeg', 'png', 'gif']) {
    if(!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if(!in_array($file_extension, $allowed_types)) {
        return false;
    }
    
    // Generate unique filename
    $filename = uniqid() . '.' . $file_extension;
    $target_path = $target_dir . '/' . $filename;
    
    if(move_uploaded_file($file['tmp_name'], $target_path)) {
        return $filename;
    }
    
    return false;
}
?>
