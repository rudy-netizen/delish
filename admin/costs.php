<?php
require_once __DIR__ . '/includes/header.php';

// Handle form submissions for CRUD operations
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'tax';
    $value = (float)($_POST['value'] ?? 0);
    $active = isset($_POST['active']) ? 1 : 0;

    if ($action === 'create') {
        if ($name && $value >= 0) {
            $sql = "INSERT INTO costs (name, type, value, active) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $type, $value, $active]);
            header('Location: costs.php');
            exit;
        } else {
            $msg = "<div class='alert alert-danger'>Name and value are required.</div>";
        }
    } elseif ($action === 'update') {
        if ($id && $name && $value >= 0) {
            $sql = "UPDATE costs SET name=?, type=?, value=?, active=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $type, $value, $active, $id]);
            header('Location: costs.php');
            exit;
        } else {
            $msg = "<div class='alert alert-danger'>Invalid data provided.</div>";
        }
    } elseif ($action === 'delete') {
        if ($id) {
            $pdo->prepare('DELETE FROM costs WHERE id=?')->execute([$id]);
            header('Location: costs.php');
            exit;
        }
    }
}

$costs = $pdo->query('SELECT * FROM costs ORDER BY type, name')->fetchAll();
?>

<h1 class="page-header">Cost Management (Tax, Shipping, etc.)</h1>

<?php echo $msg; ?>

<div class="row">
    <div class="col-md-5">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><?php echo isset($_GET['edit']) ? 'Edit Cost' : 'Create New Cost'; ?></h3>
            </div>
            <div class="panel-body">
                <?php
                $edit_cost = null;
                if (isset($_GET['edit'])) {
                    $edit_id = (int)$_GET['edit'];
                    $stmt = $pdo->prepare('SELECT * FROM costs WHERE id=?');
                    $stmt->execute([$edit_id]);
                    $edit_cost = $stmt->fetch();
                }
                ?>
                <form method="POST">
                    <?php csrf_input_field(); ?>
                    <input type="hidden" name="action" value="<?php echo $edit_cost ? 'update' : 'create'; ?>">
                    <?php if ($edit_cost): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_cost['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo $edit_cost['name'] ?? ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type" class="form-control">
                            <option value="tax" <?php echo ($edit_cost['type'] ?? '') == 'tax' ? 'selected' : ''; ?>>Tax</option>
                            <option value="shipping" <?php echo ($edit_cost['type'] ?? '') == 'shipping' ? 'selected' : ''; ?>>Shipping Cost</option>
                            <option value="additional" <?php echo ($edit_cost['type'] ?? '') == 'additional' ? 'selected' : ''; ?>>Additional Charge</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Value</label>
                        <input type="number" name="value" class="form-control" step="0.01" value="<?php echo $edit_cost['value'] ?? 0; ?>" required>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="active" value="1" <?php echo ($edit_cost['active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
                    </div>

                    <button type="submit" class="btn btn-primary"><?php echo $edit_cost ? 'Update Cost' : 'Create Cost'; ?></button>
                    <?php if ($edit_cost): ?>
                        <a href="costs.php" class="btn btn-default">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Existing Costs</h3>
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
                        <?php foreach ($costs as $c): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($c['name']); ?></td>
                                <td><?php echo ucfirst($c['type']); ?></td>
                                <td><?php echo formatCurrency($c['value']); ?></td>
                                <td><?php echo $c['active'] ? 'Yes' : 'No'; ?></td>
                                <td>
                                    <a href="?edit=<?php echo $c['id']; ?>" class="btn btn-xs btn-primary">Edit</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this cost?');">
                                         <?php csrf_input_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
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
