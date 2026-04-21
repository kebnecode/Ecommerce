<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/payment.php';

// Check if user is logged in
if(!isUserLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode('checkout.php'));
    exit;
}

// Check if cart is empty
$cart_items = getCartItems($_SESSION['user_id']);
if(empty($cart_items)) {
    header('Location: cart.php');
    exit;
}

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

// Get user addresses
$conn = connectDB();
$stmt = $conn->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC");
$stmt->execute([$_SESSION['user_id']]);
$addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user payment methods
$stmt = $conn->prepare("SELECT * FROM payment_methods WHERE user_id = ? AND is_active = 1 ORDER BY is_default DESC");
$stmt->execute([$_SESSION['user_id']]);
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize payment gateway
$payment_gateway = new PaymentGateway($conn);
$supported_currencies = $payment_gateway->getSupportedCurrencies();
$crypto_currencies = $payment_gateway->getCryptoCurrencies();

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checkout_type = sanitizeInput($_POST['checkout_type'] ?? 'fiat');
    $currency = sanitizeInput($_POST['currency'] ?? 'USD');
    $payment_method = sanitizeInput($_POST['payment_method'] ?? '');
    $shipping_address_id = intval($_POST['shipping_address'] ?? 0);
    $billing_address_id = intval($_POST['billing_address'] ?? 0);
    
    // Validate inputs
    if(empty($payment_method)) {
        $error = 'Please select a payment method';
    } elseif($shipping_address_id === 0) {
        $error = 'Please select a shipping address';
    } else {
        try {
            // Get addresses
            $stmt = $conn->prepare("SELECT * FROM addresses WHERE id = ? AND user_id = ?");
            $stmt->execute([$shipping_address_id, $_SESSION['user_id']]);
            $shipping_address = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $billing_address = $shipping_address; // Default to shipping address
            if($billing_address_id !== $shipping_address_id) {
                $stmt = $conn->execute([$billing_address_id, $_SESSION['user_id']]);
                $billing_address = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if(!$shipping_address) {
                $error = 'Invalid shipping address';
            } else {
                // Create order
                $order_id = createOrder(
                    $_SESSION['user_id'], 
                    $cart_items, 
                    $shipping_address, 
                    $payment_method, 
                    $currency
                );
                
                if($order_id) {
                    // Process payment
                    $order_data = [
                        'order_id' => $order_id,
                        'user_id' => $_SESSION['user_id'],
                        'amount' => $currency === 'USD' ? $total_usd : $total_eth,
                        'currency' => $currency
                    ];
                    
                    $payment_result = $payment_gateway->processPayment($order_data, $payment_method, $currency);
                    
                    if($payment_result['success']) {
                        if($checkout_type === 'crypto' || in_array($payment_method, ['ethereum', 'bitcoin'])) {
                            // Redirect to crypto payment page
                            $_SESSION['payment_data'] = $payment_result;
                            header('Location: crypto_payment.php?order_id=' . $order_id);
                            exit;
                        } else {
                            // Redirect to payment confirmation
                            $_SESSION['payment_data'] = $payment_result;
                            header('Location: payment_confirmation.php?order_id=' . $order_id);
                            exit;
                        }
                    } else {
                        $error = 'Payment processing failed: ' . $payment_result['error'];
                    }
                } else {
                    $error = 'Failed to create order';
                }
            }
        } catch(Exception $e) {
            $error = 'Checkout failed: ' . $e->getMessage();
        }
    }
}

$checkout_type = sanitizeInput($_GET['type'] ?? 'fiat');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    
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
    
    <!-- Stripe.js -->
    <script src="https://js.stripe.com/v3/"></script>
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
                    <li class="breadcrumb-item"><a href="cart.php">Cart</a></li>
                    <li class="breadcrumb-item active">Checkout</li>
                </ol>
            </nav>
        </div>
    </section>

    <!-- Checkout Section -->
    <section class="py-5">
        <div class="container">
            <h1 class="mb-4" data-aos="fade-up">
                <i class="fas fa-credit-card me-2"></i>Checkout
            </h1>

            <?php if(isset($error)): ?>
                <div class="alert alert-danger" data-aos="fade-up">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Checkout Progress -->
            <div class="row mb-4" data-aos="fade-up">
                <div class="col">
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: 66%">
                            Step 2 of 3: Payment
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span><i class="fas fa-check text-success"></i> Cart</span>
                        <span class="fw-bold">Payment</span>
                        <span class="text-muted">Confirmation</span>
                    </div>
                </div>
            </div>

            <form method="POST" id="checkoutForm">
                <input type="hidden" name="checkout_type" value="<?php echo $checkout_type; ?>">
                
                <div class="row">
                    <!-- Order Summary -->
                    <div class="col-lg-4" data-aos="fade-right">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Order Summary</h5>
                            </div>
                            <div class="card-body">
                                <!-- Cart Items -->
                                <div class="mb-3">
                                    <?php foreach($cart_items as $item): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                                <div class="text-muted small">Qty: <?php echo $item['quantity']; ?></div>
                                            </div>
                                            <div class="text-end">
                                                <div><?php echo $payment_gateway->formatAmount($item['price_usd'] * $item['quantity'], 'USD'); ?></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <hr>

                                <!-- Price Breakdown -->
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal</span>
                                        <span><?php echo $payment_gateway->formatAmount($subtotal_usd, 'USD'); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tax (8%)</span>
                                        <span><?php echo $payment_gateway->formatAmount($tax_usd, 'USD'); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Shipping</span>
                                        <span><?php echo $shipping_usd === 0 ? 'FREE' : $payment_gateway->formatAmount($shipping_usd, 'USD'); ?></span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between fw-bold fs-5">
                                        <span>Total</span>
                                        <span><?php echo $payment_gateway->formatAmount($total_usd, 'USD'); ?></span>
                                    </div>
                                </div>

                                <!-- Currency Selection -->
                                <div class="mb-3">
                                    <label class="form-label">Pay with</label>
                                    <select class="form-select" name="currency" id="currencySelector" onchange="updatePaymentMethods()">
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
                            </div>
                        </div>

                        <!-- Security Badge -->
                        <div class="card mt-3">
                            <div class="card-body text-center">
                                <i class="fas fa-shield-alt fa-3x text-success mb-3"></i>
                                <h6>Secure Checkout</h6>
                                <p class="small text-muted">Your payment information is encrypted and secure</p>
                                <div class="d-flex justify-content-center gap-2">
                                    <i class="fab fa-cc-visa fa-2x"></i>
                                    <i class="fab fa-cc-mastercard fa-2x"></i>
                                    <i class="fab fa-cc-paypal fa-2x"></i>
                                    <i class="fab fa-ethereum fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Form -->
                    <div class="col-lg-8" data-aos="fade-left">
                        <!-- Shipping Address -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-shipping-fast me-2"></i>Shipping Address
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if(empty($addresses)): ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        No shipping addresses found. 
                                        <a href="profile.php#addresses" class="alert-link">Add an address</a>
                                    </div>
                                <?php else: ?>
                                    <?php foreach($addresses as $address): ?>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="shipping_address" 
                                                   id="shipping_<?php echo $address['id']; ?>" 
                                                   value="<?php echo $address['id']; ?>" 
                                                   <?php echo $address['is_default'] || count($addresses) === 1 ? 'checked' : ''; ?> required>
                                            <label class="form-check-label" for="shipping_<?php echo $address['id']; ?>">
                                                <div class="border rounded p-3 <?php echo $address['is_default'] ? 'border-primary' : ''; ?>">
                                                    <div class="fw-bold">
                                                        <?php echo htmlspecialchars($address['first_name'] . ' ' . $address['last_name']); ?>
                                                        <?php if($address['is_default']): ?>
                                                            <span class="badge bg-primary ms-2">Default</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div><?php echo htmlspecialchars($address['address_line_1']); ?></div>
                                                    <?php if($address['address_line_2']): ?>
                                                        <div><?php echo htmlspecialchars($address['address_line_2']); ?></div>
                                                    <?php endif; ?>
                                                    <div><?php echo htmlspecialchars($address['city'] . ', ' . $address['state'] . ' ' . $address['postal_code']); ?></div>
                                                    <div><?php echo htmlspecialchars($address['country']); ?></div>
                                                    <div><?php echo htmlspecialchars($address['phone']); ?></div>
                                                </div>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                
                                <a href="profile.php#addresses" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-plus me-2"></i>Add New Address
                                </a>
                            </div>
                        </div>

                        <!-- Billing Address -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-file-invoice me-2"></i>Billing Address
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="same_as_shipping" checked>
                                    <label class="form-check-label" for="same_as_shipping">
                                        Same as shipping address
                                    </label>
                                </div>
                                
                                <div id="billingAddressSection" style="display: none;">
                                    <?php if(!empty($addresses)): ?>
                                        <?php foreach($addresses as $address): ?>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="billing_address" 
                                                       id="billing_<?php echo $address['id']; ?>" 
                                                       value="<?php echo $address['id']; ?>">
                                                <label class="form-check-label" for="billing_<?php echo $address['id']; ?>">
                                                    <div class="border rounded p-3">
                                                        <div class="fw-bold">
                                                            <?php echo htmlspecialchars($address['first_name'] . ' ' . $address['last_name']); ?>
                                                        </div>
                                                        <div><?php echo htmlspecialchars($address['address_line_1']); ?></div>
                                                        <div><?php echo htmlspecialchars($address['city'] . ', ' . $address['state'] . ' ' . $address['postal_code']); ?></div>
                                                        <div><?php echo htmlspecialchars($address['country']); ?></div>
                                                    </div>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="card mb-3">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-credit-card me-2"></i>Payment Method
                                </h5>
                            </div>
                            <div class="card-body">
                                <div id="paymentMethods">
                                    <!-- Payment methods will be loaded based on currency selection -->
                                </div>
                            </div>
                        </div>

                        <!-- Order Terms -->
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="agree_terms" required>
                                    <label class="form-check-label" for="agree_terms">
                                        I agree to the <a href="terms.php" target="_blank">Terms and Conditions</a> 
                                        and <a href="privacy.php" target="_blank">Privacy Policy</a>
                                    </label>
                                </div>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="subscribe_newsletter">
                                    <label class="form-check-label" for="subscribe_newsletter">
                                        Subscribe to our newsletter for exclusive deals and updates
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Place Order Button -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg" id="placeOrderBtn">
                                <i class="fas fa-lock me-2"></i>Place Order
                            </button>
                            <div class="text-center mt-2">
                                <small class="text-muted">
                                    By placing your order, you agree to our terms and conditions
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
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

        // Store original values
        const originalValues = {
            subtotal: <?php echo $subtotal_usd; ?>,
            tax: <?php echo $tax_usd; ?>,
            shipping: <?php echo $shipping_usd; ?>,
            total: <?php echo $total_usd; ?>
        };

        // Currency and payment methods data
        const cryptoCurrencies = <?php echo json_encode($crypto_currencies); ?>;
        
        // Update payment methods based on currency
        function updatePaymentMethods() {
            const currency = document.getElementById('currencySelector').value;
            const isCrypto = cryptoCurrencies.includes(currency);
            const paymentMethodsDiv = document.getElementById('paymentMethods');
            
            let html = '';
            
            if(isCrypto) {
                // Crypto payment methods
                if(currency === 'ETH') {
                    html += `
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" id="payment_ethereum" value="ethereum" required>
                            <label class="form-check-label" for="payment_ethereum">
                                <div class="border rounded p-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fab fa-ethereum fa-2x me-3"></i>
                                        <div>
                                            <div class="fw-bold">Ethereum</div>
                                            <div class="text-muted">Pay directly with your ETH wallet</div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    `;
                }
                
                if(currency === 'BTC') {
                    html += `
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" id="payment_bitcoin" value="bitcoin" required>
                            <label class="form-check-label" for="payment_bitcoin">
                                <div class="border rounded p-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fab fa-bitcoin fa-2x me-3"></i>
                                        <div>
                                            <div class="fw-bold">Bitcoin</div>
                                            <div class="text-muted">Pay with Bitcoin</div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    `;
                }
                
                html += `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Crypto Payment:</strong> You'll be redirected to complete the payment with your connected wallet.
                    </div>
                `;
            } else {
                // Fiat payment methods
                html += `
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="payment_method" id="payment_stripe" value="stripe" required>
                        <label class="form-check-label" for="payment_stripe">
                            <div class="border rounded p-3">
                                <div class="d-flex align-items-center">
                                    <i class="fab fa-cc-stripe fa-2x me-3"></i>
                                    <div>
                                        <div class="fw-bold">Credit/Debit Card</div>
                                        <div class="text-muted">Visa, Mastercard, American Express</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="payment_method" id="payment_paypal" value="paypal" required>
                        <label class="form-check-label" for="payment_paypal">
                            <div class="border rounded p-3">
                                <div class="d-flex align-items-center">
                                    <i class="fab fa-cc-paypal fa-2x me-3"></i>
                                    <div>
                                        <div class="fw-bold">PayPal</div>
                                        <div class="text-muted">Fast and secure payment</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="payment_method" id="payment_bank" value="bank_transfer" required>
                        <label class="form-check-label" for="payment_bank">
                            <div class="border rounded p-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-university fa-2x me-3"></i>
                                    <div>
                                        <div class="fw-bold">Bank Transfer</div>
                                        <div class="text-muted">Direct bank deposit</div>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                `;
            }
            
            paymentMethodsDiv.innerHTML = html;
        }

        // Billing address toggle
        document.getElementById('same_as_shipping').addEventListener('change', function() {
            const billingSection = document.getElementById('billingAddressSection');
            billingSection.style.display = this.checked ? 'none' : 'block';
            
            if(!this.checked) {
                // Enable billing address selection
                const firstBillingRadio = document.querySelector('input[name="billing_address"]');
                if(firstBillingRadio) {
                    firstBillingRadio.required = true;
                }
            } else {
                // Disable billing address requirement
                const billingRadios = document.querySelectorAll('input[name="billing_address"]');
                billingRadios.forEach(radio => radio.required = false);
            }
        });

        // Form validation
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const agreeTerms = document.getElementById('agree_terms');
            if(!agreeTerms.checked) {
                e.preventDefault();
                showNotification('You must agree to the terms and conditions', 'warning');
                return false;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('placeOrderBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
        });

        // Initialize payment methods
        updatePaymentMethods();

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
    </script>
</body>
</html>
