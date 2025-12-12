<?php
require_once __DIR__ . '/includes/header.php';

// Ensure uploads directory exists
$uploads_dir = __DIR__ . '/../uploads/qr_codes';
if (!is_dir($uploads_dir)) {
    mkdir($uploads_dir, 0755, true);
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    $name = trim($_POST['name'] ?? '');
    $account_details = trim($_POST['account_details'] ?? '');
    $proof_required = isset($_POST['proof_required']) ? 1 : 0;
    $active = isset($_POST['active']) ? 1 : 0;
    $qr_code_url = $_POST['existing_qr_code'] ?? '';

    // Handle file upload
    if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
        $file_name = time() . '_' . basename($_FILES['qr_code']['name']);
        $target_path = $uploads_dir . '/' . $file_name;
        if (move_uploaded_file($_FILES['qr_code']['tmp_name'], $target_path)) {
            $qr_code_url = 'uploads/qr_codes/' . $file_name;
        }
    }

    if ($action === 'create') {
        if ($name) {
            $sql = "INSERT INTO payment_methods (name, account_details, qr_code_url, proof_required, active) VALUES (?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$name, $account_details, $qr_code_url, $proof_required, $active]);
            header('Location: payment_methods.php');
            exit;
        }
    } elseif ($action === 'update') {
        if ($id && $name) {
            $sql = "UPDATE payment_methods SET name=?, account_details=?, qr_code_url=?, proof_required=?, active=? WHERE id=?";
            $pdo->prepare($sql)->execute([$name, $account_details, $qr_code_url, $proof_required, $active, $id]);
            header('Location: payment_methods.php');
            exit;
        }
    } elseif ($action === 'delete') {
        if ($id) {
            $pdo->prepare('DELETE FROM payment_methods WHERE id=?')->execute([$id]);
            header('Location: payment_methods.php');
            exit;
        }
    }
}

$payment_methods = $pdo->query('SELECT * FROM payment_methods ORDER BY name')->fetchAll();
?>

<h1 class="page-header">Payment Method Management</h1>
<?php echo $msg; ?>

<div class="row">
    <div class="col-md-5">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><?php echo isset($_GET['edit']) ? 'Edit Method' : 'Add New Method'; ?></h3>
            </div>
            <div class="panel-body">
                <?php
                $edit_method = null;
                if (isset($_GET['edit'])) {
                    $stmt = $pdo->prepare('SELECT * FROM payment_methods WHERE id=?');
                    $stmt->execute([(int)$_GET['edit']]);
                    $edit_method = $stmt->fetch();
                }
                ?>
                <form method="POST" enctype="multipart/form-data">
                    <?php csrf_input_field(); ?>
                    <input type="hidden" name="action" value="<?php echo $edit_method ? 'update' : 'create'; ?>">
                    <?php if ($edit_method): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_method['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($edit_method['name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Account Details (e.g., Bank Name, Account Number)</label>
                        <textarea name="account_details" class="form-control" rows="3"><?php echo htmlspecialchars($edit_method['account_details'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>QR Code Image (optional)</label>
                        <input type="file" name="qr_code" class="form-control">
                        <?php if ($edit_method && $edit_method['qr_code_url']): ?>
                            <p>Current: <img src="../<?php echo htmlspecialchars($edit_method['qr_code_url']); ?>" height="50"></p>
                            <input type="hidden" name="existing_qr_code" value="<?php echo htmlspecialchars($edit_method['qr_code_url']); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="proof_required" value="1" <?php echo ($edit_method['proof_required'] ?? 1) ? 'checked' : ''; ?>> Requires Proof of Payment</label>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="active" value="1" <?php echo ($edit_method['active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
                    </div>

                    <button type="submit" class="btn btn-primary"><?php echo $edit_method ? 'Update Method' : 'Create Method'; ?></button>
                    <?php if ($edit_method): ?>
                        <a href="payment_methods.php" class="btn btn-default">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Existing Methods</h3>
            </div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Proof Required</th>
                            <th>Active</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payment_methods as $pm): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($pm['name']); ?></td>
                                <td><?php echo $pm['proof_required'] ? 'Yes' : 'No'; ?></td>
                                <td><?php echo $pm['active'] ? 'Yes' : 'No'; ?></td>
                                <td>
                                    <a href="?edit=<?php echo $pm['id']; ?>" class="btn btn-xs btn-primary">Edit</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                         <?php csrf_input_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $pm['id']; ?>">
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
