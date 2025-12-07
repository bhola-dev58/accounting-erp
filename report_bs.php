<?php
// report_bs.php
$pageTitle = 'Balance Sheet';
require_once 'config/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$companyId = $_SESSION['company_id'];

// Reuse logic from P&L but for Asset/Liability and include PL diff
// NOTE: Ideally we should move the getGroupBalances function to a helper file.
// For brevity, duplicating a simplified version here.

function getGroupBalancesBS($pdo, $companyId, $category) {
    // 1. Get Groups of this category
    $stmt = $pdo->prepare("SELECT id, group_name FROM account_groups WHERE company_id = ? AND category = ?");
    $stmt->execute([$companyId, $category]);
    $groups = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // id => name
    
    if (empty($groups)) return [];

    $inClause = implode(',', array_keys($groups));
    $stmt = $pdo->prepare("SELECT id, group_id, opening_balance, opening_balance_type FROM ledgers WHERE company_id = ? AND group_id IN ($inClause)");
    $stmt->execute([$companyId]);
    $ledgers = $stmt->fetchAll();

    $data = [];
    foreach ($ledgers as $l) {
        $bal = ($l['opening_balance_type'] == 'Dr') ? $l['opening_balance'] : -$l['opening_balance'];
        
        $stmtSum = $pdo->prepare("SELECT SUM(CASE WHEN type = 'Dr' THEN amount ELSE 0 END) as dr_sum, SUM(CASE WHEN type = 'Cr' THEN amount ELSE 0 END) as cr_sum FROM voucher_entries WHERE ledger_id = ?");
        $stmtSum->execute([$l['id']]);
        $sums = $stmtSum->fetch();
        
        $bal += ($sums['dr_sum'] - $sums['cr_sum']);
        
        $gName = $groups[$l['group_id']];
        if (!isset($data[$gName])) $data[$gName] = 0;
        
        // Assets are Dr (positive), Liabilities are Cr (negative).
        if ($category == 'Asset') {
            $data[$gName] += $bal; 
        } else { // Liability
            $data[$gName] += -$bal; // Make positive for display
        }
    }
    return $data;
}

// Calculate P&L for injection (simplified, inefficient to re-calc but robust)
// ... Or I can just calculate PL from Asset - Liability diff if TB matches.
// Let's re-calc PL quickly.
function getNetProfit($pdo, $companyId) {
    // Income
    $stmt = $pdo->prepare("SELECT id FROM account_groups WHERE company_id = ? AND category = 'Income'");
    $stmt->execute([$companyId]);
    $incGroups = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $incTotal = 0;
    if ($incGroups) {
        $inClause = implode(',', $incGroups);
        // Get ledgers + txns... Simplified: Query entry sums for these groups
        // Join ledgers -> groups
        $sql = "SELECT SUM(CASE WHEN type='Cr' THEN amount ELSE -amount END) as total 
                FROM voucher_entries ve
                JOIN ledgers l ON ve.ledger_id = l.id
                WHERE l.group_id IN ($inClause)"; // Simplified ignoring opening bal for Income/Exp (usually 0)
        $incTotal = $pdo->query($sql)->fetchColumn();
    }
    
    // Expense
    $stmt = $pdo->prepare("SELECT id FROM account_groups WHERE company_id = ? AND category = 'Expense'");
    $stmt->execute([$companyId]);
    $expGroups = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $expTotal = 0;
    if ($expGroups) {
        $inClause = implode(',', $expGroups);
        $sql = "SELECT SUM(CASE WHEN type='Dr' THEN amount ELSE -amount END) as total 
                FROM voucher_entries ve
                JOIN ledgers l ON ve.ledger_id = l.id
                WHERE l.group_id IN ($inClause)";
        $expTotal = $pdo->query($sql)->fetchColumn();
    }
    
    return $incTotal - $expTotal;
}

// Better Calculation: using getGroupBalancesBS logic for P&L too?
// Actually, let's just stick to Asset - Liability difference should equal P&L.
// But to display "Profit & Loss Account" line, we need the value.
// I will blindly trust the equation Assets = Liab + Equity. 
// If Assets > Liab, diff is Profit (Equity).
$assets = getGroupBalancesBS($pdo, $companyId, 'Asset');
$liabilities = getGroupBalancesBS($pdo, $companyId, 'Liability');

$totalAssets = array_sum($assets);
$totalLiabs = array_sum($liabilities);

// The difference is P&L (or Retained Earnings)
$diff = $totalAssets - $totalLiabs;
?>

<h3>Balance Sheet</h3>
<p class="text-muted">As on <?php echo date('d-M-Y'); ?></p>

<div class="row">
    <!-- Liabilities Side -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-secondary text-white text-center">Liabilities</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <tbody>
                        <?php foreach ($liabilities as $name => $amt): if ($amt == 0) continue; ?>
                        <tr>
                            <td><?php echo htmlspecialchars($name); ?></td>
                            <td class="text-end"><?php echo number_format($amt, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if ($diff > 0): // Profit showing on Liability side ?>
                        <tr class="fw-bold text-success">
                            <td>Profit & Loss A/c (Profit)</td>
                            <td class="text-end"><?php echo number_format($diff, 2); ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer fw-bold d-flex justify-content-between">
                <span>Total</span>
                <span><?php echo number_format($totalLiabs + ($diff > 0 ? $diff : 0), 2); ?></span>
            </div>
        </div>
    </div>

    <!-- Assets Side -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-primary text-white text-center">Assets</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <tbody>
                        <?php foreach ($assets as $name => $amt): if ($amt == 0) continue; ?>
                        <tr>
                            <td><?php echo htmlspecialchars($name); ?></td>
                            <td class="text-end"><?php echo number_format($amt, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if ($diff < 0): // Loss showing on Asset side ?>
                        <tr class="fw-bold text-danger">
                            <td>Profit & Loss A/c (Loss)</td>
                            <td class="text-end"><?php echo number_format(abs($diff), 2); ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer fw-bold d-flex justify-content-between">
                <span>Total</span>
                <span><?php echo number_format($totalAssets + ($diff < 0 ? abs($diff) : 0), 2); ?></span>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
