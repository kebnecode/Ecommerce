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

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if(empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } elseif(!validateEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Attempt login
        $user = loginUser($email, $password);
        
        if($user) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['wallet_address'] = $user['wallet_address'];
            
            // Set remember me cookie if checked
            if($remember) {
                $token = generateToken();
                setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
                // Store token in database for future auto-login
            }
            
            // Log activity
            logActivity($user['id'], 'login', ['ip' => $_SERVER['REMOTE_ADDR']]);
            
            // Redirect to intended page or dashboard
            $redirect = $_GET['redirect'] ?? 'dashboard.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

// Handle wallet login
if(isset($_POST['wallet_login'])) {
    $wallet_address = sanitizeInput($_POST['wallet_address'] ?? '');
    
    if(empty($wallet_address)) {
        $error = 'Please connect your wallet first.';
    } else {
        // Find user by wallet address
        $conn = connectDB();
        $stmt = $conn->prepare("SELECT * FROM users WHERE wallet_address = ? AND is_active = 1");
        $stmt->execute([$wallet_address]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($user) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['wallet_address'] = $user['wallet_address'];
            
            // Log activity
            logActivity($user['id'], 'wallet_login', ['wallet' => $wallet_address]);
            
            header('Location: dashboard.php');
            exit;
        } else {
            // Wallet not found, redirect to register with wallet
            $_SESSION['temp_wallet'] = $wallet_address;
            header('Location: register.php?wallet=1');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    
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
                <a class="nav-link" href="register.php">
                    <i class="fas fa-user-plus"></i> Register
                </a>
            </div>
        </div>
    </nav>

    <!-- Login Section -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-7">
                    <div class="card auth-card shadow-lg" data-aos="fade-up">
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <i class="fas fa-cube fa-3x text-primary mb-3"></i>
                                <h2>Welcome Back</h2>
                                <p class="text-muted">Login to your account</p>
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

                            <!-- Traditional Login Form -->
                            <form method="POST" id="loginForm">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                            <i class="fas fa-eye" id="passwordToggle"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">
                                        Remember me
                                    </label>
                                </div>

                                <div class="d-grid mb-3">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login
                                    </button>
                                </div>
                            </form>

                            <!-- Wallet Login -->
                            <div class="divider">
                                <span>OR</span>
                            </div>

                            <div class="d-grid mb-3">
                                <button class="btn btn-outline-primary btn-lg" id="walletLoginBtn">
                                    <i class="fab fa-ethereum me-2"></i>Connect with Wallet
                                </button>
                            </div>

                            <div class="d-grid mb-4">
                                <button class="btn btn-outline-secondary btn-lg" id="metamaskBtn">
                                    <i class="fas fa-wallet me-2"></i>MetaMask
                                </button>
                            </div>

                            <!-- Hidden wallet form -->
                            <form method="POST" id="walletLoginForm" style="display: none;">
                                <input type="hidden" name="wallet_address" id="walletAddress">
                                <input type="hidden" name="wallet_login" value="1">
                            </form>

                            <!-- Additional Links -->
                            <div class="text-center">
                                <p class="mb-2">
                                    <a href="forgot-password.php" class="text-decoration-none">
                                        <i class="fas fa-key me-1"></i>Forgot Password?
                                    </a>
                                </p>
                                <p class="mb-0">
                                    Don't have an account? 
                                    <a href="register.php" class="text-decoration-none fw-bold">
                                        Register here
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Security Info -->
                    <div class="card mt-3" data-aos="fade-up" data-aos-delay="100">
                        <div class="card-body">
                            <h6 class="card-title"><i class="fas fa-shield-alt me-2"></i>Security Features</h6>
                            <ul class="small mb-0">
                                <li>End-to-end encryption</li>
                                <li>Two-factor authentication available</li>
                                <li>Blockchain wallet integration</li>
                                <li>Secure session management</li>
                            </ul>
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
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const passwordToggle = document.getElementById('passwordToggle');
            
            if(passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordToggle.classList.remove('fa-eye');
                passwordToggle.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                passwordToggle.classList.remove('fa-eye-slash');
                passwordToggle.classList.add('fa-eye');
            }
        }

        // Wallet login handlers
        document.getElementById('walletLoginBtn').addEventListener('click', async function() {
            try {
                const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                if(accounts.length > 0) {
                    document.getElementById('walletAddress').value = accounts[0];
                    document.getElementById('walletLoginForm').submit();
                }
            } catch(error) {
                console.error('Wallet connection failed:', error);
                showNotification('Failed to connect wallet. Please try again.', 'error');
            }
        });

        document.getElementById('metamaskBtn').addEventListener('click', async function() {
            if(typeof window.ethereum !== 'undefined') {
                try {
                    const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                    if(accounts.length > 0) {
                        document.getElementById('walletAddress').value = accounts[0];
                        document.getElementById('walletLoginForm').submit();
                    }
                } catch(error) {
                    console.error('MetaMask connection failed:', error);
                    showNotification('MetaMask connection failed. Please try again.', 'error');
                }
            } else {
                showNotification('MetaMask is not installed. Please install MetaMask extension.', 'error');
            }
        });

        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if(!email || !password) {
                e.preventDefault();
                showNotification('Please fill in all fields.', 'error');
                return false;
            }
        });
    </script>
</body>
</html>
