<?php
// report_trial.php
$pageTitle = 'Trial Balance';
require_once 'config/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$companyId = $_SESSION['company_id'];

// We need to calculate Closing Balance for each Ledger.
// Closing Balance = Opening Balance + (Sum Dr - Sum Cr)
// Then aggregate by Group.

// 1. Fetch Ledgers with Opening info
$stmt = $pdo->prepare("SELECT id, group_id, ledger_name, opening_balance, opening_balance_type FROM ledgers WHERE company_id = ?");
$stmt->execute([$companyId]);
$ledgers = $stmt->fetchAll();

// 2. Fetch Group Names
$stmt = $pdo->prepare("SELECT id, group_name FROM account_groups WHERE company_id = ?");
$stmt->execute([$companyId]);
$groups = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // id => group_name

// 3. Calculation Loop
$data = []; // grouped by group_name
$grandTotalDr = 0;
$grandTotalCr = 0;

foreach ($ledgers as $l) {
    // Current Ledger Balance Start
    $bal = ($l['opening_balance_type'] == 'Dr') ? $l['opening_balance'] : -$l['opening_balance'];
    
    // Fetch Voucher entries sum
    $stmtSum = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN type = 'Dr' THEN amount ELSE 0 END) as dr_sum,
            SUM(CASE WHEN type = 'Cr' THEN amount ELSE 0 END) as cr_sum
        FROM voucher_entries 
        WHERE ledger_id = ?
    ");
    $stmtSum->execute([$l['id']]);
    $sums = $stmtSum->fetch();
    
    $bal += ($sums['dr_sum'] - $sums['cr_sum']);
    
    // Add to Group
    $gId = $l['group_id'];
    $gName = isset($groups[$gId]) ? $groups[$gId] : 'Unknown';
    
    if (!isset($data[$gName])) {
        $data[$gName] = 0;
    }
    $data[$gName] += $bal;
}

// Separate Groups into Dr and Cr for display
$drGroups = [];
$crGroups = [];

foreach ($data as $gName => $bal) {
    if ($bal > 0) { // Debit Balance
        $drGroups[$gName] = $bal;
        $grandTotalDr += $bal;
    } elseif ($bal < 0) { // Credit Balance
        $crGroups[$gName] = abs($bal);
        $grandTotalCr += abs($bal);
    }
}

// Differences (should be 0)
$diff = $grandTotalDr - $grandTotalCr;

?>

<h3>Trial Balance</h3>
<p class="text-muted">As on <?php echo date('d-M-Y'); ?></p>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-bordered mb-0">
            <thead class="bg-light">
                <tr>
                    <th width="50%">Particulars</th>
                    <th class="text-end">Debit Amount</th>
                    <th class="text-end">Credit Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                // Merge lists to show them side-by-side or just list Dr then Cr? 
                // Standard Trial Balance usually lists Account Name | Dr | Cr.
                // Since we grouped by Groups, let's list all Groups.
                
                $allGroups = array_unique(array_merge(array_keys($drGroups), array_keys($crGroups)));
                sort($allGroups);
                
                foreach ($allGroups as $gName):
                    $drVal = isset($drGroups[$gName]) ? $drGroups[$gName] : 0;
                    $crVal = isset($crGroups[$gName]) ? $crGroups[$gName] : 0;
                    
                    if ($drVal == 0 && $crVal == 0) continue; 
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($gName); ?></td>
                    <td class="text-end"><?php echo $drVal > 0 ? number_format($drVal, 2) : ''; ?></td>
                    <td class="text-end"><?php echo $crVal > 0 ? number_format($crVal, 2) : ''; ?></td>
                </tr>
                <?php endforeach; ?>
                
                <tr class="table-primary fw-bold">
                    <td>Total</td>
                    <td class="text-end"><?php echo number_format($grandTotalDr, 2); ?></td>
                    <td class="text-end"><?php echo number_format($grandTotalCr, 2); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php if (abs($diff) > 0.01): ?>
    <div class="alert alert-danger mt-3">
        <strong>Warning:</strong> Trial Balance mismatch of <?php echo number_format($diff, 2); ?>. Please check opening balances.
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
