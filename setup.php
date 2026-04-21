<?php
// Naason-Store Database Setup Script
// This script will set up the database and initial data

require_once 'config.php';
require_once 'includes/database.php';

echo "<h1>Naason-Store Setup</h1>";
echo "<p>Setting up your Naason-Store e-commerce platform...</p>";

// Step 1: Create database and tables
echo "<h2>Step 1: Creating Database Tables</h2>";

try {
    $conn = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $conn->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    echo "<p>â£ Database '" . DB_NAME . "' created successfully</p>";
    
    // Switch to the database
    $conn->exec("USE " . DB_NAME);
    
    // Read and execute SQL file
    $sql_file = __DIR__ . '/database.sql';
    if(file_exists($sql_file)) {
        $sql = file_get_contents($sql_file);
        
        // Split SQL into individual statements
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach($statements as $statement) {
            if(!empty($statement)) {
                try {
                    $conn->exec($statement);
                } catch(PDOException $e) {
                    echo "<p>â  Warning: " . $e->getMessage() . "</p>";
                }
            }
        }
        echo "<p>â£ Database tables created successfully</p>";
    }
    
} catch(PDOException $e) {
    echo "<p>â  Database setup failed: " . $e->getMessage() . "</p>";
    exit;
}

// Step 2: Create admin user
echo "<h2>Step 2: Creating Admin User</h2>";

try {
    $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if admin user already exists
    $stmt = $conn->prepare("SELECT id FROM admin_users WHERE username = 'admin'");
    $stmt->execute();
    
    if($stmt->rowCount() === 0) {
        // Create admin user
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admin_users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@naason-store.com', $password_hash, 'Administrator', 'super_admin']);
        echo "<p>â£ Admin user created (Username: admin, Password: admin123)</p>";
    } else {
        echo "<p>â  Admin user already exists</p>";
    }
    
} catch(PDOException $e) {
    echo "<p>â  Admin user creation failed: " . $e->getMessage() . "</p>";
}

// Step 3: Create sample products
echo "<h2>Step 3: Creating Sample Products</h2>";

try {
    $sample_products = [
        [
            'name' => 'Premium Smartphone',
            'slug' => 'premium-smartphone',
            'description' => 'Latest smartphone with advanced features and high-quality camera',
            'short_description' => 'Premium smartphone with excellent performance',
            'sku' => 'PHONE001',
            'category_id' => 1,
            'brand' => 'TechBrand',
            'price_usd' => 699.99,
            'price_eth' => 0.21,
            'weight' => 0.18,
            'dimensions' => '15.5 x 7.5 x 0.8 cm',
            'stock_quantity' => 50,
            'is_featured' => 1,
            'is_active' => 1
        ],
        [
            'name' => 'Wireless Headphones',
            'slug' => 'wireless-headphones',
            'description' => 'High-quality wireless headphones with noise cancellation',
            'short_description' => 'Premium wireless audio experience',
            'sku' => 'AUDIO001',
            'category_id' => 1,
            'brand' => 'SoundTech',
            'price_usd' => 199.99,
            'price_eth' => 0.06,
            'weight' => 0.25,
            'dimensions' => '18 x 15 x 8 cm',
            'stock_quantity' => 30,
            'is_featured' => 1,
            'is_active' => 1
        ],
        [
            'name' => 'Designer T-Shirt',
            'slug' => 'designer-tshirt',
            'description' => 'Comfortable and stylish designer t-shirt made from premium cotton',
            'short_description' => 'Fashionable designer t-shirt',
            'sku' => 'FASH001',
            'category_id' => 2,
            'brand' => 'StyleWear',
            'price_usd' => 39.99,
            'price_eth' => 0.012,
            'weight' => 0.15,
            'dimensions' => '30 x 25 x 2 cm',
            'stock_quantity' => 100,
            'is_featured' => 0,
            'is_active' => 1
        ],
        [
            'name' => 'Smart Watch',
            'slug' => 'smart-watch',
            'description' => 'Advanced smartwatch with health monitoring and fitness tracking',
            'short_description' => 'Feature-rich smartwatch for active lifestyle',
            'sku' => 'WATCH001',
            'category_id' => 1,
            'brand' => 'FitTech',
            'price_usd' => 299.99,
            'price_eth' => 0.09,
            'weight' => 0.05,
            'dimensions' => '4.4 x 3.8 x 1.2 cm',
            'stock_quantity' => 25,
            'is_featured' => 1,
            'is_active' => 1
        ],
        [
            'name' => 'Running Shoes',
            'slug' => 'running-shoes',
            'description' => 'Professional running shoes with advanced cushioning technology',
            'short_description' => 'High-performance athletic footwear',
            'sku' => 'SPORTS001',
            'category_id' => 4,
            'brand' => 'SpeedRun',
            'price_usd' => 129.99,
            'price_eth' => 0.039,
            'weight' => 0.28,
            'dimensions' => '28 x 20 x 10 cm',
            'stock_quantity' => 40,
            'is_featured' => 0,
            'is_active' => 1
        ]
    ];
    
    foreach($sample_products as $product) {
        $stmt = $conn->prepare("SELECT id FROM products WHERE sku = ?");
        $stmt->execute([$product['sku']]);
        
        if($stmt->rowCount() === 0) {
            $stmt = $conn->prepare("INSERT INTO products (name, slug, description, short_description, sku, category_id, brand, price_usd, price_eth, weight, dimensions, stock_quantity, is_featured, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $product['name'], $product['slug'], $product['description'], $product['short_description'],
                $product['sku'], $product['category_id'], $product['brand'], $product['price_usd'],
                $product['price_eth'], $product['weight'], $product['dimensions'], $product['stock_quantity'],
                $product['is_featured'], $product['is_active']
            ]);
            echo "<p>â£ Sample product '{$product['name']}' added</p>";
        }
    }
    
} catch(PDOException $e) {
    echo "<p>â  Sample products creation failed: " . $e->getMessage() . "</p>";
}

// Step 4: Create sample user
echo "<h2>Step 4: Creating Sample User</h2>";

try {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = 'user@example.com'");
    $stmt->execute();
    
    if($stmt->rowCount() === 0) {
        $password_hash = password_hash('user123', PASSWORD_DEFAULT);
        $referral_code = strtoupper(substr(md5(uniqid()), 0, 8));
        
        $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, referral_code) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['testuser', 'user@example.com', $password_hash, 'Test', 'User', $referral_code]);
        echo "<p>â£ Sample user created (Email: user@example.com, Password: user123)</p>";
    } else {
        echo "<p>â  Sample user already exists</p>";
    }
    
} catch(PDOException $e) {
    echo "<p>â  Sample user creation failed: " . $e->getMessage() . "</p>";
}

// Step 5: Create .htaccess file for URL rewriting
echo "<h2>Step 5: Creating .htaccess file</h2>";

$htaccess_content = "
# Naason-Store .htaccess file
# Enable URL rewriting
RewriteEngine On

# Redirect to HTTPS (uncomment in production)
# RewriteCond %{HTTPS} off
# RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Block access to sensitive files
<Files \"config.php\">
    Order allow,deny
    Deny from all
</Files>

<Files \"*.sql\">
    Order allow,deny
    Deny from all
</Files>

# URL rewriting for clean URLs
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d

# Product URLs
RewriteRule ^product/([a-zA-Z0-9-]+)/?$ product.php?slug=$1 [L,QSA]
RewriteRule ^category/([a-zA-Z0-9-]+)/?$ products.php?category=$1 [L,QSA]

# User URLs
RewriteRule ^user/([a-zA-Z0-9]+)/?$ profile.php?username=$1 [L,QSA]

# Admin URLs
RewriteRule ^admin/?$ admin/index.php [L,QSA]
RewriteRule ^admin/([a-zA-Z0-9-]+)/?$ admin/$1.php [L,QSA]

# API URLs
RewriteRule ^api/([a-zA-Z0-9-]+)/?$ api/$1.php [L,QSA]

# Error pages
ErrorDocument 404 /404.php
ErrorDocument 500 /500.php

# Security headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection \"1; mode=block\"
    Header always set Referrer-Policy \"strict-origin-when-cross-origin\"
    Header always set Content-Security-Policy \"default-src 'self' 'unsafe-inline' 'unsafe-eval' https: data:;\"
</IfModule>

# Gzip compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>

# Cache control
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg \"access plus 1 month\"
    ExpiresByType image/jpeg \"access plus 1 month\"
    ExpiresByType image/gif \"access plus 1 month\"
    ExpiresByType image/png \"access plus 1 month\"
    ExpiresByType text/css \"access plus 1 month\"
    ExpiresByType application/pdf \"access plus 1 month\"
    ExpiresByType text/javascript \"access plus 1 month\"
    ExpiresByType application/javascript \"access plus 1 month\"
    ExpiresByType application/x-shockwave-flash \"access plus 1 month\"
    ExpiresByType image/x-icon \"access plus 1 year\"
    ExpiresDefault \"access plus 2 days\"
</IfModule>
";

if(file_put_contents(__DIR__ . '/.htaccess', $htaccess_content)) {
    echo "<p>â£ .htaccess file created successfully</p>";
} else {
    echo "<p>â  Failed to create .htaccess file</p>";
}

// Step 6: Create required directories
echo "<h2>Step 6: Creating Required Directories</h2>";

$directories = [
    'uploads',
    'uploads/products',
    'uploads/users',
    'uploads/temp',
    'logs',
    'cache',
    'api'
];

foreach($directories as $dir) {
    if(!is_dir(__DIR__ . '/' . $dir)) {
        if(mkdir(__DIR__ . '/' . $dir, 0755, true)) {
            echo "<p>â£ Directory '$dir' created</p>";
        } else {
            echo "<p>â  Failed to create directory '$dir'</p>";
        }
    } else {
        echo "<p>â  Directory '$dir' already exists</p>";
    }
}

// Setup complete
echo "<h2>â  Naason-Store Setup Complete!</h2>";
echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px; margin: 20px 0;'>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li><strong>Update your configuration:</strong> Edit config.php with your actual database credentials and API keys</li>";
echo "<li><strong>Access your store:</strong> <a href='index.php'>Visit Naason-Store</a></li>";
echo "<li><strong>Admin Panel:</strong> <a href='admin/login.php'>Admin Login</a> (Username: admin, Password: admin123)</li>";
echo "<li><strong>Test User:</strong> <a href='login.php'>User Login</a> (Email: user@example.com, Password: user123)</li>";
echo "<li><strong>Configure payments:</strong> Add your Stripe and PayPal API keys in config.php</li>";
echo "<li><strong>Deploy smart contracts:</strong> If using cryptocurrency features, deploy the Solidity contracts</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 20px; border-radius: 5px; margin: 20px 0;'>";
echo "<h3>â  Important Security Notes:</h3>";
echo "<ul>";
echo "<li>Change the default admin password immediately</li>";
echo "<li>Update all API keys and secrets in config.php</li>";
echo "<li>Enable HTTPS in production</li>";
echo "<li>Set proper file permissions (755 for directories, 644 for files)</li>";
echo "<li>Regularly update the software and dependencies</li>";
echo "</ul>";
echo "</div>";

echo "<p><strong>Currency Support:</strong> NGN (Nigerian Naira) has been added with the symbol â¦ and current exchange rates.</p>";
echo "<p><strong>Project Name:</strong> The platform has been renamed to 'Naason-Store'.</p>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='index.php' class='btn btn-primary btn-lg'>Go to Naason-Store</a>";
echo "</div>";
?>
