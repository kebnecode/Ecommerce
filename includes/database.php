<?php
// Database Connection and Setup

// Create database connection
function getConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $conn;
    } catch(PDOException $e) {
        die("Database connection failed: " . $e->getMessage());
    }
}

// Initialize database connection
$conn = getConnection();

// Check if database exists, create if not
function setupDatabase() {
    try {
        $conn = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database if it doesn't exist
        $conn->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
        echo "Database created successfully or already exists.<br>";
        
        // Switch to the database
        $conn->exec("USE " . DB_NAME);
        
        // Read and execute SQL file
        $sql_file = __DIR__ . '/../database.sql';
        if(file_exists($sql_file)) {
            $sql = file_get_contents($sql_file);
            $conn->exec($sql);
            echo "Database tables created successfully.<br>";
        }
        
        return true;
    } catch(PDOException $e) {
        echo "Database setup failed: " . $e->getMessage() . "<br>";
        return false;
    }
}

// Call setup if this is accessed directly
if(basename($_SERVER['PHP_SELF']) === 'database.php') {
    setupDatabase();
}
?>
