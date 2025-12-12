<?php
require_once __DIR__ . '/_auth.php';
requireLogin();
require_once __DIR__ . '/../db.php';
$y = date('Y');
$m = date('m');
$today = date('Y-m-d');
$totalYtd = (int)$pdo->query('SELECT COUNT(*) c FROM orders WHERE YEAR(created_at)='.$y)->fetch()['c'];
$activeToday = (int)$pdo->query("SELECT COUNT(*) c FROM orders WHERE DATE(created_at)='{$today}' AND status IN ('unconfirmed','payment_confirmed','process','delivery')")->fetch()['c'];
$processCount = (int)$pdo->query("SELECT COUNT(*) c FROM orders WHERE status='process'")->fetch()['c'];
$deliveryCount = (int)$pdo->query("SELECT COUNT(*) c FROM orders WHERE status='delivery'")->fetch()['c'];
$completeMonth = (int)$pdo->query("SELECT COUNT(*) c FROM orders WHERE status='complete' AND YEAR(created_at)={$y} AND MONTH(created_at)={$m}")->fetch()['c'];
$canceledMonth = (int)$pdo->query("SELECT COUNT(*) c FROM orders WHERE status='canceled' AND YEAR(created_at)={$y} AND MONTH(created_at)={$m}")->fetch()['c'];
$declinedMonth = (int)$pdo->query("SELECT COUNT(*) c FROM orders WHERE status='declined' AND YEAR(created_at)={$y} AND MONTH(created_at)={$m}")->fetch()['c'];
$revenue = (float)$pdo->query('SELECT COALESCE(SUM(total),0) s FROM orders')->fetch()['s'];
$statusMap = ['unconfirmed','payment_confirmed','process','delivery','complete','canceled','declined'];
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_status'])) {
  $oid = (int)($_POST['order_id'] ?? 0);
  $st = $_POST['status'] ?? '';
  if ($oid && in_array($st,$statusMap,true)) {
    $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$st,$oid]);
  }
}
$activeOrders = $pdo->query("SELECT * FROM orders WHERE status IN ('unconfirmed','payment_confirmed','process','delivery') ORDER BY created_at DESC LIMIT 100")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Dashboard</title><link rel="stylesheet" href="../css/bootstrap.min.css"><style>.sidebar{position:fixed;top:0;bottom:0;width:220px;background:#f8f8f8;border-right:1px solid #e7e7e7;padding-top:20px}.content{margin-left:240px;padding:20px}</style></head>
<body>
<div class="sidebar">
  <ul class="nav nav-pills nav-stacked">
    <li class="active"><a href="index.php">Dashboard</a></li>
    <li><a href="menu_types.php">Menu Types</a></li>
    <li><a href="menu_items.php">Menu Items</a></li>
    <li><a href="variants.php">Variants</a></li>
    <li><a href="banners.php">Banners</a></li>
    <li><a href="articles.php">Articles</a></li>
    <li><a href="orders_archive.php">Orders Archive</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</div>
<div class="content">
  <h3>Dashboard</h3>
  <div class="row">
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Total Order (YTD)</strong><div><?php echo $totalYtd; ?></div></div></div></div>
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Active Order (Today)</strong><div><?php echo $activeToday; ?></div></div></div></div>
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Order Process</strong><div><?php echo $processCount; ?></div></div></div></div>
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Order In Delivery</strong><div><?php echo $deliveryCount; ?></div></div></div></div>
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Order Complete (This Month)</strong><div><?php echo $completeMonth; ?></div></div></div></div>
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Order Canceled (This Month)</strong><div><?php echo $canceledMonth; ?></div></div></div></div>
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Order Declined (This Month)</strong><div><?php echo $declinedMonth; ?></div></div></div></div>
  </div>
  <h4>Sales Analytics</h4>
  <div class="row">
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Total Revenue</strong><div>Rp <?php echo number_format($revenue,0,',','.'); ?></div></div></div></div>
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Total Orders</strong><div><?php echo $totalYtd; ?></div></div></div></div>
    <div class="col-sm-4"><div class="panel panel-default"><div class="panel-body"><strong>Total Refund Amount</strong><div>Rp 0</div></div></div></div>
  </div>
  <h4 style="margin-top:20px">Order Management</h4>
  <table class="table table-bordered"><thead><tr><th>Tracking</th><th>Customer</th><th>Total</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($activeOrders as $o): ?>
    <tr>
      <td><?php echo htmlspecialchars($o['tracking_code']); ?></td>
      <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
      <td>Rp <?php echo number_format((float)$o['total'],0,',','.'); ?></td>
      <td>
        <form method="post" class="form-inline">
          <input type="hidden" name="update_status" value="1"><input type="hidden" name="order_id" value="<?php echo (int)$o['id']; ?>">
          <select name="status" class="form-control">
            <?php foreach ($statusMap as $s): ?>
              <option value="<?php echo $s; ?>" <?php echo $o['status']===$s?'selected':''; ?>><?php echo ucfirst(str_replace('_',' ',$s)); ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-default btn-sm" type="submit">Save</button>
        </form>
      </td>
      <td><?php echo htmlspecialchars($o['created_at']); ?></td>
      <td>
        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#orderDetailModal" data-id="<?php echo (int)$o['id']; ?>">Detail</button>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody></table>
  <p><a class="btn btn-link" href="orders_archive.php">View all orders (archive & filters)</a></p>
</div>
<script src="../js/jquery.js"></script><script src="../js/bootstrap.min.js"></script>
<div id="orderDetailModal" class="modal fade" tabindex="-1" role="dialog"><div class="modal-dialog modal-lg" role="document"><div class="modal-content">
  <div class="modal-header"><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button><h4 class="modal-title">Order Detail</h4></div>
  <div class="modal-body">
    <div id="orderSummary"></div>
    <div id="proofViewer" style="margin-top:10px">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px"><button id="zoomOut" class="btn btn-default btn-xs">-</button><input id="zoomRange" type="range" min="100" max="300" value="100" style="width:200px"><button id="zoomIn" class="btn btn-default btn-xs">+</button></div>
      <div style="border:1px solid #ddd;overflow:hidden;height:400px"><img id="proofImage" src="" alt="Proof" style="transform-origin:center center; transform: scale(1); display:block; max-width:100%"></div>
    </div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button></div>
</div></div></div>
<script>
$('#orderDetailModal').on('show.bs.modal', function(e){ var b=$(e.relatedTarget); var id=b.data('id'); $('#orderSummary').html('Loading...'); $('#proofImage').attr('src',''); $.getJSON('order_detail.php?id='+id, function(d){ var html='Tracking: '+d.order.tracking_code+'<br>Name: '+d.order.customer_name+'<br>Whatsapp: '+d.order.whatsapp+'<br>Status: '+d.order.status+'<br>Total: Rp '+(Math.round(d.order.total)).toLocaleString('id-ID')+'<br><br><table class="table table-bordered"><thead><tr><th>Item</th><th>Qty</th><th>Total</th></tr></thead><tbody>'; d.items.forEach(function(it){ html+='<tr><td>'+it.item_name+'</td><td>'+it.quantity+'</td><td>Rp '+(Math.round(it.line_total)).toLocaleString('id-ID')+'</td></tr>'; }); html+='</tbody></table>'; $('#orderSummary').html(html); if (d.order.payment_proof_path) { $('#proofImage').attr('src','../'+d.order.payment_proof_path); } }); });
function applyZoom(v){ var s=parseInt(v||'100',10)/100; $('#proofImage').css('transform','scale('+s+')'); }
$('#zoomRange').on('input change', function(){ applyZoom(this.value); });
$('#zoomIn').on('click', function(){ var v=parseInt($('#zoomRange').val(),10); v=Math.min(300,v+10); $('#zoomRange').val(v); applyZoom(v); });
$('#zoomOut').on('click', function(){ var v=parseInt($('#zoomRange').val(),10); v=Math.max(100,v-10); $('#zoomRange').val(v); applyZoom(v); });
</script>
</body></html>
