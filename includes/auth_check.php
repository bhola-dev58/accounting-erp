<?php
// includes/auth_check.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. Check if company is selected (if required by the page)
// Some pages like creating a company don't need a selected company.
// We can define a constant 'SKIP_COMPANY_CHECK' in pages that don't need it.
if (!defined('SKIP_COMPANY_CHECK') && !isset($_SESSION['company_id'])) {
    $_SESSION['error'] = "Please select a company to proceed.";
    header("Location: companies.php");
    exit();
}
?>
