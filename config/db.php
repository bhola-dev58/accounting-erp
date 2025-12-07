<?php
// config/db.php

$host = 'localhost';
$db_name = 'accounting_erp';
$username = 'root';
$password = ''; // Default XAMPP password is empty
$port = 3306;

// PID 10284 is the MySQL process ID as noted in requirements.
// Connection string specifies host and port explicitly.

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (\PDOException $e) {
    // Check if error is "Unknown database" (Code 1049)
    if ($e->getCode() == 1049) {
        // Database might not exist, try running installer
        header("Location: install.php");
        exit();
    }
    // In production, log the error instead of showing it
    die("Database connection failed: " . $e->getMessage());
}

// Start Session globally as DB is included in all pages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
