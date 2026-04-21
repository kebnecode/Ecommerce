<?php
// Naason-Store Demo Version (No Database Required)
// This will show the UI without database connections

// Define constants for demo
define('SITE_NAME', 'Naason-Store');
define('SITE_URL', 'http://localhost:8000');
define('NGN_SYMBOL', 'â¦');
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
            <a class="navbar-brand" href="demo.php">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="demo.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#products">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#deals">Deals</a>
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
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">0</span>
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
                    <h1 class="display-4 fw-bold mb-4">Welcome to Naason-Store</h1>
                    <p class="lead mb-4">Your trusted online marketplace with cryptocurrency payments and traditional options. Experience secure shopping with blockchain technology and smart contracts.</p>
                    <div class="d-flex gap-3">
                        <a href="#products" class="btn btn-warning btn-lg">
                            <i class="fas fa-shopping-bag"></i> Shop Now
                        </a>
                        <button class="btn btn-outline-light btn-lg" onclick="scrollToFeatures()">
                            <i class="fas fa-info-circle"></i> Learn More
                        </button>
                    </div>
                    
                    <!-- Currency Display -->
                    <div class="mt-4">
                        <span class="badge bg-success me-2">â¦ NGN Supported</span>
                        <span class="badge bg-info me-2">ð Ethereum</span>
                        <span class="badge bg-warning text-dark">Bitcoin</span>
                        <span class="badge bg-primary">50+ Currencies</span>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <img src="https://via.placeholder.com/600x400/667eea/ffffff?text=Naason-Store+E-Commerce" 
                         class="img-fluid rounded" alt="Naason-Store E-Commerce">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5" id="features">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Why Choose Naason-Store?</h2>
            <div class="row g-4">
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="card h-100 text-center feature-card">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fab fa-ethereum fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title">Crypto Payments</h5>
                            <p class="card-text">Pay with Ethereum, Bitcoin and 50+ currencies including NGN</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="card h-100 text-center feature-card">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-shield-alt fa-3x text-success"></i>
                            </div>
                            <h5 class="card-title">Smart Contracts</h5>
                            <p class="card-text">Secure transactions with blockchain technology</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="card h-100 text-center feature-card">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-globe fa-3x text-info"></i>
                            </div>
                            <h5 class="card-title">Multi-Currency</h5>
                            <p class="card-text">Support for 50+ currencies worldwide</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="400">
                    <div class="card h-100 text-center feature-card">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fas fa-user-shield fa-3x text-warning"></i>
                            </div>
                            <h5 class="card-title">KYC Verified</h5>
                            <p class="card-text">Secure and verified user accounts</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Demo Products Section -->
    <section class="py-5 bg-light" id="products">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Featured Products</h2>
            <div class="row g-4">
                <?php
                // Demo products with NGN pricing
                $demo_products = [
                    ['name' => 'Premium Smartphone', 'price_usd' => 699.99, 'price_eth' => 0.21, 'category' => 'Electronics'],
                    ['name' => 'Wireless Headphones', 'price_usd' => 199.99, 'price_eth' => 0.06, 'category' => 'Electronics'],
                    ['name' => 'Designer T-Shirt', 'price_usd' => 39.99, 'price_eth' => 0.012, 'category' => 'Fashion'],
                    ['name' => 'Smart Watch', 'price_usd' => 299.99, 'price_eth' => 0.09, 'category' => 'Electronics'],
                    ['name' => 'Running Shoes', 'price_usd' => 129.99, 'price_eth' => 0.039, 'category' => 'Sports'],
                    ['name' => 'Laptop Backpack', 'price_usd' => 49.99, 'price_eth' => 0.015, 'category' => 'Fashion'],
                    ['name' => 'Bluetooth Speaker', 'price_usd' => 79.99, 'price_eth' => 0.024, 'category' => 'Electronics'],
                    ['name' => 'Yoga Mat', 'price_usd' => 29.99, 'price_eth' => 0.009, 'category' => 'Sports']
                ];
                
                foreach($demo_products as $index => $product):
                ?>
                    <div class="col-lg-3 col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                        <div class="card product-card h-100">
                            <div class="product-image-container">
                                <img src="https://via.placeholder.com/300x200/667eea/ffffff?text=<?php echo urlencode($product['name']); ?>" 
                                     class="card-img-top product-image" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <span class="badge bg-danger position-absolute top-0 start-0 m-2">Featured</span>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text text-muted small"><?php echo htmlspecialchars($product['category']); ?></p>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <span class="fw-bold price-display" data-usd="<?php echo $product['price_usd']; ?>">
                                                $<?php echo number_format($product['price_usd'], 2); ?>
                                            </span>
                                        </div>
                                        <div class="text-muted small">
                                            <?php echo number_format($product['price_eth'], 6); ?> ETH
                                        </div>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-primary" onclick="addToCart(this)">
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

    <!-- Currency Converter Demo -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Live Currency Converter</h2>
            <div class="row justify-content-center">
                <div class="col-md-6" data-aos="fade-up">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Convert Prices</h5>
                            <div class="mb-3">
                                <label class="form-label">Amount (USD)</label>
                                <input type="number" class="form-control" id="convertAmount" value="100" step="0.01">
                            </div>
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="p-3 border rounded">
                                        <h6>USD</h6>
                                        <div class="fw-bold" id="usdResult">$100.00</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 border rounded">
                                        <h6>NGN</h6>
                                        <div class="fw-bold" id="ngnResult">â¦78,050</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 border rounded">
                                        <h6>ETH</h6>
                                        <div class="fw-bold" id="ethResult">0.030</div>
                                    </div>
                                </div>
                            </div>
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
                <p class="small text-muted">Demo Mode - No Database Required</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="assets/js/main.js"></script>

    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true
        });

        // Currency conversion rates (demo rates)
        const rates = {
            USD: 1,
            NGN: 780.50,
            EUR: 0.92,
            GBP: 0.79,
            ETH: 0.0003
        };

        // Currency converter
        function updateCurrencyConversion() {
            const amount = parseFloat(document.getElementById('convertAmount').value) || 100;
            
            document.getElementById('usdResult').textContent = '$' + amount.toFixed(2);
            document.getElementById('ngnResult').textContent = 'â¦' + (amount * rates.NGN).toFixed(0);
            document.getElementById('ethResult').textContent = (amount * rates.ETH).toFixed(6);
        }

        document.getElementById('convertAmount').addEventListener('input', updateCurrencyConversion);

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

        // Demo functions
        function addToCart(button) {
            const productCard = button.closest('.product-card');
            const productName = productCard.querySelector('.card-title').textContent;
            
            // Update cart count
            const cartBadge = document.querySelector('.navbar .badge');
            const currentCount = parseInt(cartBadge.textContent);
            cartBadge.textContent = currentCount + 1;
            
            // Show success message
            showNotification(`${productName} added to cart!`, 'success');
        }

        function addToWishlist(button) {
            showNotification('Added to wishlist!', 'success');
        }

        function scrollToFeatures() {
            document.getElementById('features').scrollIntoView({ behavior: 'smooth' });
        }

        function showNotification(message, type) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} position-fixed top-0 end-0 m-3`;
            notification.style.zIndex = '9999';
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            // Remove after 3 seconds
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Wallet connection demo
        document.getElementById('connectWallet').addEventListener('click', function() {
            if(typeof window.ethereum !== 'undefined') {
                showNotification('MetaMask detected! Ready to connect.', 'success');
            } else {
                showNotification('Please install MetaMask to use crypto features.', 'warning');
            }
        });

        // Initialize currency conversion
        updateCurrencyConversion();
    </script>

    <style>
        .price-display {
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
    </style>
</body>
</html>
