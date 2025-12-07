<?php
// companies.php
define('SKIP_COMPANY_CHECK', true); // Allow access without selecting a company
$pageTitle = 'Companies';
require_once 'config/db.php';
require_once 'includes/auth_check.php'; // Ensures user is logged in
require_once 'includes/header.php';

$userId = $_SESSION['user_id'];

// Handle Company Selection
if (isset($_GET['action']) && $_GET['action'] == 'select' && isset($_GET['id'])) {
    $companyId = $_GET['id'];
    // Verify ownership
    $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ? AND user_id = ?");
    $stmt->execute([$companyId, $userId]);
    $company = $stmt->fetch();

    if ($company) {
        $_SESSION['company_id'] = $company['id'];
        $_SESSION['company_name'] = $company['company_name'];
        $_SESSION['financial_year_start'] = $company['financial_year_start'];
        $_SESSION['financial_year_end'] = $company['financial_year_end'];
        $_SESSION['currency_symbol'] = $company['currency_symbol'];
        $_SESSION['success'] = "Company '{$company['company_name']}' selected.";
        header("Location: index.php");
        exit();
    } else {
        $error = "Invalid company.";
    }
}

// Handle Company Creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_company'])) {
    $name = trim($_POST['company_name']);
    $address = trim($_POST['address']);
    $fyStart = $_POST['financial_year_start'];
    $fyEnd = $_POST['financial_year_end'];
    $currency = trim($_POST['currency_symbol']) ?: '₹';

    if (empty($name) || empty($fyStart) || empty($fyEnd)) {
        $error = "Name and Financial Year dates are required.";
    } else {
        try {
            $pdo->beginTransaction();

            // Insert Company
            $stmt = $pdo->prepare("INSERT INTO companies (user_id, company_name, address, financial_year_start, financial_year_end, currency_symbol) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $name, $address, $fyStart, $fyEnd, $currency]);
            $newCompanyId = $pdo->lastInsertId();

            // Insert Predefined Account Groups
            // Groups: Capital, Fixed Assets, Current Assets, Current Liabilities, Direct Income, Direct Expense, Indirect Income, Indirect Expense
            $predefinedGroups = [
                ['Capital Account', 'Liability'],
                ['Fixed Assets', 'Asset'],
                ['Current Assets', 'Asset'],
                ['Current Liabilities', 'Liability'],
                ['Direct Income', 'Income'],
                ['Direct Expenses', 'Expense'],
                ['Indirect Income', 'Income'],
                ['Indirect Expenses', 'Expense'],
                ['Bank Accounts', 'Asset'],
                ['Cash-in-hand', 'Asset'],
                ['Purchases Accounts', 'Expense'],
                ['Sales Accounts', 'Income'],
                ['Sundry Creditors', 'Liability'],
                ['Sundry Debtors', 'Asset']
            ];

            $groupStmt = $pdo->prepare("INSERT INTO account_groups (company_id, group_name, category, is_predefined) VALUES (?, ?, ?, 1)");
            
            foreach ($predefinedGroups as $group) {
                // Determine Category for the enum (Asset, Liability, Income, Expense)
                // Using the second element of array
                $groupStmt->execute([$newCompanyId, $group[0], $group[1]]);
            }

            $pdo->commit();
            $_SESSION['success'] = "Company created successfully with default groups.";
            // Auto Select
             header("Location: companies.php?action=select&id=$newCompanyId");
             exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error creating company: " . $e->getMessage();
        }
    }
}

// Fetch Users Companies
$stmt = $pdo->prepare("SELECT * FROM companies WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$companies = $stmt->fetchAll();
?>

<div class="row">
    <div class="col-md-7">
        <h3>My Companies</h3>
        <?php if (count($companies) > 0): ?>
            <div class="list-group">
                <?php foreach ($companies as $c): ?>
                    <a href="companies.php?action=select&id=<?php echo $c['id']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo (isset($_SESSION['company_id']) && $_SESSION['company_id'] == $c['id']) ? 'active' : ''; ?>">
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($c['company_name']); ?></h5>
                            <small>FY: <?php echo date('d-M-Y', strtotime($c['financial_year_start'])) . ' to ' . date('d-M-Y', strtotime($c['financial_year_end'])); ?></small>
                        </div>
                        <?php if (isset($_SESSION['company_id']) && $_SESSION['company_id'] == $c['id']): ?>
                            <span class="badge bg-light text-primary">Selected</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Select</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No companies found. Create one to get started.</div>
        <?php endif; ?>
    </div>

    <div class="col-md-5">
        <div class="card">
            <div class="card-header bg-success text-white">Create New Company</div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Company Name *</label>
                        <input type="text" name="company_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">FY Start *</label>
                            <input type="date" name="financial_year_start" class="form-control" required value="<?php echo date('Y-04-01'); ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">FY End *</label>
                            <input type="date" name="financial_year_end" class="form-control" required value="<?php echo date('Y-03-31', strtotime('+1 year')); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Currency Symbol</label>
                        <input type="text" name="currency_symbol" class="form-control" value="₹">
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="create_company" class="btn btn-success">Create Company</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
