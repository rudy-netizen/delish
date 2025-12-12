<?php
require_once __DIR__ . '/includes/header.php';

// Handle form submissions for CRUD operations
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    // Common fields
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = $_POST['type'] ?? 'fixed';
    $value = (float)($_POST['value'] ?? 0);
    $min_quantity = (int)($_POST['min_quantity'] ?? 0);
    $min_total = (float)($_POST['min_total'] ?? 0);
    $combinable = isset($_POST['combinable']) ? 1 : 0;
    $activation = $_POST['activation'] ?? 'auto';
    $code = trim($_POST['code'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;

    if ($action === 'create') {
        if ($name && $value > 0) {
            $sql = "INSERT INTO discounts (name, description, type, value, min_quantity, min_total, combinable, activation, code, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $description, $type, $value, $min_quantity, $min_total, $combinable, $activation, $code, $active]);
            header('Location: discounts.php');
            exit;
        } else {
            $msg = "<div class='alert alert-danger'>Name and value are required.</div>";
        }
    } elseif ($action === 'update') {
        if ($id && $name && $value > 0) {
            $sql = "UPDATE discounts SET name=?, description=?, type=?, value=?, min_quantity=?, min_total=?, combinable=?, activation=?, code=?, active=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $description, $type, $value, $min_quantity, $min_total, $combinable, $activation, $code, $active, $id]);
            header('Location: discounts.php');
            exit;
        } else {
            $msg = "<div class='alert alert-danger'>Invalid data provided.</div>";
        }
    } elseif ($action === 'delete') {
        if ($id) {
            $pdo->prepare('DELETE FROM discounts WHERE id=?')->execute([$id]);
            header('Location: discounts.php');
            exit;
        }
    }
}

$discounts = $pdo->query('SELECT * FROM discounts ORDER BY name')->fetchAll();
?>

<h1 class="page-header">Discount Management</h1>

<?php echo $msg; ?>

<div class="row">
    <div class="col-md-5">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><?php echo isset($_GET['edit']) ? 'Edit Discount' : 'Create New Discount'; ?></h3>
            </div>
            <div class="panel-body">
                <?php
                $edit_discount = null;
                if (isset($_GET['edit'])) {
                    $edit_id = (int)$_GET['edit'];
                    $stmt = $pdo->prepare('SELECT * FROM discounts WHERE id=?');
                    $stmt->execute([$edit_id]);
                    $edit_discount = $stmt->fetch();
                }
                ?>
                <form method="POST">
                    <?php csrf_input_field(); ?>
                    <input type="hidden" name="action" value="<?php echo $edit_discount ? 'update' : 'create'; ?>">
                    <?php if ($edit_discount): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_discount['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo $edit_discount['name'] ?? ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control"><?php echo $edit_discount['description'] ?? ''; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type" class="form-control">
                            <option value="fixed" <?php echo ($edit_discount['type'] ?? '') == 'fixed' ? 'selected' : ''; ?>>Fixed Amount</option>
                            <option value="percentage" <?php echo ($edit_discount['type'] ?? '') == 'percentage' ? 'selected' : ''; ?>>Percentage</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Value</label>
                        <input type="number" name="value" class="form-control" step="0.01" value="<?php echo $edit_discount['value'] ?? 0; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Minimum Quantity (optional)</label>
                        <input type="number" name="min_quantity" class="form-control" value="<?php echo $edit_discount['min_quantity'] ?? 0; ?>">
                    </div>
                    <div class="form-group">
                        <label>Minimum Total (optional)</label>
                        <input type="number" name="min_total" class="form-control" step="0.01" value="<?php echo $edit_discount['min_total'] ?? 0; ?>">
                    </div>
                     <div class="form-group">
                        <label>Activation Type</label>
                        <select name="activation" class="form-control">
                            <option value="auto" <?php echo ($edit_discount['activation'] ?? '') == 'auto' ? 'selected' : ''; ?>>Auto-apply</option>
                            <option value="code" <?php echo ($edit_discount['activation'] ?? '') == 'code' ? 'selected' : ''; ?>>Coupon Code</option>
                             <option value="click" <?php echo ($edit_discount['activation'] ?? '') == 'click' ? 'selected' : ''; ?>>On Click</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Coupon Code (if activation type is 'code')</label>
                        <input type="text" name="code" class="form-control" value="<?php echo $edit_discount['code'] ?? ''; ?>">
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="combinable" value="1" <?php echo ($edit_discount['combinable'] ?? 0) ? 'checked' : ''; ?>> Combinable with other discounts</label>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="active" value="1" <?php echo ($edit_discount['active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
                    </div>

                    <button type="submit" class="btn btn-primary"><?php echo $edit_discount ? 'Update Discount' : 'Create Discount'; ?></button>
                    <?php if ($edit_discount): ?>
                        <a href="discounts.php" class="btn btn-default">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Existing Discounts</h3>
            </div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Value</th>
                            <th>Active</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($discounts as $d): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($d['name']); ?></td>
                                <td><?php echo ucfirst($d['type']); ?></td>
                                <td><?php echo $d['type'] == 'percentage' ? $d['value'] . '%' : formatCurrency($d['value']); ?></td>
                                <td><?php echo $d['active'] ? 'Yes' : 'No'; ?></td>
                                <td>
                                    <a href="?edit=<?php echo $d['id']; ?>" class="btn btn-xs btn-primary">Edit</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this discount?');">
                                         <?php csrf_input_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                                        <button type="submit" class="btn btn-xs btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
