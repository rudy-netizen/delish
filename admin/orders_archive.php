<?php
require_once __DIR__ . '/_auth.php';
requireLogin();
require_once __DIR__ . '/../db.php';
$status = $_GET['status'] ?? 'all';
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$where = [];$params=[];
if ($status && $status!=='all') { $where[] = 'status=?'; $params[] = $status; }
if ($start) { $where[] = 'DATE(created_at) >= ?'; $params[] = $start; }
if ($end) { $where[] = 'DATE(created_at) <= ?'; $params[] = $end; }
$sql = 'SELECT * FROM orders'.(count($where)? ' WHERE '.implode(' AND ',$where):'').' ORDER BY created_at DESC LIMIT 500';
$stmt = $pdo->prepare($sql); $stmt->execute($params); $orders = $stmt->fetchAll();
$statusMap = ['unconfirmed','payment_confirmed','process','delivery','complete','canceled','declined'];
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Orders Archive</title><link rel="stylesheet" href="../css/bootstrap.min.css"><style>.sidebar{position:fixed;top:0;bottom:0;width:220px;background:#f8f8f8;border-right:1px solid #e7e7e7;padding-top:20px}.content{margin-left:240px;padding:20px}</style></head>
<body>
<div class="sidebar">
  <ul class="nav nav-pills nav-stacked">
    <li><a href="index.php">Dashboard</a></li>
    <li><a href="menu_types.php">Menu Types</a></li>
    <li><a href="menu_items.php">Menu Items</a></li>
    <li><a href="variants.php">Variants</a></li>
    <li><a href="banners.php">Banners</a></li>
    <li><a href="articles.php">Articles</a></li>
    <li class="active"><a href="orders_archive.php">Orders Archive</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</div>
<div class="content">
  <h3>Orders Archive</h3>
  <form class="form-inline" method="get" style="margin-bottom:10px">
    <div class="form-group"><label>Start</label> <input type="date" name="start" class="form-control" value="<?php echo htmlspecialchars($start); ?>"></div>
    <div class="form-group"><label>End</label> <input type="date" name="end" class="form-control" value="<?php echo htmlspecialchars($end); ?>"></div>
    <div class="form-group"><label>Status</label> <select name="status" class="form-control"><option value="all" <?php echo $status==='all'?'selected':''; ?>>All</option><?php foreach ($statusMap as $s){ echo '<option value="'.$s.'" '.($status===$s?'selected':'').'>'.ucfirst(str_replace('_',' ',$s)).'</option>'; } ?></select></div>
    <button class="btn btn-primary" type="submit">Filter</button>
  </form>
  <table class="table table-bordered"><thead><tr><th>Tracking</th><th>Customer</th><th>Total</th><th>Status</th><th>Created</th></tr></thead><tbody>
    <?php foreach ($orders as $o): ?>
    <tr>
      <td><?php echo htmlspecialchars($o['tracking_code']); ?></td>
      <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
      <td>Rp <?php echo number_format((float)$o['total'],0,',','.'); ?></td>
      <td><?php echo ucfirst(str_replace('_',' ',$o['status'])); ?></td>
      <td><?php echo htmlspecialchars($o['created_at']); ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody></table>
</div>
<script src="../js/jquery.js"></script><script src="../js/bootstrap.min.js"></script>
</body></html>
