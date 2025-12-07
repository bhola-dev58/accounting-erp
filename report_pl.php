<?php
// report_pl.php
$pageTitle = 'Profit & Loss Statement';
require_once 'config/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$companyId = $_SESSION['company_id'];

// Helper function to get bounds
function getGroupBalances($pdo, $companyId, $category) {
    // 1. Get Groups of this category
    $stmt = $pdo->prepare("SELECT id, group_name FROM account_groups WHERE company_id = ? AND category = ?");
    $stmt->execute([$companyId, $category]);
    $groups = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // id => name
    
    if (empty($groups)) return [];

    // 2. Get Ledgers in these groups
    $inClause = implode(',', array_keys($groups));
    $stmt = $pdo->prepare("SELECT id, group_id, opening_balance, opening_balance_type FROM ledgers WHERE company_id = ? AND group_id IN ($inClause)");
    $stmt->execute([$companyId]);
    $ledgers = $stmt->fetchAll();

    $data = []; // Group Name => Amount (Absolute)
    
    foreach ($ledgers as $l) {
        $bal = ($l['opening_balance_type'] == 'Dr') ? $l['opening_balance'] : -$l['opening_balance'];
        
        $stmtSum = $pdo->prepare("SELECT SUM(CASE WHEN type = 'Dr' THEN amount ELSE 0 END) as dr_sum, SUM(CASE WHEN type = 'Cr' THEN amount ELSE 0 END) as cr_sum FROM voucher_entries WHERE ledger_id = ?");
        $stmtSum->execute([$l['id']]);
        $sums = $stmtSum->fetch();
        
        $bal += ($sums['dr_sum'] - $sums['cr_sum']);
        
        // Accumulate
        $gName = $groups[$l['group_id']];
        if (!isset($data[$gName])) $data[$gName] = 0;
        
        // For P&L:
        // Expenses are Dr (positive logic here usually), Incomes are Cr (negative here).
        // Let's normalize everything to positive for display.
        if ($category == 'Expense') {
            $data[$gName] += $bal; // Should be positive
        } else { // Income
            $data[$gName] += -$bal; // Should be positive if it's Credit balance
        }
    }
    return $data;
}

$expenses = getGroupBalances($pdo, $companyId, 'Expense');
$incomes = getGroupBalances($pdo, $companyId, 'Income');

$totalExpense = array_sum($expenses);
$totalIncome = array_sum($incomes);

$netProfit = $totalIncome - $totalExpense;
?>

<h3>Profit & Loss Statement</h3>
<p class="text-muted">From <?php echo date('d-M-Y', strtotime($_SESSION['financial_year_start'])) . ' to ' . date('d-M-Y', strtotime($_SESSION['financial_year_end'])); ?></p>

<div class="row">
    <!-- Expenses Side -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-danger text-white text-center">Expenses (Dr)</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <tbody>
                        <?php foreach ($expenses as $name => $amt): if ($amt == 0) continue; ?>
                        <tr>
                            <td><?php echo htmlspecialchars($name); ?></td>
                            <td class="text-end"><?php echo number_format($amt, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($netProfit > 0): ?>
                        <tr class="fw-bold text-success">
                            <td>Net Profit</td>
                            <td class="text-end"><?php echo number_format($netProfit, 2); ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer fw-bold d-flex justify-content-between">
                <span>Total</span>
                <span><?php echo number_format(max($totalExpense + ($netProfit > 0 ? $netProfit : 0), $totalIncome), 2); ?></span>
            </div>
        </div>
    </div>

    <!-- Income Side -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-success text-white text-center">Incomes (Cr)</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <tbody>
                        <?php foreach ($incomes as $name => $amt): if ($amt == 0) continue; ?>
                        <tr>
                            <td><?php echo htmlspecialchars($name); ?></td>
                            <td class="text-end"><?php echo number_format($amt, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($netProfit < 0): ?>
                        <tr class="fw-bold text-danger">
                            <td>Net Loss</td>
                            <td class="text-end"><?php echo number_format(abs($netProfit), 2); ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer fw-bold d-flex justify-content-between">
                <span>Total</span>
                <span><?php echo number_format(max($totalExpense, $totalIncome + ($netProfit < 0 ? abs($netProfit) : 0)), 2); ?></span>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
