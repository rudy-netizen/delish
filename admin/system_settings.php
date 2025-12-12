<?php
require_once __DIR__ . '/includes/header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token();
    $settings = $_POST['settings'] ?? [];

    // Handle password update separately
    if (!empty($settings['admin_password'])) {
        $hashed_password = password_hash($settings['admin_password'], PASSWORD_DEFAULT);
        $settings['admin_password'] = $hashed_password;
    } else {
        // Don't update password if the field is empty
        unset($settings['admin_password']);
    }

    foreach ($settings as $key => $value) {
        $stmt = $pdo->prepare("SELECT id FROM configurations WHERE key_name = ?");
        $stmt->execute([$key]);
        if ($stmt->fetch()) {
            $pdo->prepare("UPDATE configurations SET key_value = ? WHERE key_name = ?")->execute([$value, $key]);
        } else {
            $pdo->prepare("INSERT INTO configurations (key_name, key_value) VALUES (?, ?)")->execute([$key, $value]);
        }
    }
    header('Location: system_settings.php');
    exit;
}

$configs = [];
foreach ($pdo->query("SELECT * FROM configurations") as $row) {
    $configs[$row['key_name']] = $row['key_value'];
}

function getConfig($key, $default = '') {
    global $configs;
    return $configs[$key] ?? $default;
}

?>
<h1 class="page-header">System Settings & Configuration</h1>

<?php echo $msg; ?>

<form method="POST" class="form-horizontal">
    <?php csrf_input_field(); ?>
    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">General Settings</h3>
        </div>
        <div class="panel-body">
            <div class="form-group">
                <label class="col-sm-3 control-label">Primary WhatsApp Number</label>
                <div class="col-sm-9">
                    <input type="text" name="settings[primary_whatsapp]" class="form-control" value="<?php echo htmlspecialchars(getConfig('primary_whatsapp')); ?>">
                    <p class="help-block">The number where customers are redirected to send their order summary.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">Payment Settings</h3>
        </div>
        <div class="panel-body">
            <div class="form-group">
                <label class="col-sm-3 control-label">Bank Transfer Information</label>
                <div class="col-sm-9">
                    <textarea name="settings[bank_transfer_info]" class="form-control" rows="3"><?php echo htmlspecialchars(getConfig('bank_transfer_info')); ?></textarea>
                     <p class="help-block">Displayed to the customer when they select Bank Transfer.</p>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">COD Maximum Amount</label>
                <div class="col-sm-9">
                    <input type="number" name="settings[cod_max_amount]" class="form-control" value="<?php echo htmlspecialchars(getConfig('cod_max_amount', 50000)); ?>">
                    <p class="help-block">Cash on Delivery is disabled if the order total exceeds this amount.</p>
                </div>
            </div>
             <div class="form-group">
                <label class="col-sm-3 control-label">Proof of Payment</label>
                <div class="col-sm-9">
                    <select name="settings[proof_required]" class="form-control">
                        <option value="1" <?php echo getConfig('proof_required', '1') == '1' ? 'selected' : ''; ?>>Required for Bank Transfers</option>
                        <option value="0" <?php echo getConfig('proof_required', '1') == '0' ? 'selected' : ''; ?>>Not Required</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">Admin Security</h3>
        </div>
        <div class="panel-body">
            <div class="form-group">
                <label class="col-sm-3 control-label">Admin Password</label>
                <div class="col-sm-9">
                    <input type="password" name="settings[admin_password]" class="form-control" placeholder="Leave blank to keep current password">
                    <p class="help-block">Enter a new password to update it.</p>
                </div>
            </div>
        </div>
    </div>


    <button type="submit" class="btn btn-primary">Save Settings</button>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
