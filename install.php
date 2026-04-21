<?php
// Naason-Store Installation Guide
echo "<!DOCTYPE html>
<html>
<head>
    <title>Naason Store Installation</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
</head>
<body>
    <div class='container mt-5'>
        <div class='row justify-content-center'>
            <div class='col-md-8'>
                <div class='card'>
                    <div class='card-header bg-primary text-white'>
                        <h2 class='mb-0'><i class='fas fa-cube me-2'></i>Naason Store Installation</h2>
                    </div>
                    <div class='card-body'>
                        <h3>Welcome to Naason Store!</h3>
                        <p class='text-muted'>Your trusted e-commerce platform with NGN support and cryptocurrency payments.</p>
                        
                        <div class='alert alert-info'>
                            <h5><i class='fas fa-info-circle me-2'></i>What is Included:</h5>
                            <ul>
                                <li>NGN Nigerian Naira currency support</li>
                                <li>Multi-currency support (50+ currencies)</li>
                                <li>Ethereum and Bitcoin payments</li>
                                <li>Complete admin panel</li>
                                <li>Shopping cart and checkout system</li>
                                <li>User management and authentication</li>
                                <li>Product catalog with reviews</li>
                                <li>Mobile responsive design</li>
                                <li>Security features</li>
                            </ul>
                        </div>
                        
                        <h4><i class='fas fa-database me-2'></i>Database Setup</h4>
                        <div class='alert alert-warning'>
                            <strong>Important:</strong> You need to set up the database manually. Here is how:
                        </div>
                        
                        <div class='card bg-light'>
                            <div class='card-body'>
                                <h5>Step 1: Create Database</h5>
                                <pre><code>CREATE DATABASE naason_store;
USE naason_store;</code></pre>
                                
                                <h5>Step 2: Import Tables</h5>
                                <p>Import the database.sql file using phpMyAdmin or command line:</p>
                                <pre><code>mysql -u root -p naason_store < database.sql</code></pre>
                                
                                <h5>Step 3: Update Configuration</h5>
                                <p>Edit config.php with your database credentials:</p>
                                <pre><code>define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'naason_store');</code></pre>
                            </div>
                        </div>
                        
                        <h4><i class='fas fa-cog me-2'></i>Configuration</h4>
                        <div class='list-group'>
                            <div class='list-group-item'>
                                <h6>Site Configuration</h6>
                                <p>Update these settings in config.php:</p>
                                <ul>
                                    <li>SITE_URL - Your store URL</li>
                                    <li>SITE_NAME - Already set to Naason-Store</li>
                                    <li>ADMIN_EMAIL - Admin email address</li>
                                </ul>
                            </div>
                            
                            <div class='list-group-item'>
                                <h6>Payment Gateway Setup</h6>
                                <p>Add your API keys in config.php:</p>
                                <ul>
                                    <li>STRIPE_API_KEY - Stripe secret key</li>
                                    <li>PAYPAL_CLIENT_ID - PayPal client ID</li>
                                    <li>PAYPAL_SECRET - PayPal secret</li>
                                </ul>
                            </div>
                            
                            <div class='list-group-item'>
                                <h6>Security Settings</h6>
                                <p>Update these security values:</p>
                                <ul>
                                    <li>JWT_SECRET - Random secret string</li>
                                    <li>ENCRYPTION_KEY - 32-character key</li>
                                    <li>PRIVATE_KEY - Ethereum private key (if using crypto)</li>
                                </ul>
                            </div>
                        </div>
                        
                        <h4><i class='fas fa-server me-2'></i>Web Server Setup</h4>
                        <div class='alert alert-success'>
                            <h5>Apache Setup</h5>
                            <ul>
                                <li>Ensure mod_rewrite is enabled</li>
                                <li>The .htaccess file is already included</li>
                                <li>Set document root to the project directory</li>
                            </ul>
                        </div>
                        
                        <div class='alert alert-info'>
                            <h5>XAMPP/WAMP Setup</h5>
                            <ul>
                                <li>Place the project in htdocs (XAMPP) or www (WAMP)</li>
                                <li>Access via: http://localhost/naason-store</li>
                                <li>Make sure Apache and MySQL are running</li>
                            </ul>
                        </div>
                        
                        <h4><i class='fas fa-user me-2'></i>Default Accounts</h4>
                        <div class='row'>
                            <div class='col-md-6'>
                                <div class='card'>
                                    <div class='card-header'>
                                        <h6>Admin Account</h6>
                                    </div>
                                    <div class='card-body'>
                                        <p><strong>Username:</strong> admin</p>
                                        <p><strong>Password:</strong> admin123</p>
                                        <p><strong>Email:</strong> admin@naason-store.com</p>
                                        <a href='admin/login.php' class='btn btn-primary btn-sm'>Admin Login</a>
                                    </div>
                                </div>
                            </div>
                            <div class='col-md-6'>
                                <div class='card'>
                                    <div class='card-header'>
                                        <h6>Test User</h6>
                                    </div>
                                    <div class='card-body'>
                                        <p><strong>Email:</strong> user@example.com</p>
                                        <p><strong>Password:</strong> user123</p>
                                        <p><strong>Username:</strong> testuser</p>
                                        <a href='login.php' class='btn btn-success btn-sm'>User Login</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <h4><i class='fas fa-rocket me-2'></i>Ready to Launch!</h4>
                        <div class='alert alert-success'>
                            <h5>Installation Complete Checklist:</h5>
                            <div class='form-check'>
                                <input class='form-check-input' type='checkbox' id='check1'>
                                <label class='form-check-label' for='check1'>
                                    Database created and tables imported
                                </label>
                            </div>
                            <div class='form-check'>
                                <input class='form-check-input' type='checkbox' id='check2'>
                                <label class='form-check-label' for='check2'>
                                    config.php updated with database credentials
                                </label>
                            </div>
                            <div class='form-check'>
                                <input class='form-check-input' type='checkbox' id='check3'>
                                <label class='form-check-label' for='check3'>
                                    Payment API keys configured (optional)
                                </label>
                            </div>
                            <div class='form-check'>
                                <input class='form-check-input' type='checkbox' id='check4'>
                                <label class='form-check-label' for='check4'>
                                    Web server configured
                                </label>
                            </div>
                            <div class='form-check'>
                                <input class='form-check-input' type='checkbox' id='check5'>
                                <label class='form-check-label' for='check5'>
                                    File permissions set correctly
                                </label>
                            </div>
                        </div>
                        
                        <div class='text-center mt-4'>
                            <a href='index.php' class='btn btn-success btn-lg'>
                                <i class='fas fa-shopping-cart me-2'></i>Go to Naason Store
                            </a>
                            <a href='admin/login.php' class='btn btn-primary btn-lg ms-2'>
                                <i class='fas fa-cog me-2'></i>Admin Panel
                            </a>
                        </div>
                        
                        <div class='mt-4'>
                            <h5><i class='fas fa-question-circle me-2'></i>Need Help?</h5>
                            <div class='accordion' id='helpAccordion'>
                                <div class='accordion-item'>
                                    <h2 class='accordion-header'>
                                        <button class='accordion-button collapsed' type='button' data-bs-toggle='collapse' data-bs-target='#collapse1'>
                                            How to enable NGN currency?
                                        </button>
                                    </h2>
                                    <div id='collapse1' class='accordion-collapse collapse' data-bs-parent='#helpAccordion'>
                                        <div class='accordion-body'>
                                            NGN (Nigerian Naira) is already enabled in the system. The symbol is used and exchange rates are pre-configured. You can update rates in the currency_rates table.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class='accordion-item'>
                                    <h2 class='accordion-header'>
                                        <button class='accordion-button collapsed' type='button' data-bs-toggle='collapse' data-bs-target='#collapse2'>
                                            How to set up cryptocurrency payments?
                                        </button>
                                    </h2>
                                    <div id='collapse2' class='accordion-collapse collapse' data-bs-parent='#helpAccordion'>
                                        <div class='accordion-body'>
                                            1. Install MetaMask browser extension<br>
                                            2. Update ETHEREUM_RPC_URL in config.php<br>
                                            3. Deploy the smart contracts from the contracts folder<br>
                                            4. Update CONTRACT_ADDRESS with your deployed contract
                                        </div>
                                    </div>
                                </div>
                                
                                <div class='accordion-item'>
                                    <h2 class='accordion-header'>
                                        <button class='accordion-button collapsed' type='button' data-bs-toggle='collapse' data-bs-target='#collapse3'>
                                            Common installation issues
                                        </button>
                                    </h2>
                                    <div id='collapse3' class='accordion-collapse collapse' data-bs-parent='#helpAccordion'>
                                        <div class='accordion-body'>
                                            <strong>Database connection failed:</strong> Check MySQL is running and credentials are correct.<br>
                                            <strong>404 errors:</strong> Ensure mod_rewrite is enabled and .htaccess is working.<br>
                                            <strong>Permission denied:</strong> Set folder permissions to 755 and files to 644.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>
</body>
</html>";
?>
