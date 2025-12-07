<?php
// report_ledger.php
$pageTitle = 'Ledger Statement';
require_once 'config/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$companyId = $_SESSION['company_id'];
$ledgerId = isset($_GET['ledger_id']) ? $_GET['ledger_id'] : null;
$entries = [];
$openingBalance = 0;
$openingType = 'Dr';
$currentBalance = 0;

if ($ledgerId) {
    // Get Ledger Info (Opening Balance)
    $stmt = $pdo->prepare("SELECT * FROM ledgers WHERE id = ? AND company_id = ?");
    $stmt->execute([$ledgerId, $companyId]);
    $ledger = $stmt->fetch();

    if ($ledger) {
        $openingBalance = $ledger['opening_balance'];
        $openingType = $ledger['opening_balance_type'];
        
        // Fetch Entries
        $stmt = $pdo->prepare("
            SELECT ve.*, v.voucher_date, v.voucher_number, v.voucher_type, v.narration 
            FROM voucher_entries ve 
            JOIN vouchers v ON ve.voucher_id = v.id 
            WHERE ve.ledger_id = ? 
            ORDER BY v.voucher_date ASC, v.id ASC
        ");
        $stmt->execute([$ledgerId]);
        $entries = $stmt->fetchAll();
    }
}

// Fetch All Ledgers for Dropdown
$stmt = $pdo->prepare("SELECT * FROM ledgers WHERE company_id = ? ORDER BY ledger_name");
$stmt->execute([$companyId]);
$ledgers = $stmt->fetchAll();
?>

<h3>Ledger Statement</h3>

<div class="card mb-4 no-print">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-6">
                <select name="ledger_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Select Ledger</option>
                    <?php foreach ($ledgers as $l): ?>
                        <option value="<?php echo $l['id']; ?>" <?php echo ($ledgerId == $l['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($l['ledger_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-secondary" onclick="window.print()">Print</button>
            </div>
        </form>
    </div>
</div>

<?php if ($ledgerId && isset($ledger)): ?>
    <div class="card">
            <strong><?php echo htmlspecialchars($ledger['ledger_name']); ?></strong> 
            <span class="float-end">Opening: <?php echo number_format($openingBalance, 2) . ' ' . $openingType; ?></span>
        </div>
        <div class="card-body">
            <!-- Ledger Details Info Block -->
            <?php if(!empty($ledger['address']) || !empty($ledger['gstin'])): ?>
            <div class="row mb-3 p-2 bg-light border rounded">
                <div class="col-md-6">
                    <small><strong>Address:</strong><br>
                    <?php echo nl2br(htmlspecialchars($ledger['address'])); ?><br>
                    <?php echo htmlspecialchars($ledger['city'] . ' ' . $ledger['state'] . ' ' . $ledger['pincode']); ?></small>
                </div>
                <div class="col-md-6 text-end">
                    <small>
                        <?php if($ledger['gstin']) echo '<strong>GSTIN:</strong> ' . htmlspecialchars($ledger['gstin']) . '<br>'; ?>
                        <?php if($ledger['pan_number']) echo '<strong>PAN:</strong> ' . htmlspecialchars($ledger['pan_number']) . '<br>'; ?>
                        <?php if($ledger['email']) echo 'Email: ' . htmlspecialchars($ledger['email']) . '<br>'; ?>
                        <?php if($ledger['phone']) echo 'Phone: ' . htmlspecialchars($ledger['phone']); ?>
                    </small>
                </div>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Voucher No</th>
                            <th>Particulars (Type)</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Credit</th>
                            <th class="text-end">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Opening Balance Row -->
                        <tr class="table-light fw-bold">
                            <td colspan="5">Opening Balance</td>
                            <td class="text-end">
                                <?php 
                                    // Initialize Running Balance
                                    // Let's store internal value: Dr positive, Cr negative? Or just keep track.
                                    // Tally Convention: Assets (Dr) positive.
                                    $runningBal = ($openingType == 'Dr') ? $openingBalance : -$openingBalance;
                                    echo number_format(abs($runningBal), 2) . ' ' . ($runningBal >= 0 ? 'Dr' : 'Cr');
                                ?>
                            </td>
                        </tr>
                        
                        <?php 
                        $totalDr = 0;
                        $totalCr = 0;
                        
                        foreach ($entries as $e): 
                            $dr = ($e['type'] == 'Dr') ? $e['amount'] : 0;
                            $cr = ($e['type'] == 'Cr') ? $e['amount'] : 0;
                            
                            $totalDr += $dr;
                            $totalCr += $cr;
                            
                            $runningBal += ($dr - $cr); // Dr adds, Cr subtracts
                        ?>
                        <tr>
                            <td><?php echo date('d-M-Y', strtotime($e['voucher_date'])); ?></td>
                            <td><?php echo htmlspecialchars($e['voucher_number']); ?></td>
                            <td><?php echo $e['voucher_type'] . (empty($e['narration']) ? '' : ' - ' . htmlspecialchars($e['narration'])); ?></td>
                            <td class="text-end"><?php echo $dr > 0 ? number_format($dr, 2) : ''; ?></td>
                            <td class="text-end"><?php echo $cr > 0 ? number_format($cr, 2) : ''; ?></td>
                            <td class="text-end fw-bold">
                                <?php echo number_format(abs($runningBal), 2) . ' ' . ($runningBal >= 0 ? 'Dr' : 'Cr'); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <tr class="table-secondary fw-bold">
                            <td colspan="3" class="text-end">Totals</td>
                            <td class="text-end"><?php echo number_format($totalDr, 2); ?></td>
                            <td class="text-end"><?php echo number_format($totalCr, 2); ?></td>
                            <td class="text-end">
                                Closing: <?php echo number_format(abs($runningBal), 2) . ' ' . ($runningBal >= 0 ? 'Dr' : 'Cr'); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
