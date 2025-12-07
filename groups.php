<?php
// groups.php
$pageTitle = 'Account Groups';
require_once 'config/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

$companyId = $_SESSION['company_id'];
$editMode = false;
$groupToEdit = [];

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    // Check if predefined
    $stmt = $pdo->prepare("SELECT is_predefined FROM account_groups WHERE id = ? AND company_id = ?");
    $stmt->execute([$id, $companyId]);
    $g = $stmt->fetch();
    if ($g && $g['is_predefined']) {
        $_SESSION['error'] = "Cannot delete predefined groups.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM account_groups WHERE id = ? AND company_id = ?");
        if ($stmt->execute([$id, $companyId])) {
            $_SESSION['success'] = "Group deleted.";
        } else {
            $_SESSION['error'] = "Error deleting group (it might be in use).";
        }
    }
    header("Location: groups.php");
    exit();
}

// Handle Edit Fetch
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM account_groups WHERE id = ? AND company_id = ?");
    $stmt->execute([$id, $companyId]);
    $groupToEdit = $stmt->fetch();
    if ($groupToEdit) {
        $editMode = true;
    }
}

// Handle Form Submit (Create/Update)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['group_name']);
    $category = $_POST['category']; // Asset, Liability, Income, Expense
    
    if (empty($name)) {
        $error = "Group Name is required.";
    } else {
        if (isset($_POST['update_id'])) {
            // Update
            $id = $_POST['update_id'];
            // Prevent changing category/name of predefined? Maybe allow name change but not category.
            // For simplicity, allowing changes unless strict requirements. 
            // Better to block predefined updates if needed, but Tally allows alias.
            
            $stmt = $pdo->prepare("UPDATE account_groups SET group_name = ?, category = ? WHERE id = ? AND company_id = ?");
            if ($stmt->execute([$name, $category, $id, $companyId])) {
                $_SESSION['success'] = "Group updated.";
                header("Location: groups.php");
                exit();
            } else {
                $error = "Update failed.";
            }
        } else {
            // Create
            $stmt = $pdo->prepare("INSERT INTO account_groups (company_id, group_name, category) VALUES (?, ?, ?)");
            if ($stmt->execute([$companyId, $name, $category])) {
                $_SESSION['success'] = "Group created.";
                header("Location: groups.php");
                exit();
            } else {
                $error = "Creation failed.";
            }
        }
    }
}

// Fetch Groups
$stmt = $pdo->prepare("SELECT * FROM account_groups WHERE company_id = ? ORDER BY category, group_name");
$stmt->execute([$companyId]);
$groups = $stmt->fetchAll();
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <?php echo $editMode ? 'Edit Group' : 'Create Group'; ?>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <form method="POST" action="">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="update_id" value="<?php echo $groupToEdit['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Group Name</label>
                        <input type="text" name="group_name" class="form-control" required value="<?php echo $editMode ? htmlspecialchars($groupToEdit['group_name']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select" required>
                            <?php 
                            $cats = ['Asset', 'Liability', 'Income', 'Expense'];
                            foreach ($cats as $c) {
                                $selected = ($editMode && $groupToEdit['category'] == $c) ? 'selected' : '';
                                echo "<option value='$c' $selected>$c</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success"><?php echo $editMode ? 'Update' : 'Create'; ?></button>
                        <?php if ($editMode): ?>
                            <a href="groups.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Existing Groups</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($groups as $g): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($g['group_name']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo match($g['category']) {
                                            'Asset' => 'info',
                                            'Liability' => 'warning',
                                            'Income' => 'success',
                                            'Expense' => 'danger',
                                            default => 'secondary'
                                        };
                                    ?>">
                                        <?php echo $g['category']; ?>
                                    </span>
                                </td>
                                <td><?php echo $g['is_predefined'] ? '<span class="badge bg-secondary">System</span>' : 'User'; ?></td>
                                <td>
                                    <a href="groups.php?edit=<?php echo $g['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <?php if (!$g['is_predefined']): ?>
                                        <a href="groups.php?delete=<?php echo $g['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                    <?php endif; ?>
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
