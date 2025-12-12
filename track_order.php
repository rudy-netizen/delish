<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$order = null;
$order_items = [];
$tracking_code = '';

if (isset($_GET['tracking_code'])) {
    $tracking_code = trim($_GET['tracking_code']);
    if ($tracking_code) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE tracking_code = ?");
        $stmt->execute([$tracking_code]);
        $order = $stmt->fetch();
        if ($order) {
            $items_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $items_stmt->execute([$order['id']]);
            $order_items = $items_stmt->fetchAll();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Track Your Order</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=Edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="navbar navbar-default navbar-static-top" role="navigation">
    <div class="container">
        <div class="navbar-header">
            <a href="index.php" class="navbar-brand">Restaurant</a>
        </div>
        <div class="collapse navbar-collapse">
            <ul class="nav navbar-nav navbar-right">
                <li><a href="index.php">Home</a></li>
            </ul>
        </div>
    </div>
</div>

<section id="track-order" style="padding-top: 100px; padding-bottom: 100px;">
    <div class="container">
        <div class="row">
            <div class="col-md-offset-2 col-md-8">
                <div class="wow fadeInUp section-title" data-wow-delay="0.3s">
                    <h2>Track Your Order</h2>
                </div>
                <form method="GET" class="form-inline text-center">
                    <div class="form-group">
                        <input type="text" name="tracking_code" class="form-control" placeholder="Enter your tracking code" value="<?php echo htmlspecialchars($tracking_code); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Track</button>
                </form>

                <?php if (isset($_GET['tracking_code'])): ?>
                    <div id="order-details" style="margin-top: 40px;">
                        <?php if ($order): ?>
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h3 class="panel-title">Order Status: <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?></h3>
                                </div>
                                <div class="panel-body">
                                    <p><strong>Tracking Code:</strong> <?php echo htmlspecialchars($order['tracking_code']); ?></p>
                                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                                    <p><strong>Total Amount:</strong> <?php echo formatCurrency($order['total']); ?></p>
                                    <p><strong>Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
                                    <h4>Items Ordered</h4>
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Quantity</th>
                                                <th>Price</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($order_items as $item): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td><?php echo formatCurrency($item['line_total']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-danger">Order with the provided tracking code was not found.</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/_footer_minimal.php'; ?>

</body>
</html>
