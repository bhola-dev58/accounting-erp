<?php
// index.php
$pageTitle = 'Dashboard';
require_once 'config/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$companyId = $_SESSION['company_id'];

// Fetch Stats
try {
    // Total Vouchers
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vouchers WHERE company_id = ?");
    $stmt->execute([$companyId]);
    $totalVouchers = $stmt->fetchColumn();

    // Total Ledgers
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM ledgers WHERE company_id = ?");
    $stmt->execute([$companyId]);
    $totalLedgers = $stmt->fetchColumn();

    // Total Debit & Credit from Voucher Entries (linked via vouchers)
    // We need to join vouchers to ensure we only count entries for this company
    $sql = "SELECT 
                SUM(CASE WHEN ve.type = 'Dr' THEN ve.amount ELSE 0 END) as total_dr,
                SUM(CASE WHEN ve.type = 'Cr' THEN ve.amount ELSE 0 END) as total_cr
            FROM voucher_entries ve
            JOIN vouchers v ON ve.voucher_id = v.id
            WHERE v.company_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$companyId]);
    $totals = $stmt->fetch();

    $totalDr = $totals['total_dr'] ?: 0;
    $totalCr = $totals['total_cr'] ?: 0;

} catch (Exception $e) {
    $error = "Error fetching stats: " . $e->getMessage();
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-light">Dashboard</h2>
        <p class="text-muted">Welcome to <strong><?php echo htmlspecialchars($_SESSION['company_name']); ?></strong></p>
    </div>
</div>

<div class="row g-4">
    <!-- Card 1: Total Vouchers -->
    <div class="col-md-3">
        <div class="card bg-primary text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0">Total Vouchers</h6>
                        <h2 class="display-4 fw-bold my-2"><?php echo number_format($totalVouchers); ?></h2>
                    </div>
                    <i class="bi bi-files display-4 opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Card 2: Total Ledgers -->
    <div class="col-md-3">
        <div class="card bg-success text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0">Total Ledgers</h6>
                        <h2 class="display-4 fw-bold my-2"><?php echo number_format($totalLedgers); ?></h2>
                    </div>
                    <i class="bi bi-people display-4 opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 3: Total Debit -->
    <div class="col-md-3">
        <div class="card bg-info text-white h-100">
            <div class="card-body">
                 <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0">Total Debit</h6>
                        <h3 class="display-6 fw-bold my-2"><?php echo ($_SESSION['currency_symbol'] ?? '₹') . ' ' . number_format($totalDr, 2); ?></h3>
                    </div>
                    <i class="bi bi-arrow-down-circle display-4 opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 4: Total Credit -->
    <div class="col-md-3">
        <div class="card bg-warning text-white h-100">
            <div class="card-body">
                 <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0">Total Credit</h6>
                        <h3 class="display-6 fw-bold my-2"><?php echo ($_SESSION['currency_symbol'] ?? '₹') . ' ' . number_format($totalCr, 2); ?></h3>
                    </div>
                    <i class="bi bi-arrow-up-circle display-4 opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-5">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Quick Actions</div>
            <div class="card-body d-grid gap-2">
                <a href="vouchers.php" class="btn btn-outline-primary text-start">
                    <i class="bi bi-plus-circle"></i> Create New Voucher
                </a>
                <a href="ledgers.php" class="btn btn-outline-success text-start">
                    <i class="bi bi-person-plus"></i> Create New Ledger
                </a>
                <a href="report_trial.php" class="btn btn-outline-info text-start">
                    <i class="bi bi-table"></i> View Trial Balance
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">System Info</div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li><strong>Financial Year:</strong> <?php echo date('d-M-Y', strtotime($_SESSION['financial_year_start'])) . ' to ' . date('d-M-Y', strtotime($_SESSION['financial_year_end'])); ?></li>
                    <li><strong>Currency:</strong> <?php echo $_SESSION['currency_symbol'] ?? '₹'; ?></li>
                    <li><strong>User:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="alert alert-warning border-warning shadow-sm">
            <h5 class="alert-heading"><i class="bi bi-exclamation-triangle"></i> System Update</h5>
            <p class="mb-0">If you have just updated the code, please run the database update script to ensure all tables have the latest columns.</p>
            <a href="update_db.php" class="btn btn-warning mt-2">Run Database Update</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
