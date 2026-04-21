# Decentrazie E-Commerce Platform

A complete decentralized e-commerce web application with cryptocurrency payments, multi-currency support, and advanced features built with PHP, MySQL, Bootstrap, and Solidity smart contracts.

## Features

### Core Features (30+ Features Implemented)

1. **User Management**
   - User registration and login
   - Wallet connection (MetaMask, WalletConnect)
   - KYC verification system
   - User profiles and dashboards
   - Two-factor authentication
   - Social login integration

2. **Product Management**
   - Product catalog with categories
   - Product variations and attributes
   - Inventory management
   - Product images and galleries
   - Featured products system
   - Bulk product operations

3. **Shopping Cart & Checkout**
   - Advanced shopping cart
   - Multi-step checkout process
   - Multiple shipping options
   - Tax calculation
   - Coupon and discount system
   - Guest checkout support

4. **Payment Systems**
   - Ethereum payments (Web3.js)
   - Bitcoin payments
   - Credit/Debit cards (Stripe)
   - PayPal integration
   - Bank transfers
   - Multi-currency support (50+ currencies)

5. **Order Management**
   - Order tracking system
   - Order status updates
   - Shipping integration
   - Return and refund management
   - Order history
   - Invoice generation

6. **Reviews & Ratings**
   - Product review system
   - Star ratings
   - Verified purchase badges
   - Review moderation
   - Q&A system
   - User feedback

7. **Advanced Features**
   - Real-time search with filters
   - Wishlist functionality
   - Affiliate program
   - Newsletter system
   - Multi-language support
   - SEO optimization
   - Analytics and reporting
   - Mobile responsive design
   - Progressive Web App (PWA)
   - API integration
   - Blockchain integration
   - Smart contract escrow
   - Dispute resolution
   - Fraud detection
   - Security features

8. **Admin Panel**
   - Complete admin dashboard
   - Product management
   - Order management
   - Customer management
   - Analytics and reports
   - System settings
   - User permissions
   - Content management

## Technology Stack

### Backend
- **PHP 8.0+** - Core backend language
- **MySQL 8.0** - Database management
- **Solidity** - Smart contracts for Ethereum
- **Web3.js** - Ethereum integration
- **RESTful APIs** - API endpoints

### Frontend
- **Bootstrap 5** - CSS framework
- **JavaScript ES6+** - Frontend functionality
- **Font Awesome 6** - Icons
- **AOS (Animate On Scroll)** - Animations
- **Chart.js** - Data visualization

### Payment & Security
- **Stripe** - Credit card processing
- **PayPal** - Payment gateway
- **MetaMask** - Ethereum wallet
- **JWT** - Authentication tokens
- **SSL/TLS** - Secure connections

## Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache or Nginx web server
- Composer (for PHP dependencies)
- Node.js (for development tools)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone https://github.com/your-username/decentra-ecommerce.git
   cd decentra-ecommerce
   ```

2. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Database setup**
   ```bash
   # Create database
   mysql -u root -p
   CREATE DATABASE decentra_ecommerce;
   
   # Import database schema
   mysql -u root -p decentra_ecommerce < database.sql
   ```

4. **Configuration**
   ```bash
   cp config.example.php config.php
   # Edit config.php with your database credentials and API keys
   ```

5. **Set up smart contracts**
   ```bash
   cd contracts
   # Compile and deploy contracts
   truffle compile
   truffle migrate --network development
   ```

6. **Configure web server**
   - Point your web server document root to the project directory
   - Enable mod_rewrite for Apache
   - Configure SSL certificate

7. **Set permissions**
   ```bash
   chmod 755 -R .
   chmod 777 uploads/ logs/
   ```

## Configuration

### Database Configuration
Update `config.php` with your database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'decentra_ecommerce');
```

### Payment Gateway Configuration
Add your API keys in `config.php`:
```php
define('STRIPE_API_KEY', 'sk_test_...');
define('PAYPAL_CLIENT_ID', 'your_paypal_client_id');
define('PAYPAL_SECRET', 'your_paypal_secret');
```

### Ethereum Configuration
Configure blockchain settings:
```php
define('ETHEREUM_RPC_URL', 'http://localhost:8545');
define('CONTRACT_ADDRESS', '0x...');
define('NETWORK_ID', 1); // Mainnet
```

## Smart Contracts

The platform includes Solidity smart contracts for:

- **EcommerceContract.sol** - Main contract for order management
- **Escrow functionality** - Secure payment holding
- **Dispute resolution** - Automated dispute handling
- **Token integration** - ERC-20 token support

### Contract Deployment
```bash
cd contracts
truffle compile
truffle migrate --network mainnet
```

## API Documentation

### Authentication
```php
// Login endpoint
POST /api/login.php
{
    "email": "user@example.com",
    "password": "password"
}

// Response
{
    "success": true,
    "token": "jwt_token",
    "user": {...}
}
```

### Products
```php
// Get products
GET /api/products.php?category=electronics&limit=10

// Add product (admin)
POST /api/products.php
{
    "name": "Product Name",
    "price": 99.99,
    "category_id": 1
}
```

### Orders
```php
// Create order
POST /api/orders.php
{
    "items": [...],
    "shipping_address": {...},
    "payment_method": "ethereum"
}
```

## Security Features

- **Input sanitization** - All user inputs are sanitized
- **SQL injection prevention** - Prepared statements used
- **XSS protection** - Content Security Policy implemented
- **CSRF protection** - Tokens for form submissions
- **Rate limiting** - API request throttling
- **Data encryption** - Sensitive data encrypted
- **Audit logging** - All actions logged
- **Fraud detection** - Suspicious activity monitoring

## Performance Optimization

- **Database indexing** - Optimized queries
- **Caching** - Redis/Memcached support
- **CDN integration** - Static asset delivery
- **Image optimization** - WebP format support
- **Lazy loading** - On-demand content loading
- **Minification** - CSS/JS compression
- **Gzip compression** - Response compression

## Mobile App

The platform includes a Progressive Web App (PWA) with:

- **Service workers** - Offline functionality
- **Web app manifest** - App-like experience
- **Push notifications** - Real-time updates
- **Responsive design** - Mobile-optimized UI

## Testing

### Unit Tests
```bash
# Run PHP unit tests
./vendor/bin/phpunit tests/

# Run JavaScript tests
npm test
```

### Integration Tests
```bash
# Run API tests
./vendor/bin/phpunit tests/api/

# Run database tests
./vendor/bin/phpunit tests/database/
```

## Deployment

### Production Deployment
1. **Environment setup**
   ```bash
   export NODE_ENV=production
   export APP_ENV=production
   ```

2. **Build assets**
   ```bash
   npm run build
   ```

3. **Deploy to server**
   ```bash
   rsync -avz --exclude='.git' . user@server:/var/www/html/
   ```

4. **Database migrations**
   ```bash
   php migrations/migrate.php
   ```

### Docker Deployment
```bash
docker-compose up -d
```

## Monitoring & Analytics

- **Google Analytics** - User behavior tracking
- **Error logging** - Comprehensive error tracking
- **Performance monitoring** - Page load times
- **Uptime monitoring** - Service availability
- **Database monitoring** - Query performance

## Support & Documentation

- **Documentation** - Complete API and user guides
- **Video tutorials** - Step-by-step guides
- **Community forum** - User support
- **Issue tracker** - Bug reporting
- **Wiki** - Knowledge base

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests
5. Submit a pull request

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Changelog

### Version 1.0.0 (2024-01-01)
- Initial release
- Core e-commerce functionality
- Cryptocurrency payments
- Admin panel
- Mobile responsive design

### Version 1.1.0 (2024-02-01)
- Enhanced security features
- Performance optimizations
- Additional payment gateways
- Advanced analytics

## Contact

- **Email**: support@decentrazie.com
- **Website**: https://decentrazie.com
- **GitHub**: https://github.com/decentrazie/ecommerce
- **Twitter**: @decentrazie

## Acknowledgments

- Bootstrap team for the CSS framework
- Web3.js team for Ethereum integration
- Stripe and PayPal for payment APIs
- OpenZeppelin for smart contract libraries
- The PHP and MySQL communities

---

**Built with â¤ï¸ for the decentralized web**
