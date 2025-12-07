<?php
// update_db.php
require_once 'config/db.php';

echo "<h2>Updating Database Schema...</h2>";

try {
    // Add columns to ledgers
    $cols = [
        "ADD COLUMN email VARCHAR(100)",
        "ADD COLUMN phone VARCHAR(20)",
        "ADD COLUMN address TEXT",
        "ADD COLUMN city VARCHAR(50)",
        "ADD COLUMN state VARCHAR(50)",
        "ADD COLUMN pincode VARCHAR(10)",
        "ADD COLUMN pan_number VARCHAR(10)",
        "ADD COLUMN gstin VARCHAR(15)",
        "ADD COLUMN credit_limit DECIMAL(15, 2) DEFAULT 0.00",
        "ADD COLUMN credit_days INT DEFAULT 0"
    ];
    
    foreach ($cols as $col) {
        try {
            $pdo->exec("ALTER TABLE ledgers $col");
            echo "Added column to ledgers: $col<br>";
        } catch (Exception $e) {
            // Ignore if exists
        }
    }

    // Add columns to vouchers
    $colsV = [
        "ADD COLUMN reference_no VARCHAR(50)",
        "ADD COLUMN reference_date DATE",
        "ADD COLUMN cheque_number VARCHAR(50)",
        "ADD COLUMN cheque_date DATE",
        "ADD COLUMN bank_name VARCHAR(100)",
        "ADD COLUMN remarks TEXT"
    ];

    foreach ($colsV as $col) {
        try {
            $pdo->exec("ALTER TABLE vouchers $col");
            echo "Added column to vouchers: $col<br>";
        } catch (Exception $e) {
            // Ignore if exists
        }
    }

    echo "<h3>Update Complete.</h3>";
    echo "<a href='index.php'>Go to Dashboard</a>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
