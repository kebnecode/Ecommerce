<?php
session_start();
require_once '../config.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_user_id'])) {
    header('Location: login.php');
    exit;
}

// Get admin information
$conn = connectDB();
$stmt = $conn->prepare("SELECT * FROM admin_users WHERE id = ?");
$stmt->execute([$_SESSION['admin_user_id']]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

// Get dashboard statistics
$stmt = $conn->prepare("SELECT 
    (SELECT COUNT(*) FROM users WHERE is_active = 1) as total_users,
    (SELECT COUNT(*) FROM products WHERE is_active = 1) as total_products,
    (SELECT COUNT(*) FROM orders WHERE status != 'cancelled') as total_orders,
    (SELECT COUNT(*) FROM orders WHERE status = 'pending') as pending_orders,
    (SELECT COUNT(*) FROM orders WHERE status = 'delivered') as delivered_orders,
    (SELECT COALESCE(SUM(total_usd), 0) FROM orders WHERE status = 'delivered') as total_revenue,
    (SELECT COALESCE(SUM(total_usd), 0) FROM orders WHERE DATE(created_at) = CURDATE()) as today_revenue,
    (SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()) as today_orders");
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent orders
$stmt = $conn->prepare("SELECT o.*, u.username, u.email FROM orders o 
                       JOIN users u ON o.user_id = u.id 
                       ORDER BY o.created_at DESC LIMIT 5");
$stmt->execute();
$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top products
$stmt = $conn->prepare("SELECT p.*, c.name as category_name,
                       (SELECT COUNT(*) FROM order_items WHERE product_id = p.id) as order_count
                       FROM products p 
                       JOIN categories c ON p.category_id = c.id 
                       WHERE p.is_active = 1 
                       ORDER BY order_count DESC LIMIT 5");
$stmt->execute();
$top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent users
$stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get sales data for chart (last 7 days)
$stmt = $conn->prepare("SELECT DATE(created_at) as date, COUNT(*) as orders, SUM(total_usd) as revenue 
                       FROM orders 
                       WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                       GROUP BY DATE(created_at) 
                       ORDER BY date ASC");
$stmt->execute();
$sales_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Admin CSS -->
    <link rel="stylesheet" href="../assets/css/admin.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-body">
    <!-- Admin Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark admin-navbar sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?> Admin
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="adminNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-shopping-bag me-2"></i>Products
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="products.php">All Products</a></li>
                            <li><a class="dropdown-item" href="add_product.php">Add Product</a></li>
                            <li><a class="dropdown-item" href="categories.php">Categories</a></li>
                            <li><a class="dropdown-item" href="inventory.php">Inventory</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-shopping-cart me-2"></i>Orders
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="orders.php">All Orders</a></li>
                            <li><a class="dropdown-item" href="pending_orders.php">Pending Orders</a></li>
                            <li><a class="dropdown-item" href="shipping.php">Shipping</a></li>
                            <li><a class="dropdown-item" href="returns.php">Returns</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-users me-2"></i>Customers
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="customers.php">All Customers</a></li>
                            <li><a class="dropdown-item" href="kyc.php">KYC Verification</a></li>
                            <li><a class="dropdown-item" href="reviews.php">Reviews</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-cog me-2"></i>Settings
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="settings.php">General Settings</a></li>
                            <li><a class="dropdown-item" href="payment_settings.php">Payment Settings</a></li>
                            <li><a class="dropdown-item" href="shipping_settings.php">Shipping Settings</a></li>
                            <li><a class="dropdown-item" href="admin_users.php">Admin Users</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-chart-bar me-2"></i>Reports
                        </a>
                    </li>
                </ul>
                
                <!-- User Menu -->
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield me-2"></i><?php echo htmlspecialchars($admin['username']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user me-2"></i>Profile
                            </a></li>
                            <li><a class="dropdown-item" href="settings.php">
                                <i class="fas fa-cog me-2"></i>Settings
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Admin Content -->
    <div class="container-fluid admin-content">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 admin-sidebar">
                <div class="list-group">
                    <a href="index.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="products.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-box me-2"></i>Products
                    </a>
                    <a href="orders.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-shopping-cart me-2"></i>Orders
                    </a>
                    <a href="customers.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-users me-2"></i>Customers
                    </a>
                    <a href="analytics.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-chart-line me-2"></i>Analytics
                    </a>
                    <a href="marketing.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-bullhorn me-2"></i>Marketing
                    </a>
                    <a href="settings.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-cog me-2"></i>Settings
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <!-- Dashboard Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3">Dashboard</h1>
                    <div class="text-muted">
                        Last updated: <?php echo date('M d, Y H:i:s'); ?>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?php echo $stats['total_users']; ?></h4>
                                        <p class="mb-0">Total Users</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?php echo $stats['total_products']; ?></h4>
                                        <p class="mb-0">Products</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-box fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?php echo $stats['total_orders']; ?></h4>
                                        <p class="mb-0">Total Orders</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-shopping-cart fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0">$<?php echo number_format($stats['total_revenue'], 0); ?></h4>
                                        <p class="mb-0">Total Revenue</p>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-dollar-sign fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Today's Summary -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Today's Performance</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6">
                                        <h3 class="text-primary"><?php echo $stats['today_orders']; ?></h3>
                                        <p class="text-muted mb-0">Orders</p>
                                    </div>
                                    <div class="col-6">
                                        <h3 class="text-success">$<?php echo number_format($stats['today_revenue'], 0); ?></h3>
                                        <p class="text-muted mb-0">Revenue</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Order Status</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <h3 class="text-warning"><?php echo $stats['pending_orders']; ?></h3>
                                        <p class="text-muted mb-0">Pending</p>
                                    </div>
                                    <div class="col-4">
                                        <h3 class="text-info">0</h3>
                                        <p class="text-muted mb-0">Processing</p>
                                    </div>
                                    <div class="col-4">
                                        <h3 class="text-success"><?php echo $stats['delivered_orders']; ?></h3>
                                        <p class="text-muted mb-0">Delivered</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts and Tables -->
                <div class="row">
                    <!-- Sales Chart -->
                    <div class="col-lg-8 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Sales Overview (Last 7 Days)</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="salesChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="col-lg-4 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="add_product.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Add New Product
                                    </a>
                                    <a href="pending_orders.php" class="btn btn-warning">
                                        <i class="fas fa-clock me-2"></i>Process Pending Orders
                                    </a>
                                    <a href="customers.php" class="btn btn-info">
                                        <i class="fas fa-users me-2"></i>View Customers
                                    </a>
                                    <a href="reports.php" class="btn btn-success">
                                        <i class="fas fa-chart-bar me-2"></i>Generate Reports
                                    </a>
                                    <a href="settings.php" class="btn btn-secondary">
                                        <i class="fas fa-cog me-2"></i>System Settings
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders and Top Products -->
                <div class="row">
                    <!-- Recent Orders -->
                    <div class="col-lg-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Orders</h5>
                                <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Order #</th>
                                                <th>Customer</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($recent_orders as $order): ?>
                                                <tr>
                                                    <td>
                                                        <a href="order_details.php?id=<?php echo $order['id']; ?>">
                                                            <?php echo htmlspecialchars($order['order_number']); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($order['username']); ?></td>
                                                    <td>$<?php echo number_format($order['total_usd'], 2); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $order['status'] === 'pending' ? 'warning' : 'success'; ?>">
                                                            <?php echo ucfirst($order['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Top Products -->
                    <div class="col-lg-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Top Products</h5>
                                <a href="products.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Category</th>
                                                <th>Sales</th>
                                                <th>Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($top_products as $product): ?>
                                                <tr>
                                                    <td>
                                                        <a href="edit_product.php?id=<?php echo $product['id']; ?>">
                                                            <?php echo htmlspecialchars($product['name']); ?>
                                                        </a>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                                    <td><?php echo $product['order_count']; ?></td>
                                                    <td>$<?php echo number_format($product['price_usd'] * $product['order_count'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Users -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Users</h5>
                                <a href="customers.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>User</th>
                                                <th>Email</th>
                                                <th>Wallet</th>
                                                <th>Joined</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($recent_users as $user): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar-sm bg-primary text-white rounded-circle me-2">
                                                                <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                                            </div>
                                                            <?php echo htmlspecialchars($user['username']); ?>
                                                        </div>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                    <td>
                                                        <?php if($user['wallet_address']): ?>
                                                            <code><?php echo substr($user['wallet_address'], 0, 10); ?>...</code>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not connected</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-primary">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="user_orders.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-info">
                                                                <i class="fas fa-shopping-cart"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="../assets/js/main.js"></script>

    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true
        });

        // Sales Chart
        const ctx = document.getElementById('salesChart').getContext('2d');
        const salesData = <?php echo json_encode($sales_data); ?>;
        
        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: salesData.map(item => new Date(item.date).toLocaleDateString()),
                datasets: [{
                    label: 'Revenue ($)',
                    data: salesData.map(item => item.revenue),
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    yAxisID: 'y',
                    tension: 0.1
                }, {
                    label: 'Orders',
                    data: salesData.map(item => item.orders),
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    yAxisID: 'y1',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: {
                            drawOnChartArea: false,
                        },
                    },
                }
            }
        });

        // Auto-refresh dashboard every 30 seconds
        setInterval(() => {
            console.log('Refreshing dashboard data...');
            // In production, this would fetch updated data via AJAX
        }, 30000);
    </script>

    <style>
        .admin-body {
            background-color: #f8f9fa;
        }
        
        .admin-navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        
        .admin-sidebar {
            background-color: #fff;
            min-height: calc(100vh - 76px);
            box-shadow: 1px 0 3px rgba(0,0,0,.1);
        }
        
        .admin-content {
            padding: 20px;
        }
        
        .stat-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,.15);
        }
        
        .stat-icon {
            opacity: 0.7;
        }
        
        .avatar-sm {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        
        .list-group-item {
            border: none;
            border-radius: 0;
        }
        
        .list-group-item.active {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        
        .card {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            border: none;
        }
        
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
        }
    </style>
</body>
</html>
