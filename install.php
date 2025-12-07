<?php
// install.php
// Automatic Database Installation Script

$host = 'localhost';
$username = 'root';
$password = ''; // Default XAMPP password
$db_name = 'accounting_erp';

// Create connection without DB to create it if missing
try {
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if database exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$db_name'");
    $exists = $stmt->fetchColumn();

    if (!$exists) {
        // Create Database
        $pdo->exec("CREATE DATABASE `$db_name`");
        echo "Database '$db_name' created successfully.<br>";
        
        // Select Database
        $pdo->exec("USE `$db_name`");
        
        // Import database.sql
        $sqlFile = __DIR__ . '/database.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            $pdo->exec($sql);
            echo "Tables created successfully from database.sql.<br>";
        } else {
            die("Error: database.sql file not found.");
        }

        // Import dummy_data.sql (Optional)
        $dummyFile = __DIR__ . '/dummy_data.sql';
        if (file_exists($dummyFile)) {
            $sql = file_get_contents($dummyFile);
            // Split by semicolon to handle multiple statements if PDO doesn't support batch well in all versions, 
            // but normally PDO::exec handles it if emulation is on.
            // However, dummy_data.sql might have specific commands like USE or delimiter variables that could be tricky.
            // Let's rely on basic execution.
             try {
                $pdo->exec($sql);
                echo "Dummy data imported successfully.<br>";
            } catch (Exception $e) {
                echo "Warning: Dummy data partially imported or failed: " . $e->getMessage() . "<br>";
            }
        }
        
        echo "<h3>Installation Complete! Redirecting to login...</h3>";
        header("Refresh: 2; URL=login.php");
        exit();
    } else {
        // Database exists, check if tables exist (simple check)
        $pdo->exec("USE `$db_name`");
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() == 0) {
             // Tables missing, run SQL
             $sqlFile = __DIR__ . '/database.sql';
             if (file_exists($sqlFile)) {
                 $sql = file_get_contents($sqlFile);
                 $pdo->exec($sql);
                 echo "Tables created successfully.<br>";
                  // Import dummy_data.sql
                $dummyFile = __DIR__ . '/dummy_data.sql';
                if (file_exists($dummyFile)) {
                     $sql = file_get_contents($dummyFile);
                     $pdo->exec($sql);
                     echo "Dummy data imported.<br>";
                }
                 echo "<h3>Setup Updated! Redirecting...</h3>";
                 header("Refresh: 2; URL=index.php");
                 exit();
             }
        }
    }

} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage() . "<br>Please check XAMPP is running.");
}
?>
