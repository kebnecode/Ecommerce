<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/payment.php';

// Check if user is logged in
if(!isUserLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode('cart.php'));
    exit;
}

// Get cart items
$cart_items = getCartItems($_SESSION['user_id']);

// Calculate totals
$subtotal_usd = 0;
$subtotal_eth = 0;
$total_items = 0;

foreach($cart_items as $item) {
    $subtotal_usd += $item['price_usd'] * $item['quantity'];
    $subtotal_eth += ($item['price_eth'] ?? 0) * $item['quantity'];
    $total_items += $item['quantity'];
}

$tax_usd = $subtotal_usd * 0.08; // 8% tax
$shipping_usd = $subtotal_usd >= 100 ? 0 : 10; // Free shipping over $100
$total_usd = $subtotal_usd + $tax_usd + $shipping_usd;

$tax_eth = $subtotal_eth * 0.08;
$shipping_eth = 0.003; // Fixed ETH shipping
$total_eth = $subtotal_eth + $tax_eth + $shipping_eth;

// Handle cart updates
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(isset($_POST['update_cart'])) {
        foreach($_POST['quantities'] as $product_id => $quantity) {
            $quantity = intval($quantity);
            if($quantity > 0) {
                updateCartItemQuantity($_SESSION['user_id'], $product_id, $quantity);
            } else {
                removeFromCart($_SESSION['user_id'], $product_id);
            }
        }
        header('Location: cart.php');
        exit;
    }
    
    if(isset($_POST['remove_item'])) {
        $product_id = intval($_POST['product_id']);
        removeFromCart($_SESSION['user_id'], $product_id);
        header('Location: cart.php');
        exit;
    }
    
    if(isset($_POST['apply_coupon'])) {
        $coupon_code = sanitizeInput($_POST['coupon_code'] ?? '');
        // Apply coupon logic here
        showNotification('Coupon applied successfully!', 'success');
    }
}

// Initialize payment gateway
$payment_gateway = new PaymentGateway($conn);
$supported_currencies = $payment_gateway->getSupportedCurrencies();
$crypto_currencies = $payment_gateway->getCryptoCurrencies();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Web3.js -->
    <script src="https://cdn.jsdelivr.net/npm/web3@latest/dist/web3.min.js"></script>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="deals.php">Deals</a>
                    </li>
                </ul>
                
                <!-- Search Bar -->
                <form class="d-flex me-3" action="search.php" method="GET">
                    <input class="form-control me-2" type="search" name="q" placeholder="Search products...">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
                
                <!-- User Actions -->
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a></li>
                            <li><a class="dropdown-item" href="orders.php">
                                <i class="fas fa-shopping-bag"></i> My Orders
                            </a></li>
                            <li><a class="dropdown-item" href="wishlist.php">
                                <i class="fas fa-heart"></i> Wishlist
                            </a></li>
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-cog"></i> Profile
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a></li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Cart
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cart-count">
                                <?php echo getCartCount(); ?>
                            </span>
                        </a>
                    </li>
                    
                    <!-- Wallet Connection -->
                    <li class="nav-item">
                        <button class="btn btn-outline-light ms-2" id="connectWallet">
                            <i class="fas fa-wallet"></i> Connect Wallet
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Breadcrumb -->
    <section class="py-3 bg-light">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Shopping Cart</li>
                </ol>
            </nav>
        </div>
    </section>

    <!-- Cart Section -->
    <section class="py-5">
        <div class="container">
            <h1 class="mb-4" data-aos="fade-up">
                <i class="fas fa-shopping-cart me-2"></i>Shopping Cart
                <span class="badge bg-primary ms-2"><?php echo $total_items; ?> items</span>
            </h1>

            <?php if(empty($cart_items)): ?>
                <div class="text-center py-5" data-aos="fade-up">
                    <i class="fas fa-shopping-cart fa-4x text-muted mb-4"></i>
                    <h3>Your cart is empty</h3>
                    <p class="text-muted mb-4">Looks like you haven't added anything to your cart yet.</p>
                    <a href="products.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="row">
                    <!-- Cart Items -->
                    <div class="col-lg-8" data-aos="fade-right">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Cart Items</h5>
                            </div>
                            <div class="card-body">
                                <!-- Cart Update Form -->
                                <form method="POST" id="cartUpdateForm">
                                    <input type="hidden" name="update_cart" value="1">
                                    
                                    <?php foreach($cart_items as $index => $item): ?>
                                        <div class="cart-item border-bottom pb-3 mb-3">
                                            <div class="row align-items-center">
                                                <!-- Product Image -->
                                                <div class="col-md-2">
                                                    <img src="<?php echo getProductImage($item['product_id']); ?>" 
                                                         class="img-fluid rounded" 
                                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                                </div>
                                                
                                                <!-- Product Details -->
                                                <div class="col-md-4">
                                                    <h6 class="mb-1">
                                                        <a href="product.php?id=<?php echo $item['product_id']; ?>" class="text-decoration-none">
                                                            <?php echo htmlspecialchars($item['product_name']); ?>
                                                        </a>
                                                    </h6>
                                                    <p class="text-muted small mb-1">SKU: <?php echo htmlspecialchars($item['sku']); ?></p>
                                                    <p class="text-muted small mb-0">
                                                        <?php echo $payment_gateway->formatAmount($item['price_usd'], 'USD'); ?>
                                                        <?php if($item['price_eth']): ?>
                                                            / <?php echo $payment_gateway->formatAmount($item['price_eth'], 'ETH'); ?>
                                                        <?php endif; ?>
                                                    </p>
                                                </div>
                                                
                                                <!-- Quantity -->
                                                <div class="col-md-3">
                                                    <div class="input-group" style="width: 120px;">
                                                        <input type="number" class="form-control text-center" 
                                                               name="quantities[<?php echo $item['product_id']; ?>]" 
                                                               value="<?php echo $item['quantity']; ?>" 
                                                               min="1" max="99">
                                                        <span class="input-group-text">qty</span>
                                                    </div>
                                                </div>
                                                
                                                <!-- Item Total -->
                                                <div class="col-md-2 text-end">
                                                    <div class="fw-bold">
                                                        <?php echo $payment_gateway->formatAmount($item['price_usd'] * $item['quantity'], 'USD'); ?>
                                                    </div>
                                                    <?php if($item['price_eth']): ?>
                                                        <div class="text-muted small">
                                                            <?php echo $payment_gateway->formatAmount($item['price_eth'] * $item['quantity'], 'ETH'); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <!-- Remove Button -->
                                                <div class="col-md-1 text-end">
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="remove_item" value="1">
                                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                                onclick="return confirm('Remove this item from cart?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <!-- Update Cart Button -->
                                    <div class="text-end mt-3">
                                        <button type="submit" class="btn btn-outline-primary">
                                            <i class="fas fa-sync-alt me-2"></i>Update Cart
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Coupon Code -->
                        <div class="card mt-3">
                            <div class="card-body">
                                <h6 class="mb-3">Have a coupon code?</h6>
                                <form method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="apply_coupon" value="1">
                                    <input type="text" class="form-control" name="coupon_code" 
                                           placeholder="Enter coupon code">
                                    <button type="submit" class="btn btn-outline-primary">Apply</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="col-lg-4" data-aos="fade-left">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Order Summary</h5>
                            </div>
                            <div class="card-body">
                                <!-- Currency Selector -->
                                <div class="mb-3">
                                    <label class="form-label">Display Currency</label>
                                    <select class="form-select" id="currencySelector" onchange="updateCurrencyDisplay()">
                                        <?php foreach($supported_currencies as $currency): ?>
                                            <option value="<?php echo $currency; ?>" <?php echo $currency === 'USD' ? 'selected' : ''; ?>>
                                                <?php echo $currency; ?>
                                                <?php if(in_array($currency, $crypto_currencies)): ?>
                                                    <i class="fab fa-<?php echo $currency === 'ETH' ? 'ethereum' : 'bitcoin'; ?>"></i>
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Price Breakdown -->
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal (<?php echo $total_items; ?> items)</span>
                                        <span id="subtotal"><?php echo $payment_gateway->formatAmount($subtotal_usd, 'USD'); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tax (8%)</span>
                                        <span id="tax"><?php echo $payment_gateway->formatAmount($tax_usd, 'USD'); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Shipping</span>
                                        <span id="shipping">
                                            <?php echo $shipping_usd === 0 ? 'FREE' : $payment_gateway->formatAmount($shipping_usd, 'USD'); ?>
                                        </span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between fw-bold fs-5">
                                        <span>Total</span>
                                        <span id="total"><?php echo $payment_gateway->formatAmount($total_usd, 'USD'); ?></span>
                                    </div>
                                </div>

                                <!-- Crypto Payment Option -->
                                <div class="alert alert-info mb-3">
                                    <i class="fab fa-ethereum me-2"></i>
                                    <strong>Crypto Discount:</strong> Pay with ETH or BTC and get 5% off!
                                </div>

                                <!-- Checkout Button -->
                                <div class="d-grid gap-2">
                                    <button class="btn btn-primary btn-lg" onclick="proceedToCheckout('fiat')">
                                        <i class="fas fa-credit-card me-2"></i>Proceed to Checkout
                                    </button>
                                    <button class="btn btn-outline-primary" onclick="proceedToCheckout('crypto')">
                                        <i class="fab fa-ethereum me-2"></i>Pay with Crypto
                                    </button>
                                </div>

                                <!-- Security Info -->
                                <div class="mt-3 text-center">
                                    <small class="text-muted">
                                        <i class="fas fa-shield-alt me-1"></i>
                                        Secure checkout powered by blockchain technology
                                    </small>
                                </div>

                                <!-- Accepted Payments -->
                                <div class="mt-3">
                                    <h6>Accepted Payment Methods</h6>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <span class="badge bg-primary">Visa</span>
                                        <span class="badge bg-primary">Mastercard</span>
                                        <span class="badge bg-warning text-dark">PayPal</span>
                                        <span class="badge bg-dark">ETH</span>
                                        <span class="badge bg-warning text-dark">BTC</span>
                                        <span class="badge bg-secondary">Bank Transfer</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Shipping Info -->
                        <div class="card mt-3">
                            <div class="card-body">
                                <h6 class="mb-2">
                                    <i class="fas fa-shipping-fast me-2"></i>Shipping Information
                                </h6>
                                <ul class="small mb-0">
                                    <li>Free shipping on orders over $100</li>
                                    <li>Express delivery available</li>
                                    <li>International shipping supported</li>
                                    <li>Track your order online</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Return Policy -->
                        <div class="card mt-3">
                            <div class="card-body">
                                <h6 class="mb-2">
                                    <i class="fas fa-undo me-2"></i>Return Policy
                                </h6>
                                <p class="small mb-0">30-day return policy on all items. Items must be unused and in original packaging.</p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Recommended Products -->
    <?php if(!empty($cart_items)): ?>
        <section class="py-5 bg-light">
            <div class="container">
                <h3 class="mb-4" data-aos="fade-up">You May Also Like</h3>
                <div class="row g-4">
                    <?php
                    // Get recommended products based on cart items
                    $conn = connectDB();
                    $category_ids = array_unique(array_column($cart_items, 'category_id'));
                    $placeholders = str_repeat('?,', count($category_ids) - 1) . '?';
                    $stmt = $conn->prepare("SELECT * FROM products WHERE category_id IN ($placeholders) AND is_active = 1 ORDER BY RAND() LIMIT 4");
                    $stmt->execute($category_ids);
                    $recommended = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach($recommended as $index => $product):
                    ?>
                        <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                            <div class="card product-card h-100">
                                <div class="product-image-container">
                                    <img src="<?php echo getProductImage($product['id']); ?>" 
                                         class="card-img-top product-image" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php if($product['is_featured']): ?>
                                        <span class="badge bg-danger position-absolute top-0 start-0 m-2">Featured</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">
                                        <a href="product.php?id=<?php echo $product['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </a>
                                    </h5>
                                    <div class="mt-auto">
                                        <div class="fw-bold mb-2">
                                            <?php echo $payment_gateway->formatAmount($product['price_usd'], 'USD'); ?>
                                        </div>
                                        <button class="btn btn-primary btn-sm w-100" onclick="addToCart(<?php echo $product['id']; ?>)">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <h5><i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?></h5>
                    <p>Your trusted decentralized e-commerce platform</p>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
                <div class="col-lg-2">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="about.php" class="text-white text-decoration-none">About Us</a></li>
                        <li><a href="contact.php" class="text-white text-decoration-none">Contact</a></li>
                        <li><a href="faq.php" class="text-white text-decoration-none">FAQ</a></li>
                        <li><a href="terms.php" class="text-white text-decoration-none">Terms</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6>Customer Service</h6>
                    <ul class="list-unstyled">
                        <li><a href="shipping.php" class="text-white text-decoration-none">Shipping Info</a></li>
                        <li><a href="returns.php" class="text-white text-decoration-none">Returns</a></li>
                        <li><a href="support.php" class="text-white text-decoration-none">Support</a></li>
                        <li><a href="track.php" class="text-white text-decoration-none">Track Order</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6>Payment Methods</h6>
                    <div class="payment-icons">
                        <i class="fab fa-ethereum fa-2x me-2"></i>
                        <i class="fab fa-bitcoin fa-2x me-2"></i>
                        <i class="fab fa-cc-visa fa-2x me-2"></i>
                        <i class="fab fa-cc-mastercard fa-2x me-2"></i>
                        <i class="fab fa-cc-paypal fa-2x"></i>
                    </div>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/wallet.js"></script>

    <script>
        // Store original values
        const originalValues = {
            subtotal: <?php echo $subtotal_usd; ?>,
            tax: <?php echo $tax_usd; ?>,
            shipping: <?php echo $shipping_usd; ?>,
            total: <?php echo $total_usd; ?>
        };

        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true
        });

        // Update currency display
        function updateCurrencyDisplay() {
            const currency = document.getElementById('currencySelector').value;
            const isCrypto = ['ETH', 'BTC'].includes(currency);
            
            // Convert values
            fetch('api/convert_currency.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    amount: originalValues.total,
                    from_currency: 'USD',
                    to_currency: currency
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    const convertedSubtotal = originalValues.subtotal * data.rate;
                    const convertedTax = originalValues.tax * data.rate;
                    const convertedShipping = originalValues.shipping * data.rate;
                    const convertedTotal = originalValues.total * data.rate;
                    
                    // Update display
                    document.getElementById('subtotal').textContent = formatCurrency(convertedSubtotal, currency);
                    document.getElementById('tax').textContent = formatCurrency(convertedTax, currency);
                    document.getElementById('shipping').textContent = convertedShipping === 0 ? 'FREE' : formatCurrency(convertedShipping, currency);
                    document.getElementById('total').textContent = formatCurrency(convertedTotal, currency);
                }
            })
            .catch(error => {
                console.error('Currency conversion error:', error);
            });
        }

        // Format currency
        function formatCurrency(amount, currency) {
            if(['ETH', 'BTC'].includes(currency)) {
                return amount.toFixed(6) + ' ' + currency;
            }
            
            const symbols = {
                'USD': '$',
                'EUR': 'â¬',
                'GBP': 'Â£',
                'JPY': 'Â¥',
                'CAD': 'C$',
                'AUD': 'A$',
                'CHF': 'CHF ',
                'CNY': 'Â¥',
                'INR': 'â¹'
            };
            
            const symbol = symbols[currency] || currency + ' ';
            
            if(['JPY', 'CNY', 'INR'].includes(currency)) {
                return symbol + Math.round(amount);
            }
            
            return symbol + amount.toFixed(2);
        }

        // Proceed to checkout
        function proceedToCheckout(type) {
            if(type === 'crypto') {
                // Check if wallet is connected
                if(!window.walletManager || !window.walletManager.isConnected) {
                    showNotification('Please connect your wallet first', 'warning');
                    document.getElementById('connectWallet').click();
                    return;
                }
                
                // Redirect to crypto checkout
                window.location.href = 'checkout.php?type=crypto';
            } else {
                // Redirect to regular checkout
                window.location.href = 'checkout.php';
            }
        }

        // Add to cart function
        function addToCart(productId) {
            fetch('api/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: 1
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showNotification('Product added to cart!', 'success');
                    updateCartCount();
                    // Reload page to show updated cart
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    showNotification(data.message || 'Failed to add to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to add to cart', 'error');
            });
        }

        // Update cart count
        function updateCartCount() {
            fetch('api/cart_count.php')
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('cart-count').textContent = data.count;
                    }
                });
        }

        // Auto-save cart changes
        let timeout;
        document.querySelectorAll('input[name="quantities[]"]').forEach(input => {
            input.addEventListener('change', function() {
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    document.getElementById('cartUpdateForm').submit();
                }, 1000);
            });
        });
    </script>
</body>
</html>
