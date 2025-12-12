<?php
require_once __DIR__ . '/_auth.php';
requireLogin();
require_once __DIR__ . '/../db.php';
$action = $_GET['action'] ?? '';
if ($action==='item') {
  $id = (int)($_GET['id'] ?? 0);
  $stmt = $pdo->prepare('SELECT * FROM items WHERE id=?');
  $stmt->execute([$id]);
  $item = $stmt->fetch();
  $imgs = $pdo->prepare('SELECT * FROM item_images WHERE item_id=? ORDER BY is_primary DESC, id ASC');
  $imgs->execute([$id]);
  $images = $imgs->fetchAll();
  header('Content-Type: application/json');
  echo json_encode(['item'=>$item,'images'=>$images]);
  exit;
}
$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $act = $_POST['action'] ?? '';
  if ($act==='add_base') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $label = trim($_POST['label'] ?? '');
    $delta = (float)($_POST['price_delta'] ?? 0);
    if ($item_id && $label) { $pdo->prepare('INSERT INTO base_variants(item_id,label,price_delta) VALUES (?,?,?)')->execute([$item_id,$label,$delta]); $msg='Base variant added'; }
  } elseif ($act==='add_additional') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $label = trim($_POST['label'] ?? '');
    $delta = (float)($_POST['price_delta'] ?? 0);
    if ($item_id && $label) { $pdo->prepare('INSERT INTO additional_variants(item_id,label,price_delta,active) VALUES (?,?,?,1)')->execute([$item_id,$label,$delta]); $msg='Additional variant added'; }
  } elseif ($act==='delete_base') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) { $pdo->prepare('DELETE FROM base_variants WHERE id=?')->execute([$id]); $msg='Deleted'; }
  } elseif ($act==='delete_additional') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) { $pdo->prepare('DELETE FROM additional_variants WHERE id=?')->execute([$id]); $msg='Deleted'; }
  }
}
$items = $pdo->query('SELECT id,name FROM items ORDER BY name')->fetchAll();
$currentItemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : (count($items)? (int)$items[0]['id'] : 0);
$base = []; $addv = [];
if ($currentItemId) {
  $s = $pdo->prepare('SELECT * FROM base_variants WHERE item_id=?'); $s->execute([$currentItemId]); $base = $s->fetchAll();
  $s2 = $pdo->prepare('SELECT * FROM additional_variants WHERE item_id=?'); $s2->execute([$currentItemId]); $addv = $s2->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Variants</title><link rel="stylesheet" href="../css/bootstrap.min.css"><style>.sidebar{position:fixed;top:0;bottom:0;width:220px;background:#f8f8f8;border-right:1px solid #e7e7e7;padding-top:20px}.content{margin-left:240px;padding:20px}</style></head>
<body>
<div class="sidebar">
  <ul class="nav nav-pills nav-stacked">
    <li><a href="index.php">Dashboard</a></li>
    <li><a href="menu_types.php">Menu Types</a></li>
    <li><a href="menu_items.php">Menu Items</a></li>
    <li class="active"><a href="variants.php">Variants</a></li>
    <li><a href="banners.php">Banners</a></li>
    <li><a href="articles.php">Articles</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</div>
<div class="content">
  <h3>Variants</h3>
  <?php if ($msg): ?><div class="alert alert-success"><?php echo $msg; ?></div><?php endif; ?>
  <form method="get" class="form-inline"><div class="form-group"><label>Item</label> <select name="item_id" class="form-control" onchange="this.form.submit()"><?php foreach ($items as $it){ echo '<option value="'.(int)$it['id'].'" '.($currentItemId==$it['id']?'selected':'').'>'.htmlspecialchars($it['name']).'</option>'; } ?></select></div></form>
  <div class="row" style="margin-top:15px">
    <div class="col-sm-6">
      <h4>Base Variants</h4>
      <form method="post" class="form-inline" style="margin-bottom:10px"><input type="hidden" name="action" value="add_base"><input type="hidden" name="item_id" value="<?php echo (int)$currentItemId; ?>"> <input name="label" type="text" class="form-control" placeholder="Label" required> <input name="price_delta" type="number" class="form-control" step="1" placeholder="Delta"> <button class="btn btn-primary" type="submit">Add</button></form>
      <table class="table table-bordered"><thead><tr><th>Label</th><th>Delta</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($base as $b): ?>
        <tr><td><?php echo htmlspecialchars($b['label']); ?></td><td><?php echo number_format((float)$b['price_delta'],0,',','.'); ?></td><td><form method="post" style="display:inline" onsubmit="return confirm('Delete?')"><input type="hidden" name="action" value="delete_base"><input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>"><button class="btn btn-xs btn-danger" type="submit">Delete</button></form></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="col-sm-6">
      <h4>Additional Variants</h4>
      <form method="post" class="form-inline" style="margin-bottom:10px"><input type="hidden" name="action" value="add_additional"><input type="hidden" name="item_id" value="<?php echo (int)$currentItemId; ?>"> <input name="label" type="text" class="form-control" placeholder="Label" required> <input name="price_delta" type="number" class="form-control" step="1" placeholder="Delta"> <button class="btn btn-primary" type="submit">Add</button></form>
      <table class="table table-bordered"><thead><tr><th>Label</th><th>Delta</th><th>Active</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($addv as $a): ?>
        <tr><td><?php echo htmlspecialchars($a['label']); ?></td><td><?php echo number_format((float)$a['price_delta'],0,',','.'); ?></td><td><?php echo $a['active']? 'Yes':'No'; ?></td><td><form method="post" style="display:inline" onsubmit="return confirm('Delete?')"><input type="hidden" name="action" value="delete_additional"><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><button class="btn btn-xs btn-danger" type="submit">Delete</button></form></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>
<script src="../js/jquery.js"></script><script src="../js/bootstrap.min.js"></script>
</body></html>
