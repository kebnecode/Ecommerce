<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/database.php';

// Get featured products
$featured_products = getFeaturedProducts($conn);
$categories = getCategories($conn);
$latest_products = getLatestProducts($conn);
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
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            Categories
                        </a>
                        <ul class="dropdown-menu">
                            <?php foreach($categories as $category): ?>
                                <li><a class="dropdown-item" href="products.php?category=<?php echo $category['slug']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </a></li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">All Products</a>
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
                    <?php if(isset($_SESSION['user_id'])): ?>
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
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Cart
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cart-count">
                                <?php echo getCartCount($conn); ?>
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

    <!-- Hero Section -->
    <section class="hero-section bg-gradient text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <h1 class="display-4 fw-bold mb-4">Welcome to Naason-Store</h1>
                    <p class="lead mb-4">Your trusted online marketplace with cryptocurrency payments and traditional options. Experience secure shopping with blockchain technology and smart contracts.</p>
                    <div class="d-flex gap-3">
                        <a href="products.php" class="btn btn-warning btn-lg">
                            <i class="fas fa-shopping-bag"></i> Shop Now
                        </a>
                        <button class="btn btn-outline-light btn-lg" onclick="scrollToFeatures()">
                            <i class="fas fa-info-circle"></i> Learn More
                        </button>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <img src="assets/images/hero-image.png" alt="E-Commerce" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5" id="features">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Why Choose Decentrazie?</h2>
            <div class="row g-4">
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="card h-100 text-center feature-card">
                        <div class="card-body">
                            <div class="feature-icon mb-3">
                                <i class="fab fa-ethereum fa-3x text-primary"></i>
                            </div>
                            <h5 class="card-title">Crypto Payments</h5>
                            <p class="card-text">Pay with Ethereum and other cryptocurrencies</p>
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

    <!-- Featured Products -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Featured Products</h2>
            <div class="row g-4">
                <?php foreach($featured_products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6" data-aos="fade-up">
                        <div class="card product-card h-100">
                            <div class="product-image-container">
                                <img src="<?php echo getProductImage($product['id']); ?>" 
                                     class="card-img-top product-image" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php if($product['is_featured']): ?>
                                    <span class="badge bg-danger position-absolute top-0 start-0 m-2">Featured</span>
                                <?php endif; ?>
                                <?php if($product['sale_price_usd']): ?>
                                    <span class="badge bg-success position-absolute top-0 end-0 m-2">Sale</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text text-muted small"><?php echo htmlspecialchars($product['short_description']); ?></p>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <?php if($product['sale_price_usd']): ?>
                                                <span class="text-decoration-line-through text-muted small">
                                                    $<?php echo number_format($product['price_usd'], 2); ?>
                                                </span>
                                                <span class="fw-bold text-danger">$<?php echo number_format($product['sale_price_usd'], 2); ?></span>
                                            <?php else: ?>
                                                <span class="fw-bold">$<?php echo number_format($product['price_usd'], 2); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted small">
                                            <?php echo $product['price_eth'] ? number_format($product['price_eth'], 6) . ' ETH' : ''; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-primary btn-sm flex-fill" onclick="addToCart(<?php echo $product['id']; ?>)">
                                            <i class="fas fa-cart-plus"></i> Add to Cart
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="products.php" class="btn btn-outline-primary btn-lg">
                    View All Products <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5" data-aos="fade-up">Shop by Category</h2>
            <div class="row g-4">
                <?php foreach($categories as $category): ?>
                    <div class="col-lg-2 col-md-4 col-sm-6" data-aos="fade-up">
                        <a href="products.php?category=<?php echo $category['slug']; ?>" class="text-decoration-none">
                            <div class="card category-card h-100 text-center">
                                <div class="card-body">
                                    <div class="category-icon mb-3">
                                        <i class="fas fa-<?php echo getCategoryIcon($category['name']); ?> fa-2x text-primary"></i>
                                    </div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3" data-aos="fade-up">
                    <div class="stat-item">
                        <h3 class="display-4 fw-bold"><?php echo getTotalProducts($conn); ?>+</h3>
                        <p>Products</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-item">
                        <h3 class="display-4 fw-bold"><?php echo getTotalUsers($conn); ?>+</h3>
                        <p>Happy Customers</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-item">
                        <h3 class="display-4 fw-bold"><?php echo getTotalOrders($conn); ?>+</h3>
                        <p>Orders Completed</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-item">
                        <h3 class="display-4 fw-bold">50+</h3>
                        <p>Currencies Supported</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section class="py-5 bg-dark text-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <h3>Subscribe to Our Newsletter</h3>
                    <p>Get updates on new products and special offers</p>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <form class="d-flex gap-2" id="newsletterForm">
                        <input type="email" class="form-control" placeholder="Enter your email" required>
                        <button type="submit" class="btn btn-warning">Subscribe</button>
                    </form>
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
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true
        });

        // Smooth scroll to features
        function scrollToFeatures() {
            document.getElementById('features').scrollIntoView({ behavior: 'smooth' });
        }

        // Newsletter form
        document.getElementById('newsletterForm').addEventListener('submit', function(e) {
            e.preventDefault();
            // Add newsletter subscription logic here
            showNotification('Thank you for subscribing!', 'success');
        });
    </script>
</body>
</html>
