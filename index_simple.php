<?php
// Naason-Store Simple Version - No Database Required
// This will work immediately without any database setup

// Define constants
define('SITE_NAME', 'Naason-Store');
define('SITE_URL', 'http://localhost:8000');
define('NGN_SYMBOL', 'â¦');
define('NGN_ENABLED', true);

// Demo exchange rates
$exchange_rates = [
    'USD' => 1,
    'NGN' => 780.50,
    'EUR' => 0.92,
    'GBP' => 0.79,
    'ETH' => 0.0003,
    'BTC' => 0.000023
];

// Demo products with real images
$demo_products = [
    [
        'name' => 'iPhone 15 Pro Max',
        'price_usd' => 699.99,
        'price_eth' => 0.21,
        'category' => 'Electronics',
        'image' => 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=300&h=200&fit=crop',
        'description' => 'Latest Apple iPhone with titanium design and A17 Pro chip'
    ],
    [
        'name' => 'Sony WH-1000XM5',
        'price_usd' => 199.99,
        'price_eth' => 0.06,
        'category' => 'Electronics', 
        'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=300&h=200&fit=crop',
        'description' => 'Industry-leading noise canceling wireless headphones'
    ],
    [
        'name' => 'Nike Air Max 270',
        'price_usd' => 129.99,
        'price_eth' => 0.039,
        'category' => 'Sports',
        'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=300&h=200&fit=crop',
        'description' => 'Comfortable running shoes with Max Air unit'
    ],
    [
        'name' => 'Apple Watch Series 9',
        'price_usd' => 299.99,
        'price_eth' => 0.09,
        'category' => 'Electronics',
        'image' => 'https://images.unsplash.com/photo-1551816230-ef5deaed4a26?w=300&h=200&fit=crop',
        'description' => 'Advanced smartwatch with health monitoring and fitness tracking'
    ],
    [
        'name' => 'Adidas Backpack',
        'price_usd' => 49.99,
        'price_eth' => 0.015,
        'category' => 'Fashion',
        'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=300&h=200&fit=crop',
        'description' => 'Durable backpack with laptop compartment'
    ],
    [
        'name' => 'Ray-Ban Sunglasses',
        'price_usd' => 159.99,
        'price_eth' => 0.048,
        'category' => 'Fashion',
        'image' => 'https://images.unsplash.com/photo-1473496169904-658ba7c44d8f?w=300&h=200&fit=crop',
        'description' => 'Classic aviator sunglasses with UV protection'
    ]
];

// Format currency function
function formatCurrency($amount, $currency) {
    global $exchange_rates;
    
    if($currency === 'NGN') {
        return NGN_SYMBOL . number_format($amount, 0);
    } elseif($currency === 'ETH') {
        return number_format($amount, 6) . ' ETH';
    } elseif($currency === 'BTC') {
        return number_format($amount, 8) . ' BTC';
    } else {
        $symbols = ['USD' => '$', 'EUR' => 'â¬', 'GBP' => 'Â£'];
        $symbol = $symbols[$currency] ?? $currency . ' ';
        return $symbol . number_format($amount, 2);
    }
}

// Convert currency function
function convertCurrency($amount, $from, $to) {
    global $exchange_rates;
    if($from === $to) return $amount;
    return $amount * ($exchange_rates[$to] / $exchange_rates[$from]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Your Trusted Online Store</title>
    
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
            <a class="navbar-brand" href="index_simple.php">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index_simple.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#products">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                </ul>
                
                <!-- Currency Selector -->
                <div class="d-flex me-3">
                    <select class="form-select form-select-sm" id="currencySelector">
                        <option value="USD">USD $</option>
                        <option value="NGN">NGN â¦</option>
                        <option value="EUR">EUR â¬</option>
                        <option value="GBP">GBP Â£</option>
                        <option value="ETH">ETH</option>
                    </select>
                </div>
                
                <!-- Search Bar -->
                <form class="d-flex me-3">
                    <input class="form-control" type="search" placeholder="Search products...">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
                
                <!-- User Actions -->
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="#login">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#register">Register</a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="#cart">
                            <i class="fas fa-shopping-cart"></i> Cart
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cartCount">0</span>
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

    <!-- Hero Section -->
    <section class="hero-section bg-gradient text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <div class="mb-3">
                        <span class="badge bg-warning text-dark">New Arrival</span>
                        <span class="badge bg-info ms-2">Made for Nigeria</span>
                    </div>
                    <h1 class="display-2 fw-bold mb-4 text-white" style="text-shadow: 2px 2px 4px rgba(0,0,0,0.8);">
                    Shop Smart with Naason-Store
                </h1>
                <p class="lead mb-4 text-white-50" style="font-size: 1.3rem; font-weight: 500;">
                    Nigeria's #1 E-Commerce Platform. Pay in Naira, Crypto, or Card. 
                    <br>Fast Delivery · Authentic Products · 100% Secure
                </p>
                    
                    <div class="d-flex gap-3 mb-4">
                        <a href="#products" class="btn btn-warning btn-lg">
                            <i class="fas fa-shopping-bag"></i> Start Shopping
                        </a>
                        <button class="btn btn-outline-light btn-lg" onclick="scrollToFeatures()">
                            <i class="fas fa-play-circle"></i> Watch Demo
                        </button>
                    </div>
                    
                    <!-- Trust Indicators -->
                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-shield-alt me-2"></i>
                                <span>100% Secure Payments</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-truck me-2"></i>
                                <span>Fast Nationwide Delivery</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-check-circle me-2"></i>
                                <span>Authentic Products</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-headset me-2"></i>
                                <span>24/7 Customer Support</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Methods -->
                    <div class="mt-4">
                        <small class="text-muted d-block mb-2">Accepted Payment Methods:</small>
                        <div class="d-flex gap-2">
                            <span class="badge bg-success">â¦ Naira</span>
                            <span class="badge bg-primary">â Crypto</span>
                            <span class="badge bg-info">Card Payments</span>
                            <span class="badge bg-warning text-dark">Bank Transfer</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <img src="https://images.unsplash.com/photo-1556742049-0daed4ea1225?w=600&h=400&fit=crop" 
                         class="img-fluid rounded shadow-lg" alt="Online Shopping Experience">
                    <div class="text-center mt-3">
                        <small class="text-white-50">Over 10,000+ Happy Customers Nationwide</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- NGN Currency Showcase -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6" data-aos="fade-right">
                    <h2 class="mb-4">â¦ Nigerian Naira Support</h2>
                    <p class="lead">Shop and pay in your local currency with real-time exchange rates.</p>
                    
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="card">
                                <div class="card-body text-center">
                                    <h5>$100 USD</h5>
                                    <h3 class="text-success"><?php echo formatCurrency(100, 'NGN'); ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="card">
                                <div class="card-body text-center">
                                    <h5>$500 USD</h5>
                                    <h3 class="text-success"><?php echo formatCurrency(500, 'NGN'); ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6" data-aos="fade-left">
                    <img src="https://images.unsplash.com/photo-1611974789855-9c2a0a62306e?w=500&h=300&fit=crop" 
                         class="img-fluid rounded shadow" alt="Nigerian Naira Currency">
                    <div class="text-center mt-3">
                        <small class="text-muted">Real-time exchange rates updated daily</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5" id="features">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="mb-3">Why Choose Naason-Store?</h2>
                <p class="lead text-muted">The most trusted e-commerce platform in Nigeria</p>
            </div>
            <div class="row g-4">
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="card h-100 text-center feature-card border-0 shadow">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fab fa-ethereum fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title">Cryptocurrency Ready</h5>
                            <p class="card-text">Pay with Ethereum, Bitcoin and 50+ digital currencies with instant conversion</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="card h-100 text-center feature-card border-0 shadow">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-shield-alt fa-3x text-success"></i>
                            </div>
                            <h5 class="card-title">100% Secure</h5>
                            <p class="card-text">Bank-level encryption, fraud detection, and buyer protection guarantee</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="card h-100 text-center feature-card border-0 shadow">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-truck fa-3x text-info"></i>
                            </div>
                            <h5 class="card-title">Fast Delivery</h5>
                            <p class="card-text">Same-day delivery in Lagos, 2-3 days nationwide with real-time tracking</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="400">
                    <div class="card h-100 text-center feature-card border-0 shadow">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-headset fa-3x text-warning"></i>
                            </div>
                            <h5 class="card-title">24/7 Support</h5>
                            <p class="card-text">Round-the-clock customer service via phone, chat, and email</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section class="py-5 bg-light" id="products">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Featured Products</h2>
            <div class="row g-4">
                <?php foreach($demo_products as $index => $product): ?>
                    <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                        <div class="card product-card h-100">
                            <div class="product-image-container">
                                <img src="<?php echo $product['image']; ?>" 
                                     class="card-img-top product-image" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <span class="badge bg-danger position-absolute top-0 start-0 m-2">Featured</span>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text text-muted small"><?php echo htmlspecialchars($product['category']); ?></p>
                                <p class="card-text"><?php echo htmlspecialchars($product['description']); ?></p>
                                
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <span class="fw-bold price-display" data-usd="<?php echo $product['price_usd']; ?>">
                                                <?php echo formatCurrency($product['price_usd'], 'USD'); ?>
                                            </span>
                                        </div>
                                        <div class="text-muted small">
                                            <?php echo formatCurrency($product['price_eth'], 'ETH'); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="ngn-price mb-2">
                                        <small class="text-muted">NGN Price:</small>
                                        <span class="fw-bold text-success">
                                            <?php echo formatCurrency(convertCurrency($product['price_usd'], 'USD', 'NGN'), 'NGN'); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-primary" onclick="addToCart(this, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price_usd']; ?>)">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm" onclick="addToWishlist(this)">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Live Currency Converter -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Live Currency Converter</h2>
            <div class="row justify-content-center">
                <div class="col-md-8" data-aos="fade-up">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Convert Between Currencies</h5>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Amount</label>
                                    <input type="number" class="form-control" id="convertAmount" value="100" step="0.01">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">From</label>
                                    <select class="form-select" id="fromCurrency">
                                        <option value="USD">USD</option>
                                        <option value="NGN">NGN</option>
                                        <option value="EUR">EUR</option>
                                        <option value="GBP">GBP</option>
                                        <option value="ETH">ETH</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">To</label>
                                    <select class="form-select" id="toCurrency">
                                        <option value="NGN">NGN</option>
                                        <option value="USD">USD</option>
                                        <option value="EUR">EUR</option>
                                        <option value="GBP">GBP</option>
                                        <option value="ETH">ETH</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="text-center">
                                <div class="p-4 bg-light rounded">
                                    <h3 id="conversionResult">$100.00 = â¦78,050.00</h3>
                                </div>
                            </div>
                            
                            <button class="btn btn-primary w-100" onclick="performConversion()">Convert</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <h5><i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?></h5>
                    <p>Your trusted e-commerce platform with NGN support</p>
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
                        <li><a href="#" class="text-white text-decoration-none">About Us</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Contact</a></li>
                        <li><a href="#" class="text-white text-decoration-none">FAQ</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Terms</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6>Customer Service</h6>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white text-decoration-none">Shipping Info</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Returns</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Support</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Track Order</a></li>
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
                <p class="small text-muted">Demo Mode - Working Without Database</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="assets/js/main.js"></script>

    <script>
        // Exchange rates (same as PHP)
        const rates = {
            USD: 1,
            NGN: 780.50,
            EUR: 0.92,
            GBP: 0.79,
            ETH: 0.0003,
            BTC: 0.000023
        };

        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true
        });

        // Currency conversion
        function performConversion() {
            const amount = parseFloat(document.getElementById('convertAmount').value) || 100;
            const from = document.getElementById('fromCurrency').value;
            const to = document.getElementById('toCurrency').value;
            
            const result = amount * (rates[to] / rates[from]);
            const fromSymbol = getCurrencySymbol(from);
            const toSymbol = getCurrencySymbol(to);
            
            document.getElementById('conversionResult').textContent = 
                `${fromSymbol}${amount.toFixed(2)} = ${toSymbol}${formatResult(result, to)}`;
        }

        function getCurrencySymbol(currency) {
            const symbols = {
                'USD': '$',
                'NGN': 'â¦',
                'EUR': 'â¬',
                'GBP': 'Â£',
                'ETH': '',
                'BTC': ''
            };
            return symbols[currency] || '';
        }

        function formatResult(amount, currency) {
            if(currency === 'NGN') {
                return amount.toFixed(0);
            } else if(currency === 'ETH') {
                return amount.toFixed(6) + ' ETH';
            } else if(currency === 'BTC') {
                return amount.toFixed(8) + ' BTC';
            } else {
                return amount.toFixed(2);
            }
        }

        // Update product prices based on selected currency
        document.getElementById('currencySelector').addEventListener('change', function() {
            const currency = this.value;
            const priceElements = document.querySelectorAll('.price-display');
            
            priceElements.forEach(element => {
                const usdPrice = parseFloat(element.dataset.usd);
                let formattedPrice;
                
                switch(currency) {
                    case 'NGN':
                        formattedPrice = 'â¦' + (usdPrice * rates.NGN).toFixed(0);
                        break;
                    case 'EUR':
                        formattedPrice = 'â¬' + (usdPrice * rates.EUR).toFixed(2);
                        break;
                    case 'GBP':
                        formattedPrice = 'Â£' + (usdPrice * rates.GBP).toFixed(2);
                        break;
                    case 'ETH':
                        formattedPrice = (usdPrice * rates.ETH).toFixed(6) + ' ETH';
                        break;
                    default:
                        formattedPrice = '$' + usdPrice.toFixed(2);
                }
                
                element.textContent = formattedPrice;
            });
        });

        // Cart functionality
        let cartCount = 0;
        
        function addToCart(button, productName, price) {
            cartCount++;
            document.getElementById('cartCount').textContent = cartCount;
            
            // Show success message
            showNotification(`${productName} added to cart!`, 'success');
            
            // Animate button
            button.innerHTML = '<i class="fas fa-check"></i> Added!';
            button.classList.remove('btn-primary');
            button.classList.add('btn-success');
            
            setTimeout(() => {
                button.innerHTML = '<i class="fas fa-cart-plus"></i> Add to Cart';
                button.classList.remove('btn-success');
                button.classList.add('btn-primary');
            }, 2000);
        }

        function addToWishlist(button) {
            showNotification('Added to wishlist!', 'success');
            button.innerHTML = '<i class="fas fa-heart"></i> Added!';
            button.classList.add('btn-success');
            
            setTimeout(() => {
                button.innerHTML = '<i class="fas fa-heart"></i>';
                button.classList.remove('btn-success');
            }, 2000);
        }

        function scrollToFeatures() {
            document.getElementById('features').scrollIntoView({ behavior: 'smooth' });
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} position-fixed top-0 end-0 m-3`;
            notification.style.zIndex = '9999';
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Wallet connection
        document.getElementById('connectWallet').addEventListener('click', function() {
            if(typeof window.ethereum !== 'undefined') {
                showNotification('MetaMask detected! Ready to connect.', 'success');
            } else {
                showNotification('Please install MetaMask to use crypto features.', 'warning');
            }
        });

        // Initialize conversion on load
        performConversion();
        
        // Auto-update conversion when inputs change
        document.getElementById('convertAmount').addEventListener('input', performConversion);
        document.getElementById('fromCurrency').addEventListener('change', performConversion);
        document.getElementById('toCurrency').addEventListener('change', performConversion);
    </script>

    <style>
        .price-display {
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        .hero-section {
            background: linear-gradient(135deg, #FFD700 0%, #FFA500 50%, #FF8C00 100%);
            position: relative;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.2);
            z-index: 1;
        }
        
        .hero-section .container {
            position: relative;
            z-index: 2;
        }
        
        .hero-section h1 {
            color: #ffffff !important;
            font-weight: 800 !important;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8) !important;
            letter-spacing: -1px;
            line-height: 1.2;
        }
        
        .hero-section .lead {
            color: #ffffff !important;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.6) !important;
            font-weight: 600 !important;
        }
        
        .feature-card {
            transition: transform 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
        }
        
        .product-card {
            transition: transform 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
        }
        
        .product-image-container {
            position: relative;
            overflow: hidden;
            height: 200px;
        }
        
        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .product-card:hover .product-image {
            transform: scale(1.05);
        }
        
        .ngn-price {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }
        
        .badge {
            font-weight: 600;
            padding: 0.5rem 0.75rem;
        }
    </style>
</body>
</html>
