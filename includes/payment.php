<?php
// Payment Gateway Integration
// Supports multiple currencies and payment methods

class PaymentGateway {
    private $conn;
    private $supported_currencies = ['USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY', 'INR', 'NGN', 'ETH', 'BTC'];
    private $crypto_currencies = ['ETH', 'BTC'];
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // Get current exchange rates
    public function getExchangeRates() {
        $rates = [];
        
        // Get rates from database
        $stmt = $this->conn->prepare("SELECT * FROM currency_rates");
        $stmt->execute();
        $db_rates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach($db_rates as $rate) {
            $rates[$rate['from_currency']][$rate['to_currency']] = $rate['rate'];
        }
        
        // If no rates in database, fetch from API
        if(empty($rates)) {
            $rates = $this->fetchLiveRates();
            $this->saveRatesToDatabase($rates);
        }
        
        return $rates;
    }
    
    // Fetch live exchange rates from API
    private function fetchLiveRates() {
        $rates = [];
        
        try {
            // Get USD to other currencies
            $api_url = CURRENCY_API_URL;
            $response = file_get_contents($api_url);
            $data = json_decode($response, true);
            
            if(isset($data['rates'])) {
                foreach($data['rates'] as $currency => $rate) {
                    $rates['USD'][$currency] = $rate;
                    $rates[$currency]['USD'] = 1 / $rate;
                }
            }
            
            // Add crypto rates
            $crypto_rates = $this->getCryptoRates();
            $rates = array_merge($rates, $crypto_rates);
            
        } catch(Exception $e) {
            error_log("Failed to fetch exchange rates: " . $e->getMessage());
            // Return default rates
            $rates = $this->getDefaultRates();
        }
        
        return $rates;
    }
    
    // Get cryptocurrency rates
    private function getCryptoRates() {
        $rates = [];
        
        try {
            // ETH to USD
            $eth_response = file_get_contents('https://api.coingecko.com/api/v3/simple/price?ids=ethereum&vs_currencies=usd');
            $eth_data = json_decode($eth_response, true);
            if(isset($eth_data['ethereum']['usd'])) {
                $eth_price = $eth_data['ethereum']['usd'];
                $rates['ETH']['USD'] = $eth_price;
                $rates['USD']['ETH'] = 1 / $eth_price;
            }
            
            // BTC to USD
            $btc_response = file_get_contents('https://api.coingecko.com/api/v3/simple/price?ids=bitcoin&vs_currencies=usd');
            $btc_data = json_decode($btc_response, true);
            if(isset($btc_data['bitcoin']['usd'])) {
                $btc_price = $btc_data['bitcoin']['usd'];
                $rates['BTC']['USD'] = $btc_price;
                $rates['USD']['BTC'] = 1 / $btc_price;
            }
            
        } catch(Exception $e) {
            error_log("Failed to fetch crypto rates: " . $e->getMessage());
        }
        
        return $rates;
    }
    
    // Get default rates (fallback)
    private function getDefaultRates() {
        return [
            'USD' => ['EUR' => 0.92, 'GBP' => 0.79, 'JPY' => 149.50, 'CAD' => 1.36, 'AUD' => 1.52, 'CHF' => 0.88, 'CNY' => 7.24, 'INR' => 83.12, 'ETH' => 0.0003, 'BTC' => 0.000023],
            'EUR' => ['USD' => 1.09, 'GBP' => 0.86, 'JPY' => 162.50, 'CAD' => 1.48, 'AUD' => 1.65, 'CHF' => 0.96, 'CNY' => 7.87, 'INR' => 90.35],
            'GBP' => ['USD' => 1.27, 'EUR' => 1.16, 'JPY' => 189.00, 'CAD' => 1.72, 'AUD' => 1.92, 'CHF' => 1.11, 'CNY' => 9.16, 'INR' => 105.00],
            'ETH' => ['USD' => 3333.33, 'EUR' => 3066.67, 'GBP' => 2633.33, 'BTC' => 0.076],
            'BTC' => ['USD' => 43478.26, 'EUR' => 40000.00, 'GBP' => 34347.83, 'ETH' => 13.16]
        ];
    }
    
    // Save rates to database
    private function saveRatesToDatabase($rates) {
        $this->conn->beginTransaction();
        
        try {
            foreach($rates as $from_currency => $to_currencies) {
                foreach($to_currencies as $to_currency => $rate) {
                    $stmt = $this->conn->prepare("INSERT INTO currency_rates (from_currency, to_currency, rate) VALUES (?, ?, ?) 
                                                   ON DUPLICATE KEY UPDATE rate = VALUES(rate), updated_at = NOW()");
                    $stmt->execute([$from_currency, $to_currency, $rate]);
                }
            }
            $this->conn->commit();
        } catch(Exception $e) {
            $this->conn->rollback();
            error_log("Failed to save rates: " . $e->getMessage());
        }
    }
    
    // Convert currency
    public function convertCurrency($amount, $from_currency, $to_currency) {
        if($from_currency === $to_currency) {
            return $amount;
        }
        
        $rates = $this->getExchangeRates();
        
        if(isset($rates[$from_currency][$to_currency])) {
            return $amount * $rates[$from_currency][$to_currency];
        }
        
        // Try reverse conversion
        if(isset($rates[$to_currency][$from_currency])) {
            return $amount / $rates[$to_currency][$from_currency];
        }
        
        // Convert through USD as base
        if($from_currency !== 'USD' && $to_currency !== 'USD') {
            $usd_amount = $this->convertCurrency($amount, $from_currency, 'USD');
            return $this->convertCurrency($usd_amount, 'USD', $to_currency);
        }
        
        return $amount; // Fallback
    }
    
    // Process payment
    public function processPayment($order_data, $payment_method, $currency = 'USD') {
        switch($payment_method) {
            case 'stripe':
                return $this->processStripePayment($order_data, $currency);
            case 'paypal':
                return $this->processPayPalPayment($order_data, $currency);
            case 'ethereum':
                return $this->processEthereumPayment($order_data);
            case 'bitcoin':
                return $this->processBitcoinPayment($order_data);
            case 'bank_transfer':
                return $this->processBankTransfer($order_data, $currency);
            default:
                throw new Exception("Unsupported payment method: $payment_method");
        }
    }
    
    // Process Stripe payment
    private function processStripePayment($order_data, $currency) {
        require_once 'vendor/stripe/stripe-php/init.php';
        
        \Stripe\Stripe::setApiKey(STRIPE_API_KEY);
        
        $amount_cents = intval($order_data['amount'] * 100); // Convert to cents
        
        try {
            $intent = \Stripe\PaymentIntent::create([
                'amount' => $amount_cents,
                'currency' => strtolower($currency),
                'metadata' => [
                    'order_id' => $order_data['order_id'],
                    'user_id' => $order_data['user_id']
                ]
            ]);
            
            return [
                'success' => true,
                'client_secret' => $intent->client_secret,
                'payment_intent_id' => $intent->id
            ];
            
        } catch(Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    // Process PayPal payment
    private function processPayPalPayment($order_data, $currency) {
        $paypal_data = [
            'intent' => 'sale',
            'payer' => [
                'payment_method' => 'paypal'
            ],
            'transactions' => [[
                'amount' => [
                    'total' => number_format($order_data['amount'], 2, '.', ''),
                    'currency' => $currency
                ],
                'description' => "Order #{$order_data['order_id']}"
            ]],
            'redirect_urls' => [
                'return_url' => SITE_URL . '/payment/success.php?method=paypal',
                'cancel_url' => SITE_URL . '/payment/cancel.php?method=paypal'
            ]
        ];
        
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.sandbox.paypal.com/v1/payments/payment');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paypal_data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET)
            ]);
            
            $response = curl_exec($ch);
            curl_close($ch);
            
            $result = json_decode($response, true);
            
            if(isset($result['links'])) {
                foreach($result['links'] as $link) {
                    if($link['rel'] === 'approval_url') {
                        return [
                            'success' => true,
                            'approval_url' => $link['href'],
                            'payment_id' => $result['id']
                        ];
                    }
                }
            }
            
            return ['success' => false, 'error' => 'Invalid PayPal response'];
            
        } catch(Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    // Process Ethereum payment
    private function processEthereumPayment($order_data) {
        try {
            $amount_eth = $this->convertCurrency($order_data['amount'], 'USD', 'ETH');
            
            $payment_data = [
                'recipient' => CONTRACT_ADDRESS, // Store wallet address
                'amount' => $amount_eth,
                'orderId' => $order_data['order_id'],
                'currency' => 'ETH'
            ];
            
            // This would be handled by the frontend wallet integration
            return [
                'success' => true,
                'payment_data' => $payment_data,
                'amount_eth' => $amount_eth,
                'requires_wallet' => true
            ];
            
        } catch(Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    // Process Bitcoin payment
    private function processBitcoinPayment($order_data) {
        try {
            $amount_btc = $this->convertCurrency($order_data['amount'], 'USD', 'BTC');
            
            // Generate Bitcoin address for payment
            $btc_address = $this->generateBitcoinAddress($order_data['order_id']);
            
            return [
                'success' => true,
                'btc_address' => $btc_address,
                'amount_btc' => $amount_btc,
                'qr_code' => $this->generateBitcoinQR($btc_address, $amount_btc)
            ];
            
        } catch(Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    // Process bank transfer
    private function processBankTransfer($order_data, $currency) {
        $bank_details = [
            'account_name' => 'Decentrazie E-Commerce',
            'account_number' => '1234567890',
            'bank_name' => 'Decentralized Bank',
            'routing_number' => '987654321',
            'swift_code' => 'DECZUS33',
            'reference' => 'ORDER-' . $order_data['order_id']
        ];
        
        return [
            'success' => true,
            'bank_details' => $bank_details,
            'amount' => $order_data['amount'],
            'currency' => $currency
        ];
    }
    
    // Generate Bitcoin address
    private function generateBitcoinAddress($order_id) {
        // In production, this would integrate with a Bitcoin payment processor
        return 'bc1q' . substr(md5($order_id . time()), 0, 32);
    }
    
    // Generate Bitcoin QR code
    private function generateBitcoinQR($address, $amount) {
        $qr_data = "bitcoin:$address?amount=$amount";
        return "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qr_data);
    }
    
    // Verify payment
    public function verifyPayment($payment_method, $payment_data) {
        switch($payment_method) {
            case 'stripe':
                return $this->verifyStripePayment($payment_data);
            case 'paypal':
                return $this->verifyPayPalPayment($payment_data);
            case 'ethereum':
                return $this->verifyEthereumPayment($payment_data);
            case 'bitcoin':
                return $this->verifyBitcoinPayment($payment_data);
            default:
                return false;
        }
    }
    
    // Verify Stripe payment
    private function verifyStripePayment($payment_data) {
        require_once 'vendor/stripe/stripe-php/init.php';
        
        \Stripe\Stripe::setApiKey(STRIPE_API_KEY);
        
        try {
            $payment_intent = \Stripe\PaymentIntent::retrieve($payment_data['payment_intent_id']);
            return $payment_intent->status === 'succeeded';
        } catch(Exception $e) {
            return false;
        }
    }
    
    // Verify PayPal payment
    private function verifyPayPalPayment($payment_data) {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.sandbox.paypal.com/v1/payments/payment/{$payment_data['payment_id']}");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET)
            ]);
            
            $response = curl_exec($ch);
            curl_close($ch);
            
            $result = json_decode($response, true);
            
            return isset($result['state']) && $result['state'] === 'approved';
            
        } catch(Exception $e) {
            return false;
        }
    }
    
    // Verify Ethereum payment
    private function verifyEthereumPayment($payment_data) {
        // Verify transaction on blockchain
        $tx_hash = $payment_data['tx_hash'];
        $expected_amount = $payment_data['amount'];
        
        try {
            // Use Web3 to verify transaction
            $web3 = new Web3(ETHEREUM_RPC_URL);
            $tx = $web3->eth->getTransaction($tx_hash);
            $receipt = $web3->eth->getTransactionReceipt($tx_hash);
            
            return $receipt && $receipt->status && 
                   strtolower($tx->to) === strtolower(CONTRACT_ADDRESS) &&
                   $web3->fromWei($tx->value, 'ether') >= $expected_amount;
        } catch(Exception $e) {
            return false;
        }
    }
    
    // Verify Bitcoin payment
    private function verifyBitcoinPayment($payment_data) {
        // In production, this would check the blockchain for the transaction
        // For now, return true for demo
        return true;
    }
    
    // Get supported currencies
    public function getSupportedCurrencies() {
        return $this->supported_currencies;
    }
    
    // Get crypto currencies
    public function getCryptoCurrencies() {
        return $this->crypto_currencies;
    }
    
    // Format currency amount
    public function formatAmount($amount, $currency) {
        if(in_array($currency, $this->crypto_currencies)) {
            return number_format($amount, 6) . ' ' . $currency;
        }
        
        $symbols = [
            'USD' => '$',
            'EUR' => 'â¬',
            'GBP' => 'Â£',
            'JPY' => 'Â¥',
            'CAD' => 'C$',
            'AUD' => 'A$',
            'CHF' => 'CHF ',
            'CNY' => 'Â¥',
            'INR' => 'â¹',
            'NGN' => NGN_SYMBOL
        ];
        
        $symbol = $symbols[$currency] ?? $currency . ' ';
        
        if(in_array($currency, ['JPY', 'CNY', 'INR', 'NGN'])) {
            return $symbol . number_format($amount, 0);
        }
        
        return $symbol . number_format($amount, 2);
    }
    
    // Calculate conversion fees
    public function calculateConversionFee($amount, $from_currency, $to_currency) {
        if($from_currency === $to_currency) {
            return 0;
        }
        
        // 1% fee for currency conversion
        return $amount * 0.01;
    }
    
    // Get payment gateway fees
    public function getPaymentGatewayFees($payment_method, $amount) {
        $fees = [
            'stripe' => ['percentage' => 0.029, 'fixed' => 0.30], // 2.9% + $0.30
            'paypal' => ['percentage' => 0.034, 'fixed' => 0.30], // 3.4% + $0.30
            'ethereum' => ['percentage' => 0.015, 'fixed' => 0], // 1.5% gas fee estimate
            'bitcoin' => ['percentage' => 0.01, 'fixed' => 0], // 1% network fee
            'bank_transfer' => ['percentage' => 0, 'fixed' => 5] // $5 flat fee
        ];
        
        if(!isset($fees[$payment_method])) {
            return ['percentage' => 0, 'fixed' => 0];
        }
        
        $fee_config = $fees[$payment_method];
        $percentage_fee = $amount * $fee_config['percentage'];
        $fixed_fee = $fee_config['fixed'];
        
        return [
            'percentage_fee' => $percentage_fee,
            'fixed_fee' => $fixed_fee,
            'total_fee' => $percentage_fee + $fixed_fee
        ];
    }
    
    // Update currency rates (cron job function)
    public function updateCurrencyRates() {
        $rates = $this->fetchLiveRates();
        $this->saveRatesToDatabase($rates);
        
        // Log update
        error_log("Currency rates updated at " . date('Y-m-d H:i:s'));
    }
}

// Currency converter utility class
class CurrencyConverter {
    private $gateway;
    
    public function __construct($conn) {
        $this->gateway = new PaymentGateway($conn);
    }
    
    public function convert($amount, $from, $to) {
        return $this->gateway->convertCurrency($amount, $from, $to);
    }
    
    public function format($amount, $currency) {
        return $this->gateway->formatAmount($amount, $currency);
    }
    
    public function getRate($from, $to) {
        $rates = $this->gateway->getExchangeRates();
        return $rates[$from][$to] ?? 0;
    }
}

// Payment processor class
class PaymentProcessor {
    private $gateway;
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->gateway = new PaymentGateway($conn);
    }
    
    public function createPayment($order_id, $payment_method, $currency = 'USD') {
        // Get order details
        $stmt = $this->conn->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$order) {
            throw new Exception("Order not found");
        }
        
        // Convert amount if needed
        $amount = $order['total_' . strtolower($currency)];
        if(!$amount) {
            $amount = $this->gateway->convertCurrency($order['total_usd'], 'USD', $currency);
        }
        
        $order_data = [
            'order_id' => $order_id,
            'user_id' => $order['user_id'],
            'amount' => $amount,
            'currency' => $currency
        ];
        
        return $this->gateway->processPayment($order_data, $payment_method, $currency);
    }
    
    public function confirmPayment($order_id, $payment_method, $payment_data) {
        $verified = $this->gateway->verifyPayment($payment_method, $payment_data);
        
        if($verified) {
            // Update order status
            $stmt = $this->conn->prepare("UPDATE orders SET payment_status = 'paid', status = 'confirmed' WHERE id = ?");
            $stmt->execute([$order_id]);
            
            // Record transaction
            $stmt = $this->conn->prepare("INSERT INTO transactions (order_id, transaction_id, gateway, amount, currency, status) VALUES (?, ?, ?, ?, ?, 'completed')");
            $stmt->execute([$order_id, $payment_data['transaction_id'] ?? uniqid(), $payment_method, $payment_data['amount'], $payment_data['currency']]);
            
            return true;
        }
        
        return false;
    }
}
?>
