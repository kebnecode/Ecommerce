<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Get parameters
$category = sanitizeInput($_GET['category'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;
$sort = sanitizeInput($_GET['sort'] ?? 'relevance');
$min_price = floatval($_GET['min_price'] ?? 0);
$max_price = floatval($_GET['max_price'] ?? 0);
$featured = isset($_GET['featured']) ? true : false;

// Get products
if($search) {
    $products = searchProducts($search, null, $min_price, $max_price, $sort);
    $total_products = count($products);
} elseif($category) {
    $products = getProductsByCategory($category, 100);
    $total_products = count($products);
} elseif($featured) {
    $products = getFeaturedProducts(100);
    $total_products = count($products);
} else {
    $products = getLatestProducts(100);
    $total_products = count($products);
}

// Apply pagination
$offset = ($page - 1) * $per_page;
$products_page = array_slice($products, $offset, $per_page);
$total_pages = ceil($total_products / $per_page);

// Get categories for filter
$categories = getCategories();
$current_category = null;
if($category) {
    $conn = connectDB();
    $stmt = $conn->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$category]);
    $current_category = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $current_category ? htmlspecialchars($current_category['name']) : 'Products'; ?> - <?php echo SITE_NAME; ?></title>
    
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
                        <a class="nav-link active" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="deals.php">Deals</a>
                    </li>
                </ul>
                
                <!-- Search Bar -->
                <form class="d-flex me-3" action="products.php" method="GET">
                    <input class="form-control me-2" type="search" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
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
                    <li class="breadcrumb-item active">Products</li>
                    <?php if($current_category): ?>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($current_category['name']); ?></li>
                    <?php endif; ?>
                </ol>
            </nav>
        </div>
    </section>

    <!-- Products Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Filters Sidebar -->
                <div class="col-lg-3">
                    <div class="card mb-4" data-aos="fade-right">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
                        </div>
                        <div class="card-body">
                            <!-- Categories Filter -->
                            <div class="mb-4">
                                <h6 class="mb-3">Categories</h6>
                                <div class="list-group list-group-flush">
                                    <a href="products.php" class="list-group-item list-group-item-action <?php echo !$category ? 'active' : ''; ?>">
                                        All Products
                                    </a>
                                    <?php foreach($categories as $cat): ?>
                                        <a href="products.php?category=<?php echo $cat['slug']; ?>" 
                                           class="list-group-item list-group-item-action <?php echo $category === $cat['slug'] ? 'active' : ''; ?>">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                            <span class="badge bg-secondary float-end"><?php echo getCategoryProductCount($cat['id']); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Price Range Filter -->
                            <div class="mb-4">
                                <h6 class="mb-3">Price Range</h6>
                                <form action="products.php" method="GET">
                                    <?php if($category): ?>
                                        <input type="hidden" name="category" value="<?php echo $category; ?>">
                                    <?php endif; ?>
                                    <?php if($search): ?>
                                        <input type="hidden" name="search" value="<?php echo $search; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <label class="form-label small">Min</label>
                                            <input type="number" class="form-control form-control-sm" name="min_price" 
                                                   value="<?php echo $min_price; ?>" min="0" step="0.01">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Max</label>
                                            <input type="number" class="form-control form-control-sm" name="max_price" 
                                                   value="<?php echo $max_price; ?>" min="0" step="0.01">
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Apply</button>
                                </form>
                            </div>

                            <!-- Sort Options -->
                            <div class="mb-4">
                                <h6 class="mb-3">Sort By</h6>
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm w-100 dropdown-toggle" 
                                            type="button" data-bs-toggle="dropdown">
                                        <?php 
                                        $sort_options = [
                                            'relevance' => 'Relevance',
                                            'price_low' => 'Price: Low to High',
                                            'price_high' => 'Price: High to Low',
                                            'newest' => 'Newest First',
                                            'rating' => 'Highest Rated'
                                        ];
                                        echo $sort_options[$sort] ?? 'Relevance';
                                        ?>
                                    </button>
                                    <ul class="dropdown-menu w-100">
                                        <?php foreach($sort_options as $key => $label): ?>
                                            <li>
                                                <a class="dropdown-item" href="?<?php echo http_build_query(array_merge($_GET, ['sort' => $key])); ?>">
                                                    <?php echo $label; ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>

                            <!-- Quick Filters -->
                            <div class="mb-4">
                                <h6 class="mb-3">Quick Filters</h6>
                                <div class="d-grid gap-2">
                                    <a href="products.php?featured=1" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-star me-1"></i> Featured Only
                                    </a>
                                    <a href="products.php?sort=newest" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-clock me-1"></i> New Arrivals
                                    </a>
                                    <a href="products.php?sort=price_low" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-tag me-1"></i> Best Deals
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Special Offers -->
                    <div class="card" data-aos="fade-right" data-aos-delay="100">
                        <div class="card-header bg-warning text-dark">
                            <h6 class="mb-0"><i class="fas fa-percentage me-2"></i>Special Offers</h6>
                        </div>
                        <div class="card-body">
                            <div class="offer-item mb-3">
                                <h6 class="text-primary">Flash Sale</h6>
                                <p class="small mb-0">Up to 50% off on selected items</p>
                            </div>
                            <div class="offer-item mb-3">
                                <h6 class="text-success">Free Shipping</h6>
                                <p class="small mb-0">On orders over $100</p>
                            </div>
                            <div class="offer-item">
                                <h6 class="text-info">Crypto Bonus</h6>
                                <p class="small mb-0">5% extra discount with ETH</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Products Grid -->
                <div class="col-lg-9">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4" data-aos="fade-up">
                        <div>
                            <h2 class="mb-1">
                                <?php 
                                if($search) echo "Search Results for '$search'";
                                elseif($current_category) echo htmlspecialchars($current_category['name']);
                                elseif($featured) echo 'Featured Products';
                                else echo 'All Products';
                                ?>
                            </h2>
                            <p class="text-muted mb-0"><?php echo $total_products; ?> products found</p>
                        </div>
                        <div class="d-flex gap-2">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary active" onclick="setViewMode('grid')">
                                    <i class="fas fa-th"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary" onclick="setViewMode('list')">
                                    <i class="fas fa-list"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Products Grid -->
                    <div class="row g-4" id="productsContainer">
                        <?php if(empty($products_page)): ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                    <h4>No products found</h4>
                                    <p class="text-muted">Try adjusting your filters or search terms</p>
                                    <a href="products.php" class="btn btn-primary">View All Products</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach($products_page as $index => $product): ?>
                                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                                    <div class="card product-card h-100">
                                        <div class="product-image-container">
                                            <img src="<?php echo getProductImage($product['id']); ?>" 
                                                 class="card-img-top product-image" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                 loading="lazy">
                                            
                                            <!-- Badges -->
                                            <div class="position-absolute top-0 start-0 m-2">
                                                <?php if($product['is_featured']): ?>
                                                    <span class="badge bg-danger">Featured</span>
                                                <?php endif; ?>
                                                <?php if($product['sale_price_usd']): ?>
                                                    <span class="badge bg-success">Sale</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Quick Actions -->
                                            <div class="position-absolute top-0 end-0 m-2">
                                                <button class="btn btn-sm btn-outline-light" onclick="quickView(<?php echo $product['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-light" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                                                    <i class="fas fa-heart"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div class="card-body d-flex flex-column">
                                            <!-- Category -->
                                            <div class="text-muted small mb-2">
                                                <?php echo htmlspecialchars($product['category_name']); ?>
                                            </div>
                                            
                                            <!-- Product Name -->
                                            <h5 class="card-title">
                                                <a href="product.php?id=<?php echo $product['id']; ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($product['name']); ?>
                                                </a>
                                            </h5>
                                            
                                            <!-- Description -->
                                            <p class="card-text text-muted small flex-grow-1">
                                                <?php echo htmlspecialchars(substr($product['short_description'], 0, 100)) . '...'; ?>
                                            </p>
                                            
                                            <!-- Rating -->
                                            <div class="mb-2">
                                                <?php echo generateStarRating($product['rating_average']); ?>
                                                <span class="text-muted small">(<?php echo $product['rating_count']; ?>)</span>
                                            </div>
                                            
                                            <!-- Price -->
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <div>
                                                    <?php if($product['sale_price_usd']): ?>
                                                        <span class="text-decoration-line-through text-muted small">
                                                            $<?php echo number_format($product['price_usd'], 2); ?>
                                                        </span>
                                                        <span class="fw-bold text-danger fs-5">
                                                            $<?php echo number_format($product['sale_price_usd'], 2); ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="fw-bold fs-5">$<?php echo number_format($product['price_usd'], 2); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted small">
                                                    <?php echo $product['price_eth'] ? number_format($product['price_eth'], 6) . ' ETH' : ''; ?>
                                                </div>
                                            </div>
                                            
                                            <!-- Stock Status -->
                                            <div class="mb-3">
                                                <?php if($product['stock_quantity'] > 0): ?>
                                                    <span class="badge bg-success">In Stock</span>
                                                    <span class="text-muted small">(<?php echo $product['stock_quantity']; ?> available)</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Out of Stock</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Actions -->
                                            <div class="d-grid gap-2 mt-auto">
                                                <button class="btn btn-primary" onclick="addToCart(<?php echo $product['id']; ?>)" 
                                                        <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-cart-plus me-2"></i>
                                                    <?php echo $product['stock_quantity'] <= 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                                                </button>
                                                <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary">
                                                    <i class="fas fa-info-circle me-2"></i>View Details
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if($total_pages > 1): ?>
                        <nav aria-label="Product pagination" class="mt-5">
                            <ul class="pagination justify-content-center">
                                <?php if($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                            <i class="fas fa-chevron-left"></i> Previous
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                            Next <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick View Modal -->
    <div class="modal fade" id="quickViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Quick View</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="quickViewContent">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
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
                } else {
                    showNotification(data.message || 'Failed to add to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to add to cart', 'error');
            });
        }

        // Add to wishlist function
        function addToWishlist(productId) {
            if(!<?php echo isUserLoggedIn() ? 'true' : 'false'; ?>) {
                window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                return;
            }

            fetch('api/add_to_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showNotification('Product added to wishlist!', 'success');
                } else {
                    showNotification(data.message || 'Failed to add to wishlist', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Failed to add to wishlist', 'error');
            });
        }

        // Quick view function
        function quickView(productId) {
            fetch('api/product_quick_view.php?id=' + productId)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('quickViewContent').innerHTML = data.html;
                        new bootstrap.Modal(document.getElementById('quickViewModal')).show();
                    } else {
                        showNotification('Failed to load product details', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Failed to load product details', 'error');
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

        // Set view mode
        function setViewMode(mode) {
            const container = document.getElementById('productsContainer');
            if(mode === 'list') {
                container.classList.remove('row');
                container.classList.add('list-group');
            } else {
                container.classList.add('row');
                container.classList.remove('list-group');
            }
        }

        // Price range slider (if implemented)
        const minPriceInput = document.querySelector('input[name="min_price"]');
        const maxPriceInput = document.querySelector('input[name="max_price"]');
        
        if(minPriceInput && maxPriceInput) {
            minPriceInput.addEventListener('change', function() {
                if(parseFloat(this.value) > parseFloat(maxPriceInput.value)) {
                    maxPriceInput.value = this.value;
                }
            });
            
            maxPriceInput.addEventListener('change', function() {
                if(parseFloat(this.value) < parseFloat(minPriceInput.value)) {
                    minPriceInput.value = this.value;
                }
            });
        }
    </script>

    <?php
    // Helper function for star rating
    function generateStarRating($rating) {
        $stars = '';
        for($i = 1; $i <= 5; $i++) {
            if($i <= $rating) {
                $stars .= '<i class="fas fa-star text-warning"></i>';
            } elseif($i - 0.5 <= $rating) {
                $stars .= '<i class="fas fa-star-half-alt text-warning"></i>';
            } else {
                $stars .= '<i class="far fa-star text-warning"></i>';
            }
        }
        return $stars;
    }

    // Helper function to get category product count
    function getCategoryProductCount($category_id) {
        $conn = connectDB();
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ? AND is_active = 1");
        $stmt->execute([$category_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }
    ?>
</body>
</html>
