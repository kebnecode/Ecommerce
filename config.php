<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'decentra_ecommerce');

// Ethereum Configuration
define('ETHEREUM_RPC_URL', 'http://localhost:8545');
define('CONTRACT_ADDRESS', '0x1234567890123456789012345678901234567890');
define('PRIVATE_KEY', 'your_private_key_here');

// Payment Gateway Configuration
define('STRIPE_API_KEY', 'sk_test_...');
define('PAYPAL_CLIENT_ID', 'your_paypal_client_id');
define('PAYPAL_SECRET', 'your_paypal_secret');

// Site Configuration
define('SITE_URL', 'http://localhost/naason-store');
define('SITE_NAME', 'Naason-Store');
define('ADMIN_EMAIL', 'admin@naason-store.com');

// Security
define('JWT_SECRET', 'your_jwt_secret_key_here');
define('ENCRYPTION_KEY', 'your_32_character_encryption_key');

// Session Configuration (will be set in files that actually use sessions)
// Note: These settings should be called before session_start() in individual files

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');

// Currency Rates API
define('CURRENCY_API_URL', 'https://api.exchangerate-api.com/v4/latest/USD');

// Supported Currencies (including NGN)
define('SUPPORTED_CURRENCIES', serialize([
    'USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY', 'INR', 'NGN',
    'ETH', 'BTC'
]));

// NGN Configuration
define('NGN_SYMBOL', 'â¦');
define('NGN_ENABLED', true);

// Blockchain Network
define('NETWORK_ID', 1); // 1 = Mainnet, 3 = Ropsten, 5 = Goerli
define('GAS_LIMIT', 21000);
define('GAS_PRICE', '20000000000'); // 20 Gwei

// Features Toggle
define('ENABLE_CRYPTO_PAYMENTS', true);
define('ENABLE_FIAT_PAYMENTS', true);
define('ENABLE_MULTI_CURRENCY', true);
define('ENABLE_REVIEWS', true);
define('ENABLE_WISHLIST', true);
define('ENABLE_AFFILIATE', true);
?>
