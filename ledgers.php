<?php
// ledgers.php
$pageTitle = 'Ledgers';
require_once 'config/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$companyId = $_SESSION['company_id'];
$editMode = false;
$ledgerToEdit = [];

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM voucher_entries WHERE ledger_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error'] = "Cannot delete ledger. It has voucher entries.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM ledgers WHERE id = ? AND company_id = ?");
        if ($stmt->execute([$id, $companyId])) {
            $_SESSION['success'] = "Ledger deleted.";
        } else {
            $_SESSION['error'] = "Error deleting ledger.";
        }
    }
    header("Location: ledgers.php");
    exit();
}

// Handle Edit Fetch
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM ledgers WHERE id = ? AND company_id = ?");
    $stmt->execute([$id, $companyId]);
    $ledgerToEdit = $stmt->fetch();
    if ($ledgerToEdit) {
        $editMode = true;
    }
}

// Handle Form Submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Basic
    $name = trim($_POST['ledger_name']);
    $groupId = $_POST['group_id'];
    $opBalance = $_POST['opening_balance'] ?: 0;
    $opType = $_POST['opening_balance_type'];
    
    // Contact
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $pincode = $_POST['pincode'];
    
    // Tax/Other
    $pan = $_POST['pan_number'];
    $gstin = $_POST['gstin'];
    $crLimit = $_POST['credit_limit'] ?: 0;
    $crDays = $_POST['credit_days'] ?: 0;

    if (empty($name) || empty($groupId)) {
        $error = "Name and Group are required.";
    } else {
        if (isset($_POST['update_id'])) {
            // Update
            $id = $_POST['update_id'];
            $sql = "UPDATE ledgers SET 
                    ledger_name=?, group_id=?, opening_balance=?, opening_balance_type=?,
                    email=?, phone=?, address=?, city=?, state=?, pincode=?,
                    pan_number=?, gstin=?, credit_limit=?, credit_days=?
                    WHERE id=? AND company_id=?";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([
                $name, $groupId, $opBalance, $opType,
                $email, $phone, $address, $city, $state, $pincode,
                $pan, $gstin, $crLimit, $crDays,
                $id, $companyId
            ])) {
                $_SESSION['success'] = "Ledger updated.";
                header("Location: ledgers.php");
                exit();
            } else {
                $error = "Update failed.";
            }
        } else {
            // Create
            $sql = "INSERT INTO ledgers (
                    company_id, group_id, ledger_name, opening_balance, opening_balance_type,
                    email, phone, address, city, state, pincode,
                    pan_number, gstin, credit_limit, credit_days
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([
                $companyId, $groupId, $name, $opBalance, $opType,
                $email, $phone, $address, $city, $state, $pincode,
                $pan, $gstin, $crLimit, $crDays
            ])) {
                $_SESSION['success'] = "Ledger created.";
                header("Location: ledgers.php");
                exit();
            } else {
                $error = "Creation failed.";
            }
        }
    }
}

// Fetch Ledgers List
$stmt = $pdo->prepare("
    SELECT l.*, g.group_name 
    FROM ledgers l 
    JOIN account_groups g ON l.group_id = g.id 
    WHERE l.company_id = ? 
    ORDER BY l.ledger_name
");
$stmt->execute([$companyId]);
$ledgers = $stmt->fetchAll();

// Fetch Groups
$stmt = $pdo->prepare("SELECT * FROM account_groups WHERE company_id = ? ORDER BY group_name");
$stmt->execute([$companyId]);
$groups = $stmt->fetchAll();
?>

<div class="row">
    <!-- Form Starts (Left Side or toggle) -->
    <!-- Making Form 12 cols if edit, otherwise toggle? Let's use 12 cols for form on top if requested, 
         but traditionally list on right/bottom is good. Let's make it 12 col form then list below for clarity with many fields.
    -->
    <div class="col-12 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?php echo $editMode ? 'Edit Ledger' : 'Create New Ledger'; ?></h5>
                <?php if($editMode): ?>
                    <a href="ledgers.php" class="btn btn-sm btn-light">Cancel Edit</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="update_id" value="<?php echo $ledgerToEdit['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3">
                        <!-- Section: Basic Info -->
                        <div class="col-12"><h6 class="text-muted border-bottom pb-2">Basic Information</h6></div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Ledger Name <span class="text-danger">*</span></label>
                            <input type="text" name="ledger_name" class="form-control" required value="<?php echo $editMode ? htmlspecialchars($ledgerToEdit['ledger_name']) : ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Under Group <span class="text-danger">*</span></label>
                            <select name="group_id" class="form-select" required>
                                <option value="">Select Group</option>
                                <?php foreach ($groups as $g): ?>
                                    <option value="<?php echo $g['id']; ?>" <?php echo ($editMode && $ledgerToEdit['group_id'] == $g['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($g['group_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Opening Balance</label>
                            <div class="input-group">
                                <input type="number" step="0.01" name="opening_balance" class="form-control" value="<?php echo $editMode ? $ledgerToEdit['opening_balance'] : '0.00'; ?>">
                                <select name="opening_balance_type" class="form-select" style="max-width: 80px;">
                                    <option value="Dr" <?php echo ($editMode && $ledgerToEdit['opening_balance_type'] == 'Dr') ? 'selected' : ''; ?>>Dr</option>
                                    <option value="Cr" <?php echo ($editMode && $ledgerToEdit['opening_balance_type'] == 'Cr') ? 'selected' : ''; ?>>Cr</option>
                                </select>
                            </div>
                        </div>

                        <!-- Section: Contact Details -->
                        <div class="col-12 mt-4"><h6 class="text-muted border-bottom pb-2">Contact Details</h6></div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Mailing Name / Address</label>
                            <textarea name="address" class="form-control" rows="2"><?php echo $editMode ? htmlspecialchars($ledgerToEdit['address'] ?? '') : ''; ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-control" value="<?php echo $editMode ? htmlspecialchars($ledgerToEdit['city'] ?? '') : ''; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">State</label>
                                    <input type="text" name="state" class="form-control" value="<?php echo $editMode ? htmlspecialchars($ledgerToEdit['state'] ?? '') : ''; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Pincode</label>
                                    <input type="text" name="pincode" class="form-control" value="<?php echo $editMode ? htmlspecialchars($ledgerToEdit['pincode'] ?? '') : ''; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone/Mobile</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo $editMode ? htmlspecialchars($ledgerToEdit['phone'] ?? '') : ''; ?>">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email ID</label>
                            <input type="email" name="email" class="form-control" value="<?php echo $editMode ? htmlspecialchars($ledgerToEdit['email'] ?? '') : ''; ?>">
                        </div>

                        <!-- Section: Tax & Stat -->
                        <div class="col-12 mt-4"><h6 class="text-muted border-bottom pb-2">Tax Registration & Limits</h6></div>

                        <div class="col-md-3">
                            <label class="form-label">PAN Number</label>
                            <input type="text" name="pan_number" class="form-control" value="<?php echo $editMode ? htmlspecialchars($ledgerToEdit['pan_number'] ?? '') : ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">GSTIN / UIN</label>
                            <input type="text" name="gstin" class="form-control" value="<?php echo $editMode ? htmlspecialchars($ledgerToEdit['gstin'] ?? '') : ''; ?>">
                        </div>
                         <div class="col-md-3">
                            <label class="form-label">Credit Limit</label>
                            <input type="number" step="0.01" name="credit_limit" class="form-control" value="<?php echo $editMode ? $ledgerToEdit['credit_limit'] : '0.00'; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Credit Days</label>
                            <input type="number" name="credit_days" class="form-control" value="<?php echo $editMode ? $ledgerToEdit['credit_days'] : '0'; ?>">
                        </div>

                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-success px-4"><?php echo $editMode ? 'Update Ledger' : 'Create Ledger'; ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- List -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-light">Existing Ledgers</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Name</th>
                                <th>Group</th>
                                <th>Address / Contact</th>
                                <th>Tax Info</th>
                                <th>Balance Limit</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ledgers as $l): ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($l['ledger_name']); ?></td>
                                <td><?php echo htmlspecialchars($l['group_name']); ?></td>
                                <td class="small">
                                    <?php 
                                        echo $l['city'] ? htmlspecialchars($l['city']) . '<br>' : '';
                                        echo $l['phone'] ? htmlspecialchars($l['phone']) : '';
                                    ?>
                                </td>
                                <td class="small">
                                    <?php 
                                        echo $l['gstin'] ? 'GST: ' . htmlspecialchars($l['gstin']) . '<br>' : '';
                                        echo $l['pan_number'] ? 'PAN: ' . htmlspecialchars($l['pan_number']) : '';
                                    ?>
                                </td>
                                <td class="small">
                                    Limit: <?php echo number_format($l['credit_limit'] ?? 0); ?><br>
                                    Days: <?php echo $l['credit_days'] ?? 0; ?>
                                </td>
                                <td>
                                    <a href="ledgers.php?edit=<?php echo $l['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="ledgers.php?delete=<?php echo $l['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
