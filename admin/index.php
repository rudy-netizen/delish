<?php
require_once __DIR__ . '/includes/header.php';

// Default period: this month
$startDate = date('Y-m-01');
$endDate = date('Y-m-t');
$period = 'This Month';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['period'])) {
    // Basic filtering logic
    switch ($_POST['period']) {
        case 'today':
            $startDate = date('Y-m-d');
            $endDate = date('Y-m-d');
            $period = 'Today';
            break;
        case 'week':
            $startDate = date('Y-m-d', strtotime('monday this week'));
            $endDate = date('Y-m-d', strtotime('sunday this week'));
            $period = 'This Week';
            break;
        case 'year':
            $startDate = date('Y-01-01');
            $endDate = date('Y-12-31');
            $period = 'This Year';
            break;
        case 'custom':
            if (!empty($_POST['start_date']) && !empty($_POST['end_date'])) {
                $startDate = $_POST['start_date'];
                $endDate = $_POST['end_date'];
                $period = "Custom Range: {$startDate} to {$endDate}";
            }
            break;
        case 'month':
        default:
            $startDate = date('Y-m-01');
            $endDate = date('Y-m-t');
            $period = 'This Month';
            break;
    }
}

function getOrderCount($status, $start, $end) {
    global $pdo;
    $sql = "SELECT COUNT(*) c FROM orders WHERE status=? AND created_at BETWEEN ? AND ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$status, $start . ' 00:00:00', $end . ' 23:59:59']);
    return (int)$stmt->fetch()['c'];
}

function getTotalOrderCount($start, $end) {
    global $pdo;
    $sql = "SELECT COUNT(*) c FROM orders WHERE created_at BETWEEN ? AND ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start . ' 00:00:00', $end . ' 23:59:59']);
    return (int)$stmt->fetch()['c'];
}

function getTotalRevenue($start, $end) {
    global $pdo;
    $sql = "SELECT SUM(total) s FROM orders WHERE status='complete' AND created_at BETWEEN ? AND ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start . ' 00:00:00', $end . ' 23:59:59']);
    return (float)$stmt->fetch()['s'];
}


// Stats Cards
$totalYtd = getTotalOrderCount(date('Y-01-01'), date('Y-12-31'));
$activeToday = getOrderCount('process', date('Y-m-d'), date('Y-m-d')) + getOrderCount('delivery', date('Y-m-d'), date('Y-m-d'));
$processCount = getOrderCount('process', $startDate, $endDate);
$deliveryCount = getOrderCount('delivery', $startDate, $endDate);
$completeMonth = getOrderCount('complete', date('Y-m-01'), date('Y-m-t'));
$canceledMonth = getOrderCount('canceled', date('Y-m-01'), date('Y-m-t'));
$declinedMonth = getOrderCount('declined', date('Y-m-01'), date('Y-m-t'));

// Sales Analytics
$totalOrders = getTotalOrderCount($startDate, $endDate);
$totalRevenue = getTotalRevenue($startDate, $endDate);
// Refund amount not tracked in schema, so it's 0
$totalRefund = 0;

$statusMap = ['unconfirmed', 'payment_confirmed', 'process', 'delivery', 'complete', 'canceled', 'declined'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid = (int)($_POST['order_id'] ?? 0);
    $st = $_POST['status'] ?? '';
    if ($oid && in_array($st, $statusMap, true)) {
        $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$st, $oid]);
        echo "<div class='alert alert-success'>Order status updated.</div>";
    }
}

$activeOrders = $pdo->query("SELECT * FROM orders WHERE status IN ('unconfirmed','payment_confirmed','process','delivery') ORDER BY created_at DESC LIMIT 100")->fetchAll();

?>
<h1 class="page-header">Dashboard</h1>

<div class="row">
    <div class="col-md-4">
        <div class="panel panel-primary">
            <div class="panel-heading">Total Order (Year-to-Date)</div>
            <div class="panel-body"><h2><?php echo $totalYtd; ?></h2></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="panel panel-info">
            <div class="panel-heading">Active Order (Today)</div>
            <div class="panel-body"><h2><?php echo $activeToday; ?></h2></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="panel panel-warning">
            <div class="panel-heading">Order In Process</div>
            <div class="panel-body"><h2><?php echo $processCount; ?></h2></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="panel panel-warning">
            <div class="panel-heading">Order In Delivery</div>
            <div class="panel-body"><h2><?php echo $deliveryCount; ?></h2></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="panel panel-success">
            <div class="panel-heading">Order Complete (This Month)</div>
            <div class="panel-body"><h2><?php echo $completeMonth; ?></h2></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="panel panel-danger">
            <div class="panel-heading">Order Canceled (This Month)</div>
            <div class="panel-body"><h2><?php echo $canceledMonth; ?></h2></div>
        </div>
    </div>
     <div class="col-md-4">
        <div class="panel panel-danger">
            <div class="panel-heading">Order Declined (This Month)</div>
            <div class="panel-body"><h2><?php echo $declinedMonth; ?></h2></div>
        </div>
    </div>
</div>

<h2 class="sub-header">Sales Analytics (<?php echo $period; ?>)</h2>
<form method="POST" class="form-inline">
    <div class="form-group">
        <select name="period" class="form-control" onchange="this.form.submit()">
            <option value="month" <?php echo $period == 'This Month' ? 'selected' : ''; ?>>This Month</option>
            <option value="week" <?php echo $period == 'This Week' ? 'selected' : ''; ?>>This Week</option>
            <option value="today" <?php echo $period == 'Today' ? 'selected' : ''; ?>>Today</option>
            <option value="year" <?php echo $period == 'This Year' ? 'selected' : ''; ?>>This Year</option>
        </select>
    </div>
    <!-- Basic custom date range, can be improved with date pickers -->
    <div class="form-group">
        <input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>">
        <input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>">
        <button type="submit" name="period" value="custom" class="btn btn-default">Filter</button>
    </div>
</form>

<div class="row" style="margin-top: 20px;">
    <div class="col-md-4">
        <h4>Total Order Count</h4>
        <p><?php echo $totalOrders; ?></p>
    </div>
    <div class="col-md-4">
        <h4>Total Revenue</h4>
        <p><?php echo formatCurrency($totalRevenue); ?></p>
    </div>
    <div class="col-md-4">
        <h4>Total Refund Amount</h4>
        <p><?php echo formatCurrency($totalRefund); ?></p>
    </div>
</div>


<h2 class="sub-header">Active Order Management</h2>
<div class="table-responsive">
    <table class="table table-striped">
        <thead>
            <tr>
                <th>Tracking Code</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($activeOrders as $o) : ?>
                <tr>
                    <td><?php echo htmlspecialchars($o['tracking_code']); ?></td>
                    <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
                    <td><?php echo formatCurrency($o['total']); ?></td>
                    <td>
                        <form method="post" class="form-inline">
                            <input type="hidden" name="update_status" value="1">
                            <input type="hidden" name="order_id" value="<?php echo (int)$o['id']; ?>">
                            <select name="status" class="form-control input-sm" onchange="this.form.submit()">
                                <?php foreach ($statusMap as $s) : ?>
                                    <option value="<?php echo $s; ?>" <?php echo $o['status'] === $s ? 'selected' : ''; ?>><?php echo ucfirst(str_replace('_', ' ', $s)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td><?php echo date('Y-m-d H:i', strtotime($o['created_at'])); ?></td>
                    <td>
                        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#orderDetailModal" data-id="<?php echo (int)$o['id']; ?>">Detail</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Order Detail Modal -->
<div id="orderDetailModal" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">Order Detail</h4>
            </div>
            <div class="modal-body">
                <div id="orderSummary">Loading...</div>
                <div id="proofViewer" style="margin-top:10px; display:none;">
                    <h4>Payment Proof</h4>
                    <img id="proofImage" src="" alt="Proof of Payment" class="img-responsive">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    $('#orderDetailModal').on('show.bs.modal', function(e) {
        var orderId = $(e.relatedTarget).data('id');
        $('#orderSummary').html('Loading...');
        $('#proofViewer').hide();

        $.getJSON('order_detail.php?id=' + orderId, function(data) {
            if (data && data.order) {
                var order = data.order;
                var itemsHtml = '<table class="table table-bordered">';
                itemsHtml += '<thead><tr><th>Item</th><th>Qty</th><th>Total</th></tr></thead><tbody>';
                data.items.forEach(function(item) {
                    itemsHtml += '<tr><td>' + item.item_name + '</td><td>' + item.quantity + '</td><td>' + '<?php echo formatCurrency(0); ?>'.replace('0.00', item.line_total) + '</td></tr>';
                });
                itemsHtml += '</tbody></table>';

                var summaryHtml = '<h4>Tracking: ' + order.tracking_code + '</h4>' +
                    '<p><strong>Name:</strong> ' + order.customer_name + '</p>' +
                    '<p><strong>Whatsapp:</strong> ' + order.whatsapp + '</p>' +
                    '<p><strong>Status:</strong> ' + order.status + '</p>' +
                    '<p><strong>Total:</strong> ' + '<?php echo formatCurrency(0); ?>'.replace('0.00', order.total) + '</p>' +
                    '<h4>Items</h4>' + itemsHtml;

                $('#orderSummary').html(summaryHtml);

                if (order.payment_proof_path) {
                    $('#proofImage').attr('src', '../' + order.payment_proof_path);
                    $('#proofViewer').show();
                }
            } else {
                $('#orderSummary').html('Could not load order details.');
            }
        });
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
