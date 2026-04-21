<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Get product ID
$product_id = intval($_GET['id'] ?? 0);
if(!$product_id) {
    header('Location: products.php');
    exit;
}

// Get product details
$product = getProductById($product_id);
if(!$product) {
    header('Location: products.php');
    exit;
}

// Get product images
$conn = connectDB();
$stmt = $conn->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order");
$stmt->execute([$product_id]);
$product_images = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get product variations
$stmt = $conn->prepare("SELECT * FROM product_variations WHERE product_id = ? AND is_active = 1");
$stmt->execute([$product_id]);
$product_variations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get product reviews
$reviews = getProductReviews($product_id, 10);

// Get related products
$stmt = $conn->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? AND is_active = 1 ORDER BY RAND() LIMIT 4");
$stmt->execute([$product['category_id'], $product_id]);
$related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Update view count
$stmt = $conn->prepare("UPDATE products SET views_count = views_count + 1 WHERE id = ?");
$stmt->execute([$product_id]);

// Handle review submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    requireLogin();
    
    $rating = intval($_POST['rating'] ?? 0);
    $title = sanitizeInput($_POST['review_title'] ?? '');
    $review_text = sanitizeInput($_POST['review_text'] ?? '');
    
    if($rating >= 1 && $rating <= 5 && !empty($review_text)) {
        try {
            addProductReview($product_id, $_SESSION['user_id'], $rating, $title, $review_text);
            showNotification('Review submitted successfully!', 'success');
            header('Location: product.php?id=' . $product_id);
            exit;
        } catch(Exception $e) {
            $error = 'Failed to submit review: ' . $e->getMessage();
        }
    } else {
        $error = 'Please provide a rating and review text.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - <?php echo SITE_NAME; ?></title>
    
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
                    <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                    <li class="breadcrumb-item"><a href="products.php?category=<?php echo urlencode($product['category_name']); ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
                </ol>
            </nav>
        </div>
    </section>

    <!-- Product Details -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Product Images -->
                <div class="col-lg-6 mb-4" data-aos="fade-right">
                    <div class="product-gallery">
                        <!-- Main Image -->
                        <div class="main-image mb-3">
                            <img src="<?php echo getProductImage($product_id); ?>" 
                                 class="img-fluid rounded" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 id="mainProductImage">
                        </div>
                        
                        <!-- Thumbnail Gallery -->
                        <div class="thumbnail-gallery d-flex gap-2 overflow-auto">
                            <?php foreach($product_images as $index => $image): ?>
                                <div class="thumbnail-item">
                                    <img src="<?php echo $image['image_url']; ?>" 
                                         class="img-thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                                         alt="Product Image <?php echo $index + 1; ?>"
                                         onclick="changeMainImage('<?php echo $image['image_url']; ?>', this)">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Product Information -->
                <div class="col-lg-6" data-aos="fade-left">
                    <!-- Product Title -->
                    <h1 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <!-- Rating and Reviews -->
                    <div class="d-flex align-items-center mb-3">
                        <div class="me-3">
                            <?php echo generateStarRating($product['rating_average']); ?>
                        </div>
                        <div>
                            <span class="fw-bold"><?php echo number_format($product['rating_average'], 1); ?></span>
                            <span class="text-muted">(<?php echo $product['rating_count']; ?> reviews)</span>
                        </div>
                        <div class="ms-auto">
                            <a href="#reviews" class="text-decoration-none">
                                <i class="fas fa-comment"></i> Write a review
                            </a>
                        </div>
                    </div>

                    <!-- Price -->
                    <div class="price-section mb-4">
                        <div class="d-flex align-items-baseline">
                            <?php if($product['sale_price_usd']): ?>
                                <span class="text-decoration-line-through text-muted me-2">
                                    $<?php echo number_format($product['price_usd'], 2); ?>
                                </span>
                                <span class="fs-2 fw-bold text-danger">$<?php echo number_format($product['sale_price_usd'], 2); ?></span>
                                <span class="badge bg-success ms-2">Save <?php echo round((($product['price_usd'] - $product['sale_price_usd']) / $product['price_usd']) * 100); ?>%</span>
                            <?php else: ?>
                                <span class="fs-2 fw-bold">$<?php echo number_format($product['price_usd'], 2); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted">
                            <i class="fab fa-ethereum"></i> <?php echo $product['price_eth'] ? number_format($product['price_eth'], 6) : '0.000000'; ?> ETH
                        </div>
                        <div class="text-success small">
                            <i class="fas fa-shipping-fast"></i> Free shipping on orders over $100
                        </div>
                    </div>

                    <!-- Product Description -->
                    <div class="mb-4">
                        <h5>Description</h5>
                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    </div>

                    <!-- Product Details -->
                    <div class="mb-4">
                        <h5>Product Details</h5>
                        <table class="table table-sm">
                            <tr>
                                <td><strong>SKU:</strong></td>
                                <td><?php echo htmlspecialchars($product['sku']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Category:</strong></td>
                                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                            </tr>
                            <?php if($product['brand']): ?>
                            <tr>
                                <td><strong>Brand:</strong></td>
                                <td><?php echo htmlspecialchars($product['brand']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if($product['weight']): ?>
                            <tr>
                                <td><strong>Weight:</strong></td>
                                <td><?php echo htmlspecialchars($product['weight']); ?> kg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if($product['dimensions']): ?>
                            <tr>
                                <td><strong>Dimensions:</strong></td>
                                <td><?php echo htmlspecialchars($product['dimensions']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td><strong>Stock:</strong></td>
                                <td>
                                    <?php if($product['stock_quantity'] > 0): ?>
                                        <span class="badge bg-success"><?php echo $product['stock_quantity']; ?> in stock</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Out of stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Product Variations -->
                    <?php if(!empty($product_variations)): ?>
                    <div class="mb-4">
                        <h5>Options</h5>
                        <div class="variations">
                            <?php foreach($product_variations as $variation): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="variation" 
                                           id="variation_<?php echo $variation['id']; ?>" 
                                           value="<?php echo $variation['id']; ?>"
                                           <?php echo $variation['id'] === $product_variations[0]['id'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="variation_<?php echo $variation['id']; ?>">
                                        <?php echo htmlspecialchars($variation['variation_name'] ?? 'Option'); ?>: 
                                        <?php echo htmlspecialchars($variation['variation_value']); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Quantity and Add to Cart -->
                    <div class="add-to-cart-section mb-4">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <label for="quantity" class="form-label">Quantity:</label>
                                <div class="input-group" style="width: 120px;">
                                    <button class="btn btn-outline-secondary" type="button" onclick="changeQuantity(-1)">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" class="form-control text-center" id="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>">
                                    <button class="btn btn-outline-secondary" type="button" onclick="changeQuantity(1)">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col">
                                <button class="btn btn-primary btn-lg me-2" onclick="addToCart(<?php echo $product_id; ?>)" 
                                        <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                    <i class="fas fa-cart-plus me-2"></i>
                                    <?php echo $product['stock_quantity'] <= 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                                </button>
                                <button class="btn btn-outline-danger btn-lg me-2" onclick="addToWishlist(<?php echo $product_id; ?>)">
                                    <i class="fas fa-heart"></i>
                                </button>
                                <button class="btn btn-outline-secondary btn-lg" onclick="shareProduct()">
                                    <i class="fas fa-share"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Methods -->
                    <div class="payment-methods mb-4">
                        <h5>Payment Methods</h5>
                        <div class="d-flex gap-3">
                            <div class="text-center">
                                <i class="fab fa-ethereum fa-2x text-primary"></i>
                                <p class="small mb-0">Ethereum</p>
                            </div>
                            <div class="text-center">
                                <i class="fab fa-bitcoin fa-2x text-warning"></i>
                                <p class="small mb-0">Bitcoin</p>
                            </div>
                            <div class="text-center">
                                <i class="fab fa-cc-visa fa-2x text-info"></i>
                                <p class="small mb-0">Visa</p>
                            </div>
                            <div class="text-center">
                                <i class="fab fa-cc-mastercard fa-2x text-danger"></i>
                                <p class="small mb-0">Mastercard</p>
                            </div>
                            <div class="text-center">
                                <i class="fab fa-cc-paypal fa-2x text-primary"></i>
                                <p class="small mb-0">PayPal</p>
                            </div>
                        </div>
                    </div>

                    <!-- Features -->
                    <div class="features mb-4">
                        <div class="row text-center">
                            <div class="col-4">
                                <i class="fas fa-shipping-fast fa-2x text-success mb-2"></i>
                                <p class="small mb-0">Fast Shipping</p>
                            </div>
                            <div class="col-4">
                                <i class="fas fa-shield-alt fa-2x text-primary mb-2"></i>
                                <p class="small mb-0">Secure Payment</p>
                            </div>
                            <div class="col-4">
                                <i class="fas fa-undo fa-2x text-warning mb-2"></i>
                                <p class="small mb-0">30-Day Returns</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Product Tabs -->
    <section class="py-5 bg-light">
        <div class="container">
            <ul class="nav nav-tabs" id="productTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button" role="tab">
                        <i class="fas fa-info-circle me-2"></i>Product Details
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">
                        <i class="fas fa-star me-2"></i>Reviews (<?php echo count($reviews); ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="shipping-tab" data-bs-toggle="tab" data-bs-target="#shipping" type="button" role="tab">
                        <i class="fas fa-shipping-fast me-2"></i>Shipping & Returns
                    </button>
                </li>
            </ul>

            <div class="tab-content mt-3" id="productTabsContent">
                <!-- Product Details Tab -->
                <div class="tab-pane fade show active" id="details" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <h4>Product Specifications</h4>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <tr>
                                        <td><strong>Product ID:</strong></td>
                                        <td><?php echo $product['id']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>SKU:</strong></td>
                                        <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Category:</strong></td>
                                        <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                    </tr>
                                    <?php if($product['brand']): ?>
                                    <tr>
                                        <td><strong>Brand:</strong></td>
                                        <td><?php echo htmlspecialchars($product['brand']); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($product['material']): ?>
                                    <tr>
                                        <td><strong>Material:</strong></td>
                                        <td><?php echo htmlspecialchars($product['material']); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($product['color']): ?>
                                    <tr>
                                        <td><strong>Color:</strong></td>
                                        <td><?php echo htmlspecialchars($product['color']); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($product['size']): ?>
                                    <tr>
                                        <td><strong>Size:</strong></td>
                                        <td><?php echo htmlspecialchars($product['size']); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($product['weight']): ?>
                                    <tr>
                                        <td><strong>Weight:</strong></td>
                                        <td><?php echo htmlspecialchars($product['weight']); ?> kg</td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if($product['dimensions']): ?>
                                    <tr>
                                        <td><strong>Dimensions:</strong></td>
                                        <td><?php echo htmlspecialchars($product['dimensions']); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <h4>Additional Information</h4>
                            <div class="card">
                                <div class="card-body">
                                    <h6>Key Features</h6>
                                    <ul>
                                        <li>High-quality materials</li>
                                        <li>Premium craftsmanship</li>
                                        <li>Modern design</li>
                                        <li>Durable construction</li>
                                        <li>Easy to maintain</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reviews Tab -->
                <div class="tab-pane fade" id="reviews" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <h4>Customer Reviews</h4>
                            
                            <?php if(isset($error)): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <!-- Review Form -->
                            <?php if(isUserLoggedIn()): ?>
                                <div class="card mb-4">
                                    <div class="card-header">
                                        <h5 class="mb-0">Write a Review</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST">
                                            <div class="mb-3">
                                                <label class="form-label">Rating</label>
                                                <div class="rating-input">
                                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                                        <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                                        <label for="star<?php echo $i; ?>" class="star">
                                                            <i class="fas fa-star"></i>
                                                        </label>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label for="review_title" class="form-label">Title</label>
                                                <input type="text" class="form-control" id="review_title" name="review_title">
                                            </div>
                                            <div class="mb-3">
                                                <label for="review_text" class="form-label">Your Review</label>
                                                <textarea class="form-control" id="review_text" name="review_text" rows="4" required></textarea>
                                            </div>
                                            <button type="submit" name="submit_review" class="btn btn-primary">
                                                <i class="fas fa-paper-plane me-2"></i>Submit Review
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Please <a href="login.php">login</a> to write a review.
                                </div>
                            <?php endif; ?>

                            <!-- Reviews List -->
                            <?php if(!empty($reviews)): ?>
                                <?php foreach($reviews as $review): ?>
                                    <div class="card mb-3">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($review['username']); ?></h6>
                                                    <div class="text-warning small">
                                                        <?php echo generateStarRating($review['rating']); ?>
                                                    </div>
                                                </div>
                                                <div class="text-end">
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                                                    <?php if($review['is_verified_purchase']): ?>
                                                        <div><span class="badge bg-success">Verified Purchase</span></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php if($review['title']): ?>
                                                <h6 class="mb-2"><?php echo htmlspecialchars($review['title']); ?></h6>
                                            <?php endif; ?>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No reviews yet. Be the first to review this product!</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-lg-4">
                            <h4>Rating Summary</h4>
                            <div class="card">
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <h2 class="mb-0"><?php echo number_format($product['rating_average'], 1); ?></h2>
                                        <div class="text-warning">
                                            <?php echo generateStarRating($product['rating_average']); ?>
                                        </div>
                                        <small class="text-muted"><?php echo $product['rating_count']; ?> reviews</small>
                                    </div>
                                    
                                    <?php
                                    // Calculate rating distribution
                                    $rating_dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
                                    foreach($reviews as $review) {
                                        $rating_dist[$review['rating']]++;
                                    }
                                    foreach($rating_dist as $stars => $count) {
                                        $percentage = $product['rating_count'] > 0 ? ($count / $product['rating_count']) * 100 : 0;
                                    ?>
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="me-2"><?php echo $stars; ?> <i class="fas fa-star text-warning"></i></span>
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar" style="width: <?php echo $percentage; ?>%"></div>
                                        </div>
                                        <span class="ms-2 small"><?php echo $count; ?></span>
                                    </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shipping Tab -->
                <div class="tab-pane fade" id="shipping" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-6">
                            <h4>Shipping Information</h4>
                            <div class="card">
                                <div class="card-body">
                                    <h6>Shipping Options</h6>
                                    <ul>
                                        <li><strong>Standard Shipping:</strong> 5-7 business days - $10.00</li>
                                        <li><strong>Express Shipping:</strong> 2-3 business days - $25.00</li>
                                        <li><strong>Overnight Shipping:</strong> 1 business day - $50.00</li>
                                        <li><strong>Free Shipping:</strong> On orders over $100</li>
                                    </ul>
                                    
                                    <h6 class="mt-4">International Shipping</h6>
                                    <p>We ship to over 50 countries worldwide. International shipping rates vary by destination.</p>
                                    
                                    <h6 class="mt-4">Processing Time</h6>
                                    <p>Orders are typically processed within 1-2 business days.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <h4>Return Policy</h4>
                            <div class="card">
                                <div class="card-body">
                                    <h6>30-Day Return Policy</h6>
                                    <p>We offer a 30-day return policy from the date of delivery. Items must be unused and in original packaging.</p>
                                    
                                    <h6 class="mt-4">Return Process</h6>
                                    <ol>
                                        <li>Contact customer service to initiate return</li>
                                        <li>Package item securely with original packaging</li>
                                        <li>Attach return shipping label</li>
                                        <li>Drop off at designated shipping location</li>
                                        <li>Refund processed within 5-7 business days</li>
                                    </ol>
                                    
                                    <h6 class="mt-4">Non-Returnable Items</h6>
                                    <ul>
                                        <li>Digital products and downloads</li>
                                        <li>Personalized items</li>
                                        <li>Perishable goods</li>
                                        <li>Items marked as final sale</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Related Products -->
    <?php if(!empty($related_products)): ?>
    <section class="py-5">
        <div class="container">
            <h3 class="mb-4" data-aos="fade-up">Related Products</h3>
            <div class="row g-4">
                <?php foreach($related_products as $index => $related_product): ?>
                    <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                        <div class="card product-card h-100">
                            <div class="product-image-container">
                                <img src="<?php echo getProductImage($related_product['id']); ?>" 
                                     class="card-img-top product-image" 
                                     alt="<?php echo htmlspecialchars($related_product['name']); ?>">
                                <?php if($related_product['is_featured']): ?>
                                    <span class="badge bg-danger position-absolute top-0 start-0 m-2">Featured</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">
                                    <a href="product.php?id=<?php echo $related_product['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($related_product['name']); ?>
                                    </a>
                                </h5>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold">$<?php echo number_format($related_product['price_usd'], 2); ?></span>
                                        <div class="text-muted small">
                                            <?php echo $related_product['price_eth'] ? number_format($related_product['price_eth'], 6) . ' ETH' : ''; ?>
                                        </div>
                                    </div>
                                    <button class="btn btn-primary btn-sm w-100" onclick="addToCart(<?php echo $related_product['id']; ?>)">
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
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true
        });

        // Change main image
        function changeMainImage(imageSrc, thumbnail) {
            document.getElementById('mainProductImage').src = imageSrc;
            
            // Update active thumbnail
            document.querySelectorAll('.thumbnail-item img').forEach(img => {
                img.classList.remove('active');
            });
            thumbnail.classList.add('active');
        }

        // Change quantity
        function changeQuantity(change) {
            const quantityInput = document.getElementById('quantity');
            const currentValue = parseInt(quantityInput.value) || 1;
            const newValue = currentValue + change;
            const maxQuantity = parseInt(quantityInput.max);
            
            if (newValue >= 1 && newValue <= maxQuantity) {
                quantityInput.value = newValue;
            }
        }

        // Add to cart function
        function addToCart(productId) {
            const quantity = document.getElementById('quantity').value;
            
            fetch('api/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: quantity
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

        // Share product
        function shareProduct() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo htmlspecialchars($product["name"]); ?>',
                    text: '<?php echo htmlspecialchars($product["short_description"]); ?>',
                    url: window.location.href
                });
            } else {
                // Fallback - copy to clipboard
                navigator.clipboard.writeText(window.location.href);
                showNotification('Product link copied to clipboard!', 'success');
            }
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

        // Rating input styling
        document.querySelectorAll('.rating-input input').forEach(input => {
            input.addEventListener('change', function() {
                document.querySelectorAll('.rating-input .star').forEach(star => {
                    star.classList.remove('selected');
                });
                
                const rating = this.value;
                for(let i = 1; i <= rating; i++) {
                    document.getElementById('star' + i).nextElementSibling.classList.add('selected');
                }
            });
        });

        // Add CSS for star rating
        const style = document.createElement('style');
        style.textContent = `
            .rating-input {
                display: flex;
                flex-direction: row-reverse;
                gap: 5px;
            }
            
            .rating-input input {
                display: none;
            }
            
            .rating-input .star {
                font-size: 24px;
                color: #ddd;
                cursor: pointer;
                transition: color 0.2s;
            }
            
            .rating-input .star:hover,
            .rating-input .star.selected {
                color: #ffc107;
            }
        `;
        document.head.appendChild(style);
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
    ?>
</body>
</html>
