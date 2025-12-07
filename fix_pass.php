<?php
require 'config/db.php';
$pass = 'password123';
$hash = password_hash($pass, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'testuser'");
$stmt->execute([$hash]);
echo "Updated 'testuser' password hash: " . $hash;
?>
