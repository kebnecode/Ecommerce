<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/payment.php';

// Check if user is logged in
if(!isUserLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode('orders.php'));
    exit;
}

// Get pagination parameters
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get filter parameters
$status = sanitizeInput($_GET['status'] ?? '');
$date_from = sanitizeInput($_GET['date_from'] ?? '');
$date_to = sanitizeInput($_GET['date_to'] ?? '');

// Build query
$conn = connectDB();
$sql = "SELECT * FROM orders WHERE user_id = ?";
$params = [$_SESSION['user_id']];

if($status) {
    $sql .= " AND status = ?";
    $params[] = $status;
}

if($date_from) {
    $sql .= " AND DATE(created_at) >= ?";
    $params[] = $date_from;
}

if($date_to) {
    $sql .= " AND DATE(created_at) <= ?";
    $params[] = $date_to;
}

$sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM orders WHERE user_id = ?";
$count_params = [$_SESSION['user_id']];

if($status) {
    $count_sql .= " AND status = ?";
    $count_params[] = $status;
}

if($date_from) {
    $count_sql .= " AND DATE(created_at) >= ?";
    $count_params[] = $date_from;
}

if($date_to) {
    $count_sql .= " AND DATE(created_at) <= ?";
    $count_params[] = $date_to;
}

$stmt = $conn->prepare($count_sql);
$stmt->execute($count_params);
$total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_orders / $per_page);

// Get order statistics
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped_orders,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
    SUM(total_usd) as total_spent
    FROM orders WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$order_stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - <?php echo SITE_NAME; ?></title>
    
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
                            <li><a class="dropdown-item active" href="orders.php">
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
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">My Orders</li>
                </ol>
            </nav>
        </div>
    </section>

    <!-- Orders Section -->
    <section class="py-5">
        <div class="container">
            <h1 class="mb-4" data-aos="fade-up">
                <i class="fas fa-shopping-bag me-2"></i>My Orders
            </h1>

            <!-- Order Statistics -->
            <div class="row g-3 mb-4" data-aos="fade-up">
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-primary"><?php echo $order_stats['total_orders']; ?></h4>
                            <small class="text-muted">Total Orders</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-warning"><?php echo $order_stats['pending_orders']; ?></h4>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-info"><?php echo $order_stats['processing_orders']; ?></h4>
                            <small class="text-muted">Processing</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-success"><?php echo $order_stats['shipped_orders']; ?></h4>
                            <small class="text-muted">Shipped</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-success"><?php echo $order_stats['delivered_orders']; ?></h4>
                            <small class="text-muted">Delivered</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text-danger"><?php echo $order_stats['cancelled_orders']; ?></h4>
                            <small class="text-muted">Cancelled</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4" data-aos="fade-up">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $status === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $status === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $status === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="refunded" <?php echo $status === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">From Date</label>
                            <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">To Date</label>
                            <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter me-2"></i>Filter
                            </button>
                            <a href="orders.php" class="btn btn-outline-secondary">Clear</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Orders List -->
            <div class="card" data-aos="fade-up">
                <div class="card-header">
                    <h5 class="mb-0">Orders List</h5>
                </div>
                <div class="card-body">
                    <?php if(empty($orders)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
                            <h4>No orders found</h4>
                            <p class="text-muted">
                                <?php if($status || $date_from || $date_to): ?>
                                    Try adjusting your filters or 
                                    <a href="orders.php">view all orders</a>
                                <?php else: ?>
                                    You haven't placed any orders yet. 
                                    <a href="products.php">Start shopping</a> to see your orders here.
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($orders as $order): ?>
                                        <tr>
                                            <td>
                                                <a href="order_details.php?id=<?php echo $order['id']; ?>" class="text-decoration-none fw-bold">
                                                    <?php echo htmlspecialchars($order['order_number']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <?php
                                                // Get order items count
                                                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM order_items WHERE order_id = ?");
                                                $stmt->execute([$order['id']]);
                                                $items_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                                echo $items_count . ' item' . ($items_count > 1 ? 's' : '');
                                                ?>
                                            </td>
                                            <td>
                                                <div>$<?php echo number_format($order['total_usd'], 2); ?></div>
                                                <?php if($order['total_eth']): ?>
                                                    <small class="text-muted"><?php echo number_format($order['total_eth'], 6); ?> ETH</small>
                                                <?php endif; ?>
                                            </td>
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
                                                $status_icons = [
                                                    'pending' => 'clock',
                                                    'confirmed' => 'check-circle',
                                                    'processing' => 'cog',
                                                    'shipped' => 'truck',
                                                    'delivered' => 'check-double',
                                                    'cancelled' => 'times-circle',
                                                    'refunded' => 'undo'
                                                ];
                                                $color = $status_colors[$order['status']] ?? 'secondary';
                                                $icon = $status_icons[$order['status']] ?? 'question-circle';
                                                ?>
                                                <span class="badge bg-<?php echo $color; ?>">
                                                    <i class="fas fa-<?php echo $icon; ?> me-1"></i>
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $payment_colors = [
                                                    'pending' => 'warning',
                                                    'paid' => 'success',
                                                    'failed' => 'danger',
                                                    'refunded' => 'secondary'
                                                ];
                                                $payment_color = $payment_colors[$order['payment_status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $payment_color; ?>">
                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                </span>
                                                <div class="small text-muted">
                                                    <?php echo ucfirst($order['payment_method']); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if($order['tracking_number']): ?>
                                                        <a href="track.php?number=<?php echo urlencode($order['tracking_number']); ?>" class="btn btn-sm btn-outline-info">
                                                            <i class="fas fa-truck"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if(in_array($order['status'], ['pending', 'confirmed'])): ?>
                                                        <button class="btn btn-sm btn-outline-danger" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if($total_pages > 1): ?>
                            <nav aria-label="Order pagination" class="mt-4">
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

        // Cancel order function
        function cancelOrder(orderId) {
            if(confirm('Are you sure you want to cancel this order?')) {
                fetch('api/cancel_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        order_id: orderId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        showNotification('Order cancelled successfully', 'success');
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        showNotification(data.message || 'Failed to cancel order', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Failed to cancel order', 'error');
                });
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

        // Auto-refresh orders every 30 seconds
        setInterval(() => {
            // Only refresh if no filters are applied
            const urlParams = new URLSearchParams(window.location.search);
            if(!urlParams.has('status') && !urlParams.has('date_from') && !urlParams.has('date_to')) {
                // In production, this would fetch updated data via AJAX
                console.log('Auto-refreshing orders...');
            }
        }, 30000);
    </script>
</body>
</html>
