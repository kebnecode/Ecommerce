<?php
session_start();
require_once 'config.php';
require_once 'includes/functions.php';

// Check if user is already logged in
if(isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';
$temp_wallet = $_SESSION['temp_wallet'] ?? '';
unset($_SESSION['temp_wallet']);

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $last_name = sanitizeInput($_POST['last_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $wallet_address = sanitizeInput($_POST['wallet_address'] ?? '');
    $referral_code = sanitizeInput($_POST['referral_code'] ?? '');
    $agree_terms = isset($_POST['agree_terms']);
    
    // Validation
    if(empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields.';
    } elseif(strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } elseif(!validateEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif(strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif(!$agree_terms) {
        $error = 'You must agree to the terms and conditions.';
    } else {
        try {
            // Check if referral code is valid
            $referred_by = null;
            if($referral_code) {
                $conn = connectDB();
                $stmt = $conn->prepare("SELECT id FROM users WHERE referral_code = ?");
                $stmt->execute([$referral_code]);
                $referrer = $stmt->fetch(PDO::FETCH_ASSOC);
                if($referrer) {
                    $referred_by = $referrer['id'];
                }
            }
            
            // Register user
            if(registerUser($username, $email, $password, $wallet_address)) {
                // Get user ID
                $conn = connectDB();
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Update additional fields
                $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, referred_by = ? WHERE id = ?");
                $stmt->execute([$first_name, $last_name, $phone, $referred_by, $user['id']]);
                
                // Log activity
                logActivity($user['id'], 'register', ['method' => 'email']);
                
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                $_SESSION['wallet_address'] = $wallet_address;
                
                $success = 'Registration successful! Redirecting to dashboard...';
                
                // Redirect after 2 seconds
                header('refresh:2;url=dashboard.php');
                exit;
            } else {
                $error = 'Registration failed. Username or email may already exist.';
            }
        } catch(Exception $e) {
            $error = 'Registration failed: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
    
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
<body class="auth-body">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home"></i> Home
                </a>
                <a class="nav-link" href="login.php">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
        </div>
    </nav>

    <!-- Register Section -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-md-8">
                    <div class="card auth-card shadow-lg" data-aos="fade-up">
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                                <h2>Create Account</h2>
                                <p class="text-muted">Join our decentralized marketplace</p>
                            </div>

                            <?php if($error): ?>
                                <div class="alert alert-danger" role="alert">
                                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                </div>
                            <?php endif; ?>

                            <?php if($success): ?>
                                <div class="alert alert-success" role="alert">
                                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Registration Form -->
                            <form method="POST" id="registerForm">
                                <!-- Wallet Address (if pre-filled) -->
                                <?php if($temp_wallet): ?>
                                    <div class="mb-3">
                                        <label class="form-label">Wallet Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fab fa-ethereum"></i></span>
                                            <input type="text" class="form-control" name="wallet_address" 
                                                   value="<?php echo htmlspecialchars($temp_wallet); ?>" readonly>
                                            <span class="input-group-text bg-success text-white">
                                                <i class="fas fa-check"></i>
                                            </span>
                                        </div>
                                        <small class="text-success">Wallet connected successfully!</small>
                                    </div>
                                <?php endif; ?>

                                <!-- Personal Information -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="first_name" class="form-label">First Name</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" 
                                               value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="last_name" class="form-label">Last Name</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" 
                                               value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="username" class="form-label">Username *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                                    </div>
                                    <small class="text-muted">Minimum 3 characters</small>
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                                    </div>
                                </div>

                                <!-- Wallet Connection (if not pre-filled) -->
                                <?php if(!$temp_wallet): ?>
                                    <div class="mb-3">
                                        <label class="form-label">Connect Wallet (Optional)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fab fa-ethereum"></i></span>
                                            <input type="text" class="form-control" id="wallet_address_display" 
                                                   placeholder="Click to connect wallet" readonly>
                                            <button type="button" class="btn btn-outline-primary" id="connectWalletBtn">
                                                <i class="fas fa-link"></i> Connect
                                            </button>
                                        </div>
                                        <input type="hidden" name="wallet_address" id="wallet_address">
                                    </div>
                                <?php endif; ?>

                                <!-- Password Fields -->
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <small class="text-muted">Minimum 8 characters</small>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar" id="passwordStrength" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Referral Code -->
                                <div class="mb-3">
                                    <label for="referral_code" class="form-label">Referral Code (Optional)</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-gift"></i></span>
                                        <input type="text" class="form-control" id="referral_code" name="referral_code" 
                                               value="<?php echo htmlspecialchars($_POST['referral_code'] ?? ''); ?>">
                                    </div>
                                </div>

                                <!-- Terms and Conditions -->
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="agree_terms" name="agree_terms" required>
                                        <label class="form-check-label" for="agree_terms">
                                            I agree to the <a href="terms.php" target="_blank">Terms and Conditions</a> 
                                            and <a href="privacy.php" target="_blank">Privacy Policy</a>
                                        </label>
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="d-grid mb-3">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-user-plus me-2"></i>Create Account
                                    </button>
                                </div>
                            </form>

                            <!-- Additional Links -->
                            <div class="text-center">
                                <p class="mb-0">
                                    Already have an account? 
                                    <a href="login.php" class="text-decoration-none fw-bold">
                                        Login here
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Features Card -->
                    <div class="card mt-3" data-aos="fade-up" data-aos-delay="100">
                        <div class="card-body">
                            <h6 class="card-title"><i class="fas fa-star me-2"></i>Why Join Us?</h6>
                            <div class="row text-center">
                                <div class="col-4">
                                    <i class="fab fa-ethereum fa-2x text-primary mb-2"></i>
                                    <p class="small mb-0">Crypto Payments</p>
                                </div>
                                <div class="col-4">
                                    <i class="fas fa-shield-alt fa-2x text-success mb-2"></i>
                                    <p class="small mb-0">Secure Platform</p>
                                </div>
                                <div class="col-4">
                                    <i class="fas fa-gift fa-2x text-warning mb-2"></i>
                                    <p class="small mb-0">Rewards Program</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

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

        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling.querySelector('i');
            
            if(field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            let strength = 0;
            
            if(password.length >= 8) strength += 25;
            if(password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
            if(password.match(/[0-9]/)) strength += 25;
            if(password.match(/[^a-zA-Z0-9]/)) strength += 25;
            
            strengthBar.style.width = strength + '%';
            
            if(strength <= 25) {
                strengthBar.className = 'progress-bar bg-danger';
            } else if(strength <= 50) {
                strengthBar.className = 'progress-bar bg-warning';
            } else if(strength <= 75) {
                strengthBar.className = 'progress-bar bg-info';
            } else {
                strengthBar.className = 'progress-bar bg-success';
            }
        });

        // Wallet connection
        document.getElementById('connectWalletBtn').addEventListener('click', async function() {
            try {
                const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                if(accounts.length > 0) {
                    document.getElementById('wallet_address_display').value = accounts[0];
                    document.getElementById('wallet_address').value = accounts[0];
                    this.innerHTML = '<i class="fas fa-check"></i> Connected';
                    this.classList.remove('btn-outline-primary');
                    this.classList.add('btn-success');
                }
            } catch(error) {
                console.error('Wallet connection failed:', error);
                showNotification('Failed to connect wallet. Please try again.', 'error');
            }
        });

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if(password !== confirmPassword) {
                e.preventDefault();
                showNotification('Passwords do not match.', 'error');
                return false;
            }
            
            if(password.length < 8) {
                e.preventDefault();
                showNotification('Password must be at least 8 characters long.', 'error');
                return false;
            }
        });

        // Real-time username validation
        document.getElementById('username').addEventListener('blur', function() {
            const username = this.value;
            if(username.length >= 3) {
                // Add AJAX call to check username availability
                // For now, just show a loading indicator
                this.classList.add('is-valid');
            }
        });
    </script>
</body>
</html>
