// Wallet Integration JavaScript
// Handles Ethereum wallet connections and transactions

class WalletManager {
    constructor() {
        this.web3 = null;
        this.account = null;
        this.contract = null;
        this.isConnected = false;
        this.networkId = null;
    }

    // Initialize Web3
    async init() {
        if (typeof window.ethereum !== 'undefined') {
            this.web3 = new Web3(window.ethereum);
            return true;
        } else if (typeof window.web3 !== 'undefined') {
            this.web3 = new Web3(window.web3.currentProvider);
            return true;
        } else {
            console.error('No Web3 provider detected');
            return false;
        }
    }

    // Connect to wallet
    async connectWallet() {
        try {
            if (!this.web3) {
                await this.init();
            }

            // Request account access
            const accounts = await window.ethereum.request({
                method: 'eth_requestAccounts'
            });

            if (accounts.length === 0) {
                throw new Error('No accounts found');
            }

            this.account = accounts[0];
            this.isConnected = true;

            // Get network ID
            this.networkId = await this.web3.eth.net.getId();

            // Initialize contract if needed
            await this.initContract();

            // Update UI
            this.updateWalletUI();

            return this.account;
        } catch (error) {
            console.error('Wallet connection failed:', error);
            throw error;
        }
    }

    // Initialize smart contract
    async initContract() {
        if (!this.web3 || !this.contractAddress) {
            return false;
        }

        // Contract ABI (simplified version)
        const contractABI = [
            {
                "constant": true,
                "inputs": [],
                "name": "getBalance",
                "outputs": [{"name": "", "type": "uint256"}],
                "type": "function"
            },
            {
                "constant": false,
                "inputs": [
                    {"name": "recipient", "type": "address"},
                    {"name": "amount", "type": "uint256"}
                ],
                "name": "transfer",
                "outputs": [{"name": "", "type": "bool"}],
                "type": "function"
            },
            {
                "constant": true,
                "inputs": [{"name": "account", "type": "address"}],
                "name": "getOrderCount",
                "outputs": [{"name": "", "type": "uint256"}],
                "type": "function"
            }
        ];

        this.contract = new this.web3.eth.Contract(contractABI, this.contractAddress);
        return true;
    }

    // Get account balance
    async getBalance() {
        if (!this.web3 || !this.account) {
            return 0;
        }

        try {
            const balance = await this.web3.eth.getBalance(this.account);
            return this.web3.utils.fromWei(balance, 'ether');
        } catch (error) {
            console.error('Failed to get balance:', error);
            return 0;
        }
    }

    // Send payment
    async sendPayment(recipient, amountEth, orderId) {
        if (!this.web3 || !this.account) {
            throw new Error('Wallet not connected');
        }

        try {
            const amountWei = this.web3.utils.toWei(amountEth.toString(), 'ether');
            
            const transaction = {
                from: this.account,
                to: recipient,
                value: amountWei,
                gas: 21000,
                gasPrice: await this.web3.eth.getGasPrice()
            };

            // Send transaction
            const txHash = await this.web3.eth.sendTransaction(transaction);
            
            // Wait for confirmation
            const receipt = await this.web3.eth.getTransactionReceipt(txHash);
            
            if (receipt.status) {
                return {
                    success: true,
                    txHash: txHash,
                    blockNumber: receipt.blockNumber
                };
            } else {
                throw new Error('Transaction failed');
            }
        } catch (error) {
            console.error('Payment failed:', error);
            throw error;
        }
    }

    // Execute contract method
    async executeContract(method, params, value = 0) {
        if (!this.contract) {
            throw new Error('Contract not initialized');
        }

        try {
            const tx = this.contract.methods[method](...params);
            const gas = await tx.estimateGas({ from: this.account });
            const gasPrice = await this.web3.eth.getGasPrice();

            const txHash = await tx.send({
                from: this.account,
                gas: gas,
                gasPrice: gasPrice,
                value: value
            });

            return txHash;
        } catch (error) {
            console.error('Contract execution failed:', error);
            throw error;
        }
    }

    // Update wallet UI
    updateWalletUI() {
        const connectBtn = document.getElementById('connectWallet');
        const walletAddress = document.getElementById('walletAddress');
        const walletDisplay = document.getElementById('walletAddressDisplay');

        if (this.isConnected && this.account) {
            // Update connect button
            if (connectBtn) {
                connectBtn.innerHTML = `<i class="fas fa-wallet"></i> ${this.account.substring(0, 6)}...${this.account.substring(38)}`;
                connectBtn.classList.remove('btn-outline-primary');
                connectBtn.classList.add('btn-success');
            }

            // Update wallet address fields
            if (walletAddress) {
                walletAddress.value = this.account;
            }
            if (walletDisplay) {
                walletDisplay.value = this.account;
            }

            // Show balance
            this.updateBalanceDisplay();
        }
    }

    // Update balance display
    async updateBalanceDisplay() {
        const balanceElement = document.getElementById('walletBalance');
        if (balanceElement) {
            const balance = await this.getBalance();
            balanceElement.textContent = `${parseFloat(balance).toFixed(4)} ETH`;
        }
    }

    // Disconnect wallet
    disconnect() {
        this.account = null;
        this.isConnected = false;
        this.web3 = null;
        this.contract = null;

        // Reset UI
        const connectBtn = document.getElementById('connectWallet');
        if (connectBtn) {
            connectBtn.innerHTML = '<i class="fas fa-wallet"></i> Connect Wallet';
            connectBtn.classList.remove('btn-success');
            connectBtn.classList.add('btn-outline-primary');
        }
    }

    // Check network compatibility
    async checkNetwork() {
        const expectedNetwork = 1; // Mainnet
        const currentNetwork = this.networkId;

        if (currentNetwork !== expectedNetwork) {
            const networkNames = {
                1: 'Mainnet',
                3: 'Ropsten',
                4: 'Rinkeby',
                5: 'Goerli',
                42: 'Kovan'
            };

            throw new Error(`Wrong network detected. Please switch to ${networkNames[expectedNetwork]}. Current: ${networkNames[currentNetwork] || 'Unknown'}`);
        }

        return true;
    }

    // Switch network
    async switchNetwork(networkId) {
        try {
            await window.ethereum.request({
                method: 'wallet_switchEthereumChain',
                params: [{ chainId: `0x${networkId.toString(16)}` }]
            });
            return true;
        } catch (error) {
            console.error('Network switch failed:', error);
            return false;
        }
    }

    // Add token to wallet
    async addToken(tokenAddress, tokenSymbol, tokenDecimals = 18) {
        try {
            await window.ethereum.request({
                method: 'wallet_watchAsset',
                params: {
                    type: 'ERC20',
                    options: {
                        address: tokenAddress,
                        symbol: tokenSymbol,
                        decimals: tokenDecimals
                    }
                }
            });
            return true;
        } catch (error) {
            console.error('Failed to add token:', error);
            return false;
        }
    }

    // Sign message
    async signMessage(message) {
        if (!this.web3 || !this.account) {
            throw new Error('Wallet not connected');
        }

        try {
            const signature = await this.web3.eth.personal.sign(
                message,
                this.account,
                ''
            );
            return signature;
        } catch (error) {
            console.error('Message signing failed:', error);
            throw error;
        }
    }

    // Verify signature
    async verifySignature(message, signature, address) {
        try {
            const recoveredAddress = this.web3.eth.accounts.recover(message, signature);
            return recoveredAddress.toLowerCase() === address.toLowerCase();
        } catch (error) {
            console.error('Signature verification failed:', error);
            return false;
        }
    }
}

// Global wallet manager instance
const walletManager = new WalletManager();

// Auto-connect if previously connected
window.addEventListener('load', async () => {
    if (localStorage.getItem('walletConnected') === 'true') {
        try {
            await walletManager.connectWallet();
        } catch (error) {
            console.error('Auto-connect failed:', error);
        }
    }
});

// Handle account changes
if (window.ethereum) {
    window.ethereum.on('accountsChanged', (accounts) => {
        if (accounts.length === 0) {
            walletManager.disconnect();
            localStorage.removeItem('walletConnected');
        } else if (accounts[0] !== walletManager.account) {
            walletManager.account = accounts[0];
            walletManager.updateWalletUI();
        }
    });

    window.ethereum.on('chainChanged', (chainId) => {
        window.location.reload();
    });
}

// Helper functions for payment processing
async function processCryptoPayment(orderData) {
    try {
        const { recipient, amount, orderId, currency } = orderData;

        if (currency === 'ETH') {
            const result = await walletManager.sendPayment(recipient, amount, orderId);
            return result;
        } else {
            throw new Error('Unsupported cryptocurrency');
        }
    } catch (error) {
        console.error('Crypto payment failed:', error);
        throw error;
    }
}

// Format Ethereum address
function formatEthAddress(address) {
    if (!address) return '';
    return `${address.substring(0, 6)}...${address.substring(38)}`;
}

// Validate Ethereum address
function isValidEthAddress(address) {
    return /^0x[a-fA-F0-9]{40}$/.test(address);
}

// Convert ETH to USD
async function ethToUsd(ethAmount) {
    try {
        const response = await fetch('https://api.coingecko.com/api/v3/simple/price?ids=ethereum&vs_currencies=usd');
        const data = await response.json();
        const ethPrice = data.ethereum.usd;
        return ethAmount * ethPrice;
    } catch (error) {
        console.error('Failed to get ETH price:', error);
        return 0;
    }
}

// Convert USD to ETH
async function usdToEth(usdAmount) {
    try {
        const ethPrice = await ethToUsd(1);
        return usdAmount / ethPrice;
    } catch (error) {
        console.error('Failed to convert USD to ETH:', error);
        return 0;
    }
}

// Show wallet connection status
function showWalletStatus() {
    const statusElement = document.getElementById('walletStatus');
    if (!statusElement) return;

    if (walletManager.isConnected) {
        statusElement.innerHTML = `
            <span class="badge bg-success">
                <i class="fas fa-check-circle"></i> Connected
            </span>
            <small class="text-muted ms-2">${formatEthAddress(walletManager.account)}</small>
        `;
    } else {
        statusElement.innerHTML = `
            <span class="badge bg-secondary">
                <i class="fas fa-times-circle"></i> Not Connected
            </span>
        `;
    }
}

// Export for use in other files
window.walletManager = walletManager;
window.processCryptoPayment = processCryptoPayment;
window.formatEthAddress = formatEthAddress;
window.isValidEthAddress = isValidEthAddress;
window.ethToUsd = ethToUsd;
window.usdToEth = usdToEth;
