<?php
require_once __DIR__ . '/_auth.php';
requireLogin();
require_once __DIR__ . '/../db.php';
$msg = '';
$categories = $pdo->query('SELECT * FROM categories WHERE active=1 ORDER BY name')->fetchAll();
function ensureUploads(){ if (!is_dir(__DIR__.'/../uploads')) mkdir(__DIR__.'/../uploads'); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $action = $_POST['action'] ?? '';
  if ($action==='create') {
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['base_price'] ?? 0);
    $active = isset($_POST['active']) ? 1 : 0;
    if ($category_id && $name && $price>=0) {
      $pdo->prepare('INSERT INTO items(category_id,name,description,base_price,active) VALUES (?,?,?,?,?)')->execute([$category_id,$name,$desc,$price,$active]);
      $itemId = (int)$pdo->lastInsertId();
      ensureUploads();
      if (!empty($_FILES['images']['name'][0])) {
        $files = $_FILES['images'];
        for ($i=0;$i<count($files['name']);$i++) {
          if ($files['error'][$i]===UPLOAD_ERR_OK) {
            $ext = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
            $path = '../uploads/item_'.$itemId.'_'.time().'_'.$i.'.'.$ext;
            move_uploaded_file($files['tmp_name'][$i], __DIR__.'/'.$path);
            $pdo->prepare('INSERT INTO item_images(item_id,url,is_primary) VALUES (?,?,?)')->execute([$itemId, 'uploads/'.basename($path), $i===0?1:0]);
          }
        }
      }
      $msg='Item created';
    }
  } elseif ($action==='update') {
    $id = (int)($_POST['id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['base_price'] ?? 0);
    $active = isset($_POST['active']) ? 1 : 0;
    if ($id && $category_id && $name) {
      $pdo->prepare('UPDATE items SET category_id=?, name=?, description=?, base_price=?, active=? WHERE id=?')->execute([$category_id,$name,$desc,$price,$active,$id]);
      ensureUploads();
      if (!empty($_FILES['images']['name'][0])) {
        $files = $_FILES['images'];
        for ($i=0;$i<count($files['name']);$i++) {
          if ($files['error'][$i]===UPLOAD_ERR_OK) {
            $ext = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
            $path = '../uploads/item_'.$id.'_'.time().'_'.$i.'.'.$ext;
            move_uploaded_file($files['tmp_name'][$i], __DIR__.'/'.$path);
            $pdo->prepare('INSERT INTO item_images(item_id,url,is_primary) VALUES (?,?,0)')->execute([$id, 'uploads/'.basename($path)]);
          }
        }
      }
      if (isset($_POST['primary_image'])) {
        $imgId = (int)$_POST['primary_image'];
        $pdo->prepare('UPDATE item_images SET is_primary=0 WHERE item_id=?')->execute([$id]);
        $pdo->prepare('UPDATE item_images SET is_primary=1 WHERE id=? AND item_id=?')->execute([$imgId,$id]);
      }
      if (!empty($_POST['delete_image'])) {
        foreach ($_POST['delete_image'] as $imgId) { $pdo->prepare('DELETE FROM item_images WHERE id=? AND item_id=?')->execute([(int)$imgId,$id]); }
      }
      $msg='Item updated';
    }
  } elseif ($action==='delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) { $pdo->prepare('DELETE FROM items WHERE id=?')->execute([$id]); $pdo->prepare('DELETE FROM item_images WHERE item_id=?')->execute([$id]); $msg='Item deleted'; }
  }
}
$items = $pdo->query('SELECT i.*, c.name AS category_name FROM items i JOIN categories c ON c.id=i.category_id ORDER BY i.name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Menu Items</title><link rel="stylesheet" href="../css/bootstrap.min.css"><style>.sidebar{position:fixed;top:0;bottom:0;width:220px;background:#f8f8f8;border-right:1px solid #e7e7e7;padding-top:20px}.content{margin-left:240px;padding:20px}.thumb{width:60px;height:60px;object-fit:cover;border:1px solid #ddd;margin-right:6px}</style></head>
<body>
<div class="sidebar">
  <ul class="nav nav-pills nav-stacked">
    <li><a href="index.php">Dashboard</a></li>
    <li><a href="menu_types.php">Menu Types</a></li>
    <li class="active"><a href="menu_items.php">Menu Items</a></li>
    <li><a href="variants.php">Variants</a></li>
    <li><a href="banners.php">Banners</a></li>
    <li><a href="articles.php">Articles</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</div>
<div class="content">
  <h3>Menu Items</h3>
  <?php if ($msg): ?><div class="alert alert-success"><?php echo $msg; ?></div><?php endif; ?>
  <div class="row">
    <div class="col-sm-6">
      <h4>Create Item</h4>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Category</label><select name="category_id" class="form-control" required><?php foreach ($categories as $c){ echo '<option value="'.(int)$c['id'].'">'.htmlspecialchars($c['name']).'</option>'; } ?></select></div>
        <div class="form-group"><label>Name</label><input name="name" type="text" class="form-control" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control"></textarea></div>
        <div class="form-group"><label>Base Price</label><input name="base_price" type="number" class="form-control" min="0" step="1" required></div>
        <div class="checkbox"><label><input type="checkbox" name="active" checked> Active</label></div>
        <div class="form-group"><label>Images</label><input type="file" name="images[]" class="form-control" accept="image/*" multiple></div>
        <button class="btn btn-primary" type="submit">Create</button>
      </form>
    </div>
    <div class="col-sm-6">
      <h4>Existing Items</h4>
      <table class="table table-bordered"><thead><tr><th>Name</th><th>Category</th><th>Price</th><th>Active</th><th>Images</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($items as $it): $imgs=$pdo->prepare('SELECT * FROM item_images WHERE item_id=? ORDER BY is_primary DESC, id ASC'); $imgs->execute([$it['id']]); $imgs=$imgs->fetchAll(); ?>
        <tr>
          <td><?php echo htmlspecialchars($it['name']); ?></td>
          <td><?php echo htmlspecialchars($it['category_name']); ?></td>
          <td><?php echo number_format((float)$it['base_price'],0,',','.'); ?></td>
          <td><?php echo $it['active']? 'Yes':'No'; ?></td>
          <td><?php foreach ($imgs as $im){ echo '<img class="thumb" src="../'.htmlspecialchars($im['url']).'" alt="">'; } ?></td>
          <td>
            <button class="btn btn-xs btn-default" data-toggle="modal" data-target="#editModal" data-id="<?php echo (int)$it['id']; ?>">Edit</button>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this item?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$it['id']; ?>"><button class="btn btn-xs btn-danger" type="submit">Delete</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>

<div id="editModal" class="modal fade" tabindex="-1" role="dialog"><div class="modal-dialog modal-lg" role="document"><div class="modal-content">
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="update"><input type="hidden" name="id" id="editId">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button><h4 class="modal-title">Edit Item</h4></div>
    <div class="modal-body">
      <div class="row">
        <div class="col-sm-6">
          <div class="form-group"><label>Category</label><select name="category_id" id="editCategory" class="form-control" required><?php foreach ($categories as $c){ echo '<option value="'.(int)$c['id'].'">'.htmlspecialchars($c['name']).'</option>'; } ?></select></div>
          <div class="form-group"><label>Name</label><input name="name" id="editName" type="text" class="form-control" required></div>
          <div class="form-group"><label>Description</label><textarea name="description" id="editDesc" class="form-control"></textarea></div>
          <div class="form-group"><label>Base Price</label><input name="base_price" id="editPrice" type="number" class="form-control" min="0" step="1" required></div>
          <div class="checkbox"><label><input type="checkbox" name="active" id="editActive"> Active</label></div>
        </div>
        <div class="col-sm-6">
          <label>Upload Images</label><input type="file" name="images[]" class="form-control" accept="image/*" multiple>
          <div id="editImages" style="margin-top:10px"></div>
        </div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button><button class="btn btn-primary" type="submit">Save</button></div>
  </form>
</div></div></div>

<script src="../js/jquery.js"></script><script src="../js/bootstrap.min.js"></script>
<script>
$('#editModal').on('show.bs.modal', function(e){
  var b=$(e.relatedTarget); var id=b.data('id'); $('#editId').val(id);
  $.getJSON('variants.php?action=item&id='+id, function(d){ $('#editName').val(d.item.name); $('#editDesc').val(d.item.description); $('#editPrice').val(d.item.base_price); $('#editActive').prop('checked', d.item.active==1); $('#editCategory').val(d.item.category_id); var html=''; d.images.forEach(function(im){ html += '<div style="margin-bottom:6px"><img class="thumb" src="../'+im.url+'"> Primary <input type="radio" name="primary_image" value="'+im.id+'" '+(im.is_primary==1?'checked':'')+'> Delete <input type="checkbox" name="delete_image[]" value="'+im.id+'"></div>'; }); $('#editImages').html(html); });
});
</script>
</body></html>
