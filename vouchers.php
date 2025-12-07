<?php
// vouchers.php
$pageTitle = 'Vouchers';
require_once 'config/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$companyId = $_SESSION['company_id'];

// Handle Save Voucher
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_voucher'])) {
    $voucherType = $_POST['voucher_type'];
    $voucherNo = trim($_POST['voucher_number']);
    $date = $_POST['voucher_date'];
    $narration = trim($_POST['narration']);
    
    // Extended fields
    $refNo = $_POST['reference_no'] ?? null;
    $refDate = $_POST['reference_date'] ?: null; // Handle empty date
    $chqNo = $_POST['cheque_number'] ?? null;
    $chqDate = $_POST['cheque_date'] ?: null;
    $bank = $_POST['bank_name'] ?? null;
    $remarks = $_POST['remarks'] ?? null;
    
    $ledgerIds = $_POST['ledger_id']; // Array
    $amts = $_POST['amount']; // Array
    $types = $_POST['dr_cr']; // Array

    // Validate Totals
    $totalDr = 0;
    $totalCr = 0;
    $entries = [];

    for ($i = 0; $i < count($ledgerIds); $i++) {
        if (!empty($ledgerIds[$i]) && $amts[$i] > 0) {
            $entries[] = [
                'ledger_id' => $ledgerIds[$i],
                'amount' => $amts[$i],
                'type' => $types[$i]
            ];
            if ($types[$i] == 'Dr') $totalDr += $amts[$i];
            else $totalCr += $amts[$i];
        }
    }

    if (empty($voucherNo) || empty($date)) {
        $error = "Voucher Number and Date are required.";
    } elseif (abs($totalDr - $totalCr) > 0.01) { // Floating point tolerance
        $error = "Mismatch in Dr ($totalDr) and Cr ($totalCr). Difference: " . ($totalDr - $totalCr);
    } elseif (count($entries) < 2) {
        $error = "At least two entries are required.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert Header
            $sql = "INSERT INTO vouchers (
                        company_id, voucher_type, voucher_number, voucher_date, narration,
                        reference_no, reference_date, cheque_number, cheque_date, bank_name, remarks
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $companyId, $voucherType, $voucherNo, $date, $narration,
                $refNo, $refDate, $chqNo, $chqDate, $bank, $remarks
            ]);
            $voucherId = $pdo->lastInsertId();

            // Insert Entries
            $stmtEntry = $pdo->prepare("INSERT INTO voucher_entries (voucher_id, ledger_id, amount, type) VALUES (?, ?, ?, ?)");
            foreach ($entries as $e) {
                $stmtEntry->execute([$voucherId, $e['ledger_id'], $e['amount'], $e['type']]);
            }

            $pdo->commit();
            $_SESSION['success'] = "Voucher saved successfully.";
            header("Location: vouchers.php"); 
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error saving voucher: " . $e->getMessage();
        }
    }
}

// Prepare Data for Form
$stmt = $pdo->prepare("SELECT id, ledger_name FROM ledgers WHERE company_id = ? ORDER BY ledger_name");
$stmt->execute([$companyId]);
$ledgers = $stmt->fetchAll();

// Determine Action
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

if ($action == 'create') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vouchers WHERE company_id = ?");
    $stmt->execute([$companyId]);
    $nextNo = $stmt->fetchColumn() + 1;
}

// Fetch Vouchers for List
if ($action == 'list') {
    $stmt = $pdo->prepare("
        SELECT v.*, 
               (SELECT SUM(amount) FROM voucher_entries WHERE voucher_id = v.id AND type = 'Dr') as total_amt 
        FROM vouchers v 
        WHERE v.company_id = ? 
        ORDER BY v.voucher_date DESC, v.id DESC
    ");
    $stmt->execute([$companyId]);
    $vouchers = $stmt->fetchAll();
}
?>

<?php if ($action == 'list'): ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Voucher Register</h3>
        <a href="vouchers.php?action=create" class="btn btn-primary d-flex align-items-center gap-2">
            <i class="bi bi-plus-lg"></i> Create Voucher
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>No</th>
                            <th>Type</th>
                            <th>Particulars</th>
                            <th class="text-end">Amount</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vouchers as $v): ?>
                        <tr>
                            <td><?php echo date('d-M-Y', strtotime($v['voucher_date'])); ?></td>
                            <td class="fw-bold text-primary"><?php echo htmlspecialchars($v['voucher_number']); ?></td>
                            <td><span class="badge bg-secondary rounded-pill"><?php echo $v['voucher_type']; ?></span></td>
                            <td class="text-muted small">
                                <?php echo htmlspecialchars(substr($v['narration'], 0, 50)) . (strlen($v['narration'])>50 ? '...' : ''); ?><br>
                                <?php if($v['reference_no']) echo 'Ref: ' . htmlspecialchars($v['reference_no']); ?>
                            </td>
                            <td class="text-end fw-bold"><?php echo number_format($v['total_amt'], 2); ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-info" disabled>View</button> 
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($action == 'create'): ?>
    
    <form method="POST" action="" id="voucherForm">
        <input type="hidden" name="save_voucher" value="1">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Create Voucher</h3>
             <div>
                <button type="submit" class="btn btn-success px-4" onclick="return validateVoucher()">Save Voucher</button>
                <a href="vouchers.php" class="btn btn-secondary">Cancel</a>
             </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Voucher Header -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light fw-bold">Voucher Details</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label">Voucher Type</label>
                        <select name="voucher_type" class="form-select bg-primary text-white" style="--bs-bg-opacity: .9;">
                            <option value="Payment">Payment</option>
                            <option value="Receipt">Receipt</option>
                            <option value="Contra">Contra</option>
                            <option value="Journal">Journal</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Voucher Date</label>
                        <input type="date" name="voucher_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Voucher No</label>
                        <input type="text" name="voucher_number" class="form-control" value="<?php echo $nextNo; ?>" required>
                    </div>
                    
                    <div class="col-md-3">
                         <label class="form-label text-muted small">Reference No (Invoice/Bill)</label>
                         <input type="text" name="reference_no" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                         <label class="form-label text-muted small">Ref Date</label>
                         <input type="date" name="reference_date" class="form-control form-control-sm">
                    </div>
                </div>
                
                <div class="row g-3 mt-1">
                    <div class="col-md-3">
                         <label class="form-label text-muted small">Cheque / Inst. No</label>
                         <input type="text" name="cheque_number" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                         <label class="form-label text-muted small">Cheque Date</label>
                         <input type="date" name="cheque_date" class="form-control form-control-sm">
                    </div>
                     <div class="col-md-4">
                         <label class="form-label text-muted small">Bank Name</label>
                         <input type="text" name="bank_name" class="form-control form-control-sm">
                    </div>
                </div>
            </div>
        </div>

        <!-- Voucher Entries -->
        <div class="card shadow-sm mb-4">
             <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <strong>Transaction Entries</strong>
                <span class="badge bg-warning text-dark">Total Dr = Total Cr</span>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0 align-middle" id="entriesTable">
                    <thead class="table-light">
                        <tr>
                            <th width="10%">Dr/Cr</th>
                            <th width="50%">Ledger Account</th>
                            <th width="30%">Amount</th>
                            <th width="10%" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Default 2 rows -->
                        <?php for($i=0; $i<2; $i++): ?>
                        <tr>
                            <td>
                                <select name="dr_cr[]" class="form-select fw-bold" onchange="calcTotals()">
                                    <option value="Dr">Dr</option>
                                    <option value="Cr">Cr</option>
                                </select>
                            </td>
                            <td>
                                <select name="ledger_id[]" class="form-select">
                                    <option value="">Select Ledger</option>
                                    <?php foreach ($ledgers as $l): ?>
                                        <option value="<?php echo $l['id']; ?>"><?php echo htmlspecialchars($l['ledger_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="amount[]" class="form-control text-end amt-input" placeholder="0.00" oninput="calcTotals()">
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeRow(this)"><i class="bi bi-x mb-1"></i></button>
                            </td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
                <div class="p-3 bg-light border-top">
                    <button type="button" class="btn btn-sm btn-secondary" onclick="addRow()">+ Add Entry Line</button>
                </div>
            </div>
            <div class="card-footer bg-white">
                <div class="row text-end fs-5">
                    <div class="col-md-6 border-end">Total Dr: <span id="lblTotalDr" class="fw-bold text-success">0.00</span></div>
                    <div class="col-md-6">Total Cr: <span id="lblTotalCr" class="fw-bold text-danger">0.00</span></div>
                </div>
                <div id="differenceWarning" class="alert alert-danger mt-2 text-center py-1" style="display:none;">
                    Difference: <span id="lblDiff">0.00</span>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-5">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Narration</label>
                    <textarea name="narration" class="form-control" rows="2" placeholder="Enter transaction narration..."></textarea>
                </div>
                 <div class="mb-3">
                    <label class="form-label text-muted small">Internal Remarks</label>
                    <textarea name="remarks" class="form-control form-control-sm" rows="1"></textarea>
                </div>
            </div>
        </div>
    </form>
    
    <script>
        function calcTotals() {
            let totalDr = 0;
            let totalCr = 0;
            
            const rows = document.querySelectorAll('#entriesTable tbody tr');
            rows.forEach(row => {
                const type = row.querySelector('select[name="dr_cr[]"]').value;
                const amt = parseFloat(row.querySelector('.amt-input').value) || 0;
                
                if (type === 'Dr') totalDr += amt;
                else totalCr += amt;
            });
            
            document.getElementById('lblTotalDr').innerText = totalDr.toFixed(2);
            document.getElementById('lblTotalCr').innerText = totalCr.toFixed(2);
            
            const diff = Math.abs(totalDr - totalCr);
            if (diff > 0.01) {
                document.getElementById('differenceWarning').style.display = 'block';
                document.getElementById('lblDiff').innerText = diff.toFixed(2);
            } else {
                document.getElementById('differenceWarning').style.display = 'none';
            }
        }

        function addRow() {
            const table = document.getElementById('entriesTable').getElementsByTagName('tbody')[0];
            const newRow = table.rows[0].cloneNode(true);
            
            // Clear values
            newRow.querySelector('.amt-input').value = '';
            newRow.querySelector('select[name="ledger_id[]"]').selectedIndex = 0;
            
            table.appendChild(newRow);
        }

        function removeRow(btn) {
            const row = btn.parentNode.parentNode;
            const table = document.getElementById('entriesTable').getElementsByTagName('tbody')[0];
            if (table.rows.length > 2) {
                row.parentNode.removeChild(row);
                calcTotals();
            } else {
                alert("Minimum 2 rows required.");
            }
        }
    </script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
