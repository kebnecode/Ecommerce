<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/payment.php';

// Check if user is logged in
if(!isUserLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode('dashboard.php'));
    exit;
}

// Get user information
$conn = connectDB();
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user statistics
$total_orders = count(getUserOrders($_SESSION['user_id']));
$wishlist_items = count(getWishlistItems($_SESSION['user_id']));
$cart_count = getCartCount();

// Get recent orders
$recent_orders = getUserOrders($_SESSION['user_id'], 5);

// Get order statistics
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
    SUM(total_usd) as total_spent,
    AVG(total_usd) as avg_order_value
    FROM orders WHERE user_id = ? AND status != 'cancelled'");
$stmt->execute([$_SESSION['user_id']]);
$order_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get wallet balance if connected
$wallet_balance = 0;
$eth_price = 0;
if($user['wallet_address']) {
    try {
        $payment_gateway = new PaymentGateway($conn);
        $eth_price = $payment_gateway->getExchangeRates()['USD']['ETH'] ?? 0;
        // In production, this would fetch from blockchain API
        $wallet_balance = 2.5; // Demo balance
    } catch(Exception $e) {
        $wallet_balance = 0;
    }
}

// Handle profile update
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $last_name = sanitizeInput($_POST['last_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?");
    if($stmt->execute([$first_name, $last_name, $phone, $_SESSION['user_id']])) {
        showNotification('Profile updated successfully!', 'success');
        header('Location: dashboard.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
                            <li><a class="dropdown-item active" href="dashboard.php">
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
                                <?php echo $cart_count; ?>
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

    <!-- Dashboard Header -->
    <section class="py-4 bg-gradient text-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8" data-aos="fade-right">
                    <h1 class="display-5 fw-bold mb-3">Welcome back, <?php echo htmlspecialchars($user['first_name'] ?: $user['username']); ?>!</h1>
                    <p class="lead">Manage your orders, track shipments, and discover personalized recommendations.</p>
                </div>
                <div class="col-lg-4" data-aos="fade-left">
                    <div class="text-center">
                        <div class="avatar-circle mb-3">
                            <i class="fas fa-user fa-4x"></i>
                        </div>
                        <div class="badge bg-success">Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Dashboard Content -->
    <section class="py-5">
        <div class="container">
            <!-- Stats Cards -->
            <div class="row g-4 mb-5">
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-primary text-white me-3">
                                    <i class="fas fa-shopping-bag fa-2x"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?php echo $order_stats['total_orders']; ?></h3>
                                    <p class="text-muted mb-0">Total Orders</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-success text-white me-3">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?php echo $order_stats['delivered_orders']; ?></h3>
                                    <p class="text-muted mb-0">Completed Orders</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-warning text-white me-3">
                                    <i class="fas fa-heart fa-2x"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0"><?php echo $wishlist_items; ?></h3>
                                    <p class="text-muted mb-0">Wishlist Items</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-info text-white me-3">
                                    <i class="fas fa-dollar-sign fa-2x"></i>
                                </div>
                                <div>
                                    <h3 class="mb-0">$<?php echo number_format($order_stats['total_spent'] ?: 0, 0); ?></h3>
                                    <p class="text-muted mb-0">Total Spent</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Recent Orders -->
                <div class="col-lg-8" data-aos="fade-right">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-shopping-bag me-2"></i>Recent Orders
                            </h5>
                            <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if(empty($recent_orders)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                                    <h5>No orders yet</h5>
                                    <p class="text-muted">Start shopping to see your orders here</p>
                                    <a href="products.php" class="btn btn-primary">
                                        <i class="fas fa-shopping-bag me-2"></i>Start Shopping
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Order #</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($recent_orders as $order): ?>
                                                <tr>
                                                    <td>
                                                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="text-decoration-none">
                                                            <?php echo htmlspecialchars($order['order_number']); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                                    <td>
                                                        <?php
                                                        $status_colors = [
                                                            'pending' => 'warning',
                                                            'confirmed' => 'info',
                                                            'processing' => 'primary',
                                                            'shipped' => 'success',
                                                            'delivered' => 'success',
                                                            'cancelled' => 'danger',
                                                            'refunded' => 'secondary'
                                                        ];
                                                        $color = $status_colors[$order['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?php echo $color; ?>">
                                                            <?php echo ucfirst($order['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>$<?php echo number_format($order['total_usd'], 2); ?></td>
                                                    <td>
                                                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Spending Chart -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-chart-line me-2"></i>Spending Overview
                            </h5>
                        </div>
                        <div class="card-body">
                            <canvas id="spendingChart" height="100"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4" data-aos="fade-left">
                    <!-- Wallet Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-wallet me-2"></i>Wallet Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if($user['wallet_address']): ?>
                                <div class="mb-3">
                                    <label class="form-label small text-muted">Wallet Address</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['wallet_address']); ?>" readonly>
                                        <button class="btn btn-outline-secondary" onclick="copyToClipboard('<?php echo htmlspecialchars($user['wallet_address']); ?>')">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label small text-muted">ETH Balance</label>
                                    <div class="d-flex align-items-center">
                                        <i class="fab fa-ethereum fa-2x me-2"></i>
                                        <div>
                                            <h4 class="mb-0"><?php echo number_format($wallet_balance, 4); ?> ETH</h4>
                                            <small class="text-muted">$<?php echo number_format($wallet_balance * $eth_price, 2); ?></small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-grid">
                                    <button class="btn btn-outline-primary" onclick="window.location.href='crypto_payment.php'">
                                        <i class="fas fa-plus me-2"></i>Add Funds
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-wallet fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Connect your wallet to enable crypto payments</p>
                                    <button class="btn btn-primary" onclick="document.getElementById('connectWallet').click()">
                                        <i class="fas fa-link me-2"></i>Connect Wallet
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-bolt me-2"></i>Quick Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="products.php" class="btn btn-outline-primary">
                                    <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                                </a>
                                <a href="cart.php" class="btn btn-outline-primary">
                                    <i class="fas fa-shopping-cart me-2"></i>View Cart
                                    <?php if($cart_count > 0): ?>
                                        <span class="badge bg-danger ms-2"><?php echo $cart_count; ?></span>
                                    <?php endif; ?>
                                </a>
                                <a href="wishlist.php" class="btn btn-outline-primary">
                                    <i class="fas fa-heart me-2"></i>View Wishlist
                                    <?php if($wishlist_items > 0): ?>
                                        <span class="badge bg-danger ms-2"><?php echo $wishlist_items; ?></span>
                                    <?php endif; ?>
                                </a>
                                <a href="profile.php" class="btn btn-outline-primary">
                                    <i class="fas fa-cog me-2"></i>Account Settings
                                </a>
                                <a href="support.php" class="btn btn-outline-primary">
                                    <i class="fas fa-headset me-2"></i>Customer Support
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Recommendations -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-star me-2"></i>Recommended for You
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php
                            // Get recommended products
                            $stmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p 
                                                   JOIN categories c ON p.category_id = c.id 
                                                   WHERE p.is_active = 1 AND p.is_featured = 1 
                                                   ORDER BY RAND() LIMIT 3");
                            $stmt->execute();
                            $recommended = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            foreach($recommended as $product):
                            ?>
                                <div class="d-flex mb-3">
                                    <img src="<?php echo getProductImage($product['id']); ?>" 
                                         class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">
                                            <a href="product.php?id=<?php echo $product['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($product['name']); ?>
                                            </a>
                                        </h6>
                                        <div class="text-muted small"><?php echo htmlspecialchars($product['category_name']); ?></div>
                                        <div class="fw-bold">$<?php echo number_format($product['price_usd'], 2); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Account Verification -->
                    <?php if($user['kyc_status'] !== 'verified'): ?>
                        <div class="card border-warning">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Account Verification
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="mb-2">Complete KYC verification to unlock all features:</p>
                                <ul class="small mb-3">
                                    <li>Higher transaction limits</li>
                                    <li>Faster payment processing</li>
                                    <li>Access to exclusive deals</li>
                                </ul>
                                <a href="kyc.php" class="btn btn-warning btn-sm w-100">
                                    <i class="fas fa-user-check me-2"></i>Verify Account
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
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

        // Spending Chart
        const ctx = document.getElementById('spendingChart').getContext('2d');
        const spendingChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Monthly Spending',
                    data: [120, 190, 80, 150, 220, 180],
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    }
                }
            }
        });

        // Copy to clipboard function
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                showNotification('Wallet address copied to clipboard!', 'success');
            }).catch(function(err) {
                console.error('Failed to copy: ', err);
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

        // Auto-refresh dashboard data every 30 seconds
        setInterval(() => {
            // In production, this would fetch updated data from API
            console.log('Refreshing dashboard data...');
        }, 30000);
    </script>

    <style>
        .stat-card {
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
        }
        
        .avatar-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }
        
        .bg-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</body>
</html>
