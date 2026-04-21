// SPDX-License-Identifier: MIT
pragma solidity ^0.8.0;

import "@openzeppelin/contracts/token/ERC20/IERC20.sol";
import "@openzeppelin/contracts/security/ReentrancyGuard.sol";
import "@openzeppelin/contracts/access/Ownable.sol";
import "@openzeppelin/contracts/utils/math/SafeMath.sol";

/**
 * @title Decentrazie E-Commerce Smart Contract
 * @dev Handles cryptocurrency payments, order management, and escrow services
 */
contract EcommerceContract is ReentrancyGuard, Ownable {
    using SafeMath for uint256;

    // Structs
    struct Order {
        uint256 id;
        address buyer;
        address seller;
        uint256 amount;
        string currency;
        uint256 timestamp;
        OrderStatus status;
        string productIds; // Comma-separated product IDs
        bool escrowEnabled;
        uint256 disputeDeadline;
        address disputedBy;
        string disputeReason;
    }

    struct Product {
        uint256 id;
        address seller;
        uint256 price;
        string currency;
        bool isActive;
        uint256 stock;
        string metadata; // JSON string with product details
    }

    struct User {
        address walletAddress;
        string username;
        bool isVerified;
        uint256 reputation;
        uint256 totalOrders;
        uint256 completedOrders;
        bool isSeller;
    }

    struct Dispute {
        uint256 orderId;
        address initiator;
        string reason;
        uint256 timestamp;
        DisputeStatus status;
        mapping(address => string) responses;
        address[] respondents;
    }

    // Enums
    enum OrderStatus { Pending, Confirmed, Shipped, Delivered, Cancelled, Refunded, Disputed }
    enum DisputeStatus { Open, Resolved, Escalated }

    // State variables
    uint256 public orderCounter;
    uint256 public productCounter;
    uint256 public disputeCounter;
    uint256 public platformFeePercent = 250; // 2.5%
    uint256 public escrowFeePercent = 100;  // 1%
    uint256 public disputeResolutionTime = 7 days;
    uint256 public autoReleaseTime = 30 days;

    // Mappings
    mapping(uint256 => Order) public orders;
    mapping(uint256 => Product) public products;
    mapping(address => User) public users;
    mapping(uint256 => Dispute) public disputes;
    mapping(address => uint256[]) public userOrders;
    mapping(address => uint256[]) public userProducts;
    mapping(string => uint256) public currencyRates; // e.g., "USD_ETH" -> rate
    mapping(address => uint256) public balances;
    mapping(address => mapping(string => uint256)) public tokenBalances;

    // Arrays
    address[] public verifiedSellers;
    uint256[] public activeOrders;

    // Events
    event OrderCreated(
        uint256 indexed orderId,
        address indexed buyer,
        address indexed seller,
        uint256 amount,
        string currency
    );

    event OrderConfirmed(uint256 indexed orderId, address indexed buyer);
    event OrderShipped(uint256 indexed orderId, string trackingNumber);
    event OrderDelivered(uint256 indexed orderId, address indexed buyer);
    event OrderCancelled(uint256 indexed orderId, string reason);
    event PaymentReleased(uint256 indexed orderId, address indexed seller, uint256 amount);
    event PaymentRefunded(uint256 indexed orderId, address indexed buyer, uint256 amount);
    event DisputeOpened(uint256 indexed orderId, address indexed initiator, string reason);
    event DisputeResolved(uint256 indexed disputeId, uint256 indexed orderId, address winner);
    event ProductListed(uint256 indexed productId, address indexed seller, uint256 price);
    event UserRegistered(address indexed wallet, string username);
    event FundsWithdrawn(address indexed user, uint256 amount, string currency);

    // Modifiers
    modifier onlyBuyer(uint256 _orderId) {
        require(orders[_orderId].buyer == msg.sender, "Only buyer can perform this action");
        _;
    }

    modifier onlySeller(uint256 _orderId) {
        require(orders[_orderId].seller == msg.sender, "Only seller can perform this action");
        _;
    }

    modifier onlyParticipant(uint256 _orderId) {
        require(
            orders[_orderId].buyer == msg.sender || orders[_orderId].seller == msg.sender,
            "Only order participants can perform this action"
        );
        _;
    }

    modifier validOrder(uint256 _orderId) {
        require(_orderId > 0 && _orderId <= orderCounter, "Invalid order ID");
        _;
    }

    modifier validProduct(uint256 _productId) {
        require(_productId > 0 && _productId <= productCounter, "Invalid product ID");
        _;
    }

    modifier orderNotCompleted(uint256 _orderId) {
        require(
            orders[_orderId].status != OrderStatus.Delivered &&
            orders[_orderId].status != OrderStatus.Cancelled &&
            orders[_orderId].status != OrderStatus.Refunded,
            "Order already completed"
        );
        _;
    }

    // Constructor
    constructor() {
        orderCounter = 0;
        productCounter = 0;
        disputeCounter = 0;
    }

    // User Management Functions

    /**
     * @dev Register a new user
     */
    function registerUser(string memory _username, bool _isSeller) external {
        require(bytes(users[msg.sender].username).length == 0, "User already registered");
        require(bytes(_username).length > 0, "Username cannot be empty");

        users[msg.sender] = User({
            walletAddress: msg.sender,
            username: _username,
            isVerified: false,
            reputation: 100,
            totalOrders: 0,
            completedOrders: 0,
            isSeller: _isSeller
        });

        emit UserRegistered(msg.sender, _username);
    }

    /**
     * @dev Verify a seller (only owner)
     */
    function verifySeller(address _seller) external onlyOwner {
        require(users[_seller].isSeller, "User is not a seller");
        users[_seller].isVerified = true;
        verifiedSellers.push(_seller);
    }

    // Product Management Functions

    /**
     * @dev List a new product
     */
    function listProduct(
        uint256 _price,
        string memory _currency,
        uint256 _stock,
        string memory _metadata
    ) external returns (uint256) {
        require(users[msg.sender].isSeller, "Only sellers can list products");
        require(_price > 0, "Price must be greater than 0");
        require(_stock > 0, "Stock must be greater than 0");

        productCounter++;
        uint256 productId = productCounter;

        products[productId] = Product({
            id: productId,
            seller: msg.sender,
            price: _price,
            currency: _currency,
            isActive: true,
            stock: _stock,
            metadata: _metadata
        });

        userProducts[msg.sender].push(productId);

        emit ProductListed(productId, msg.sender, _price);
        return productId;
    }

    /**
     * @dev Update product details
     */
    function updateProduct(
        uint256 _productId,
        uint256 _price,
        uint256 _stock,
        string memory _metadata
    ) external validProduct(_productId) {
        require(products[_productId].seller == msg.sender, "Only product owner can update");
        require(products[_productId].isActive, "Product is not active");

        products[_productId].price = _price;
        products[_productId].stock = _stock;
        products[_productId].metadata = _metadata;
    }

    /**
     * @dev Deactivate a product
     */
    function deactivateProduct(uint256 _productId) external validProduct(_productId) {
        require(products[_productId].seller == msg.sender, "Only product owner can deactivate");
        products[_productId].isActive = false;
    }

    // Order Management Functions

    /**
     * @dev Create a new order
     */
    function createOrder(
        address _seller,
        uint256 _amount,
        string memory _currency,
        string memory _productIds,
        bool _escrowEnabled
    ) external payable nonReentrant returns (uint256) {
        require(users[_seller].isSeller, "Invalid seller address");
        require(_amount > 0, "Amount must be greater than 0");
        require(bytes(_productIds).length > 0, "Product IDs cannot be empty");

        // Handle payment
        uint256 paymentAmount = _amount;
        if (keccak256(bytes(_currency)) == keccak256(bytes("ETH"))) {
            require(msg.value >= _amount, "Insufficient ETH sent");
            paymentAmount = msg.value;
        }

        orderCounter++;
        uint256 orderId = orderCounter;

        orders[orderId] = Order({
            id: orderId,
            buyer: msg.sender,
            seller: _seller,
            amount: paymentAmount,
            currency: _currency,
            timestamp: block.timestamp,
            status: OrderStatus.Pending,
            productIds: _productIds,
            escrowEnabled: _escrowEnabled,
            disputeDeadline: block.timestamp.add(disputeResolutionTime),
            disputedBy: address(0),
            disputeReason: ""
        });

        userOrders[msg.sender].push(orderId);
        activeOrders.push(orderId);

        // Update user stats
        users[msg.sender].totalOrders++;
        users[_seller].totalOrders++;

        emit OrderCreated(orderId, msg.sender, _seller, paymentAmount, _currency);
        return orderId;
    }

    /**
     * @dev Confirm order (buyer confirms purchase)
     */
    function confirmOrder(uint256 _orderId) external onlyBuyer(_orderId) validOrder(_orderId) orderNotCompleted(_orderId) {
        require(orders[_orderId].status == OrderStatus.Pending, "Order not in pending status");

        orders[_orderId].status = OrderStatus.Confirmed;

        // Handle payment based on escrow
        if (orders[_orderId].escrowEnabled) {
            // Payment held in escrow
            balances[address(this)] = balances[address(this)].add(orders[_orderId].amount);
        } else {
            // Direct payment to seller
            releasePayment(_orderId);
        }

        emit OrderConfirmed(_orderId, msg.sender);
    }

    /**
     * @dev Mark order as shipped (seller action)
     */
    function shipOrder(uint256 _orderId, string memory _trackingNumber) external onlySeller(_orderId) validOrder(_orderId) orderNotCompleted(_orderId) {
        require(orders[_orderId].status == OrderStatus.Confirmed, "Order not confirmed");

        orders[_orderId].status = OrderStatus.Shipped;
        // In a real implementation, store tracking number

        emit OrderShipped(_orderId, _trackingNumber);
    }

    /**
     * @dev Mark order as delivered (buyer action)
     */
    function deliverOrder(uint256 _orderId) external onlyBuyer(_orderId) validOrder(_orderId) orderNotCompleted(_orderId) {
        require(orders[_orderId].status == OrderStatus.Shipped, "Order not shipped");

        orders[_orderId].status = OrderStatus.Delivered;

        // Release payment from escrow
        if (orders[_orderId].escrowEnabled) {
            releasePayment(_orderId);
        }

        // Update user stats
        users[orders[_orderId].buyer].completedOrders++;
        users[orders[_orderId].seller].completedOrders++;
        users[orders[_orderId].seller].reputation = users[orders[_orderId].seller].reputation.add(5);

        emit OrderDelivered(_orderId, msg.sender);
    }

    /**
     * @dev Cancel order
     */
    function cancelOrder(uint256 _orderId, string memory _reason) external onlyParticipant(_orderId) validOrder(_orderId) orderNotCompleted(_orderId) {
        require(orders[_orderId].status == OrderStatus.Pending, "Cannot cancel confirmed order");

        orders[_orderId].status = OrderStatus.Cancelled;

        // Refund payment
        refundPayment(_orderId);

        emit OrderCancelled(_orderId, _reason);
    }

    // Payment Functions

    /**
     * @dev Release payment to seller
     */
    function releasePayment(uint256 _orderId) internal {
        Order storage order = orders[_orderId];
        uint256 platformFee = order.amount.mul(platformFeePercent).div(10000);
        uint256 sellerAmount = order.amount.sub(platformFee);

        if (keccak256(bytes(order.currency)) == keccak256(bytes("ETH"))) {
            payable(order.seller).transfer(sellerAmount);
            if (platformFee > 0) {
                payable(owner()).transfer(platformFee);
            }
        }

        emit PaymentReleased(_orderId, order.seller, sellerAmount);
    }

    /**
     * @dev Refund payment to buyer
     */
    function refundPayment(uint256 _orderId) internal {
        Order storage order = orders[_orderId];

        if (keccak256(bytes(order.currency)) == keccak256(bytes("ETH"))) {
            payable(order.buyer).transfer(order.amount);
        }

        emit PaymentRefunded(_orderId, order.buyer, order.amount);
    }

    // Dispute Management Functions

    /**
     * @dev Open a dispute
     */
    function openDispute(uint256 _orderId, string memory _reason) external onlyParticipant(_orderId) validOrder(_orderId) orderNotCompleted(_orderId) {
        require(orders[_orderId].status != OrderStatus.Disputed, "Dispute already opened");
        require(block.timestamp <= orders[_orderId].disputeDeadline, "Dispute deadline passed");

        disputeCounter++;
        uint256 disputeId = disputeCounter;

        Dispute storage dispute = disputes[disputeId];
        dispute.orderId = _orderId;
        dispute.initiator = msg.sender;
        dispute.reason = _reason;
        dispute.timestamp = block.timestamp;
        dispute.status = DisputeStatus.Open;

        orders[_orderId].status = OrderStatus.Disputed;
        orders[_orderId].disputedBy = msg.sender;
        orders[_orderId].disputeReason = _reason;

        emit DisputeOpened(_orderId, msg.sender, _reason);
    }

    /**
     * @dev Respond to dispute
     */
    function respondToDispute(uint256 _disputeId, string memory _response) external {
        require(disputes[_disputeId].status == DisputeStatus.Open, "Dispute not open");
        require(
            msg.sender == orders[disputes[_disputeId].orderId].buyer ||
            msg.sender == orders[disputes[_disputeId].orderId].seller,
            "Not a dispute participant"
        );

        disputes[_disputeId].responses[msg.sender] = _response;
        disputes[_disputeId].respondents.push(msg.sender);
    }

    /**
     * @dev Resolve dispute (only owner)
     */
    function resolveDispute(uint256 _disputeId, address _winner) external onlyOwner {
        require(disputes[_disputeId].status == DisputeStatus.Open, "Dispute not open");

        uint256 orderId = disputes[_disputeId].orderId;
        Order storage order = orders[orderId];

        order.status = OrderStatus.Delivered;
        disputes[_disputeId].status = DisputeStatus.Resolved;

        if (_winner == order.buyer) {
            // Refund buyer
            refundPayment(orderId);
            // Penalize seller
            users[order.seller].reputation = users[order.seller].reputation.sub(10);
        } else {
            // Pay seller
            releasePayment(orderId);
            // Reward seller
            users[order.seller].reputation = users[order.seller].reputation.add(10);
        }

        emit DisputeResolved(_disputeId, orderId, _winner);
    }

    // Utility Functions

    /**
     * @dev Get user orders
     */
    function getUserOrders(address _user) external view returns (uint256[] memory) {
        return userOrders[_user];
    }

    /**
     * @dev Get user products
     */
    function getUserProducts(address _user) external view returns (uint256[] memory) {
        return userProducts[_user];
    }

    /**
     * @dev Get active orders
     */
    function getActiveOrders() external view returns (uint256[] memory) {
        return activeOrders;
    }

    /**
     * @dev Update currency rate (only owner)
     */
    function updateCurrencyRate(string memory _pair, uint256 _rate) external onlyOwner {
        currencyRates[_pair] = _rate;
    }

    /**
     * @dev Convert currency
     */
    function convertCurrency(uint256 _amount, string memory _from, string memory _to) external view returns (uint256) {
        if (keccak256(bytes(_from)) == keccak256(bytes(_to))) {
            return _amount;
        }

        string memory pair = string(abi.encodePacked(_from, "_", _to));
        uint256 rate = currencyRates[pair];
        require(rate > 0, "Currency rate not available");

        return _amount.mul(rate).div(100000000); // Assuming 8 decimal places for rates
    }

    /**
     * @dev Withdraw funds (emergency function)
     */
    function withdrawFunds(uint256 _amount, string memory _currency) external onlyOwner {
        if (keccak256(bytes(_currency)) == keccak256(bytes("ETH"))) {
            payable(owner()).transfer(_amount);
        }
        emit FundsWithdrawn(owner(), _amount, _currency);
    }

    /**
     * @dev Get contract balance
     */
    function getContractBalance() external view returns (uint256) {
        return address(this).balance;
    }

    /**
     * @dev Auto-release funds after deadline
     */
    function autoReleaseFunds(uint256 _orderId) external {
        Order storage order = orders[_orderId];
        require(
            order.status == OrderStatus.Shipped &&
            block.timestamp > order.timestamp.add(autoReleaseTime),
            "Auto-release conditions not met"
        );

        order.status = OrderStatus.Delivered;
        releasePayment(_orderId);

        // Update stats
        users[order.buyer].completedOrders++;
        users[order.seller].completedOrders++;
        users[order.seller].reputation = users[order.seller].reputation.add(3);
    }

    /**
     * @dev Update platform fee (only owner)
     */
    function updatePlatformFee(uint256 _newFeePercent) external onlyOwner {
        require(_newFeePercent <= 1000, "Fee cannot exceed 10%");
        platformFeePercent = _newFeePercent;
    }

    /**
     * @dev Update dispute resolution time (only owner)
     */
    function updateDisputeResolutionTime(uint256 _newTime) external onlyOwner {
        disputeResolutionTime = _newTime;
    }

    /**
     * @dev Update auto-release time (only owner)
     */
    function updateAutoReleaseTime(uint256 _newTime) external onlyOwner {
        autoReleaseTime = _newTime;
    }

    // Fallback function to receive ETH
    receive() external payable {
        // Handle direct ETH transfers
        balances[msg.sender] = balances[msg.sender].add(msg.value);
    }

    // Emergency functions
    function emergencyPause() external onlyOwner {
        // Implementation for emergency pause
        selfdestruct(payable(owner()));
    }
}
