<?php
require_once __DIR__ . '/_auth.php';
requireLogin();
require_once __DIR__ . '/../db.php';
$msg='';
function ensureUploads(){ if (!is_dir(__DIR__.'/../uploads')) mkdir(__DIR__.'/../uploads'); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $action = $_POST['action'] ?? '';
  if ($action==='create') {
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;
    $sort = (int)($_POST['sort_order'] ?? 0);
    $img = null;
    ensureUploads();
    if (isset($_FILES['image']) && $_FILES['image']['error']===UPLOAD_ERR_OK) {
      $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
      $path = '../uploads/banner_'.time().'_'.mt_rand(1000,9999).'.'.$ext;
      move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/'.$path);
      $img = 'uploads/'.basename($path);
    }
    if ($img) { $pdo->prepare('INSERT INTO banners(title,subtitle,image_url,sort_order,active) VALUES (?,?,?,?,?)')->execute([$title,$subtitle,$img,$sort,$active]); $msg='Banner created'; }
  } elseif ($action==='update') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;
    $sort = (int)($_POST['sort_order'] ?? 0);
    ensureUploads();
    $imgSet=''; $params=[];
    if (isset($_FILES['image']) && $_FILES['image']['error']===UPLOAD_ERR_OK) {
      $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
      $path = '../uploads/banner_'.time().'_'.mt_rand(1000,9999).'.'.$ext;
      move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/'.$path);
      $imgSet = ', image_url=?'; $params[] = 'uploads/'.basename($path);
    }
    $sql = 'UPDATE banners SET title=?, subtitle=?, sort_order=?, active=?' . $imgSet . ' WHERE id=?';
    $params = array_merge([$title,$subtitle,$sort,$active], $params, [$id]);
    $pdo->prepare($sql)->execute($params);
    $msg='Banner updated';
  } elseif ($action==='delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) { $pdo->prepare('DELETE FROM banners WHERE id=?')->execute([$id]); $msg='Banner deleted'; }
  }
}
$banners = $pdo->query('SELECT * FROM banners ORDER BY sort_order, id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Banners</title><link rel="stylesheet" href="../css/bootstrap.min.css"><style>.sidebar{position:fixed;top:0;bottom:0;width:220px;background:#f8f8f8;border-right:1px solid #e7e7e7;padding-top:20px}.content{margin-left:240px;padding:20px}.thumb{width:100px;height:60px;object-fit:cover;border:1px solid #ddd;margin-right:6px}</style></head>
<body>
<div class="sidebar">
  <ul class="nav nav-pills nav-stacked">
    <li><a href="index.php">Dashboard</a></li>
    <li><a href="menu_types.php">Menu Types</a></li>
    <li><a href="menu_items.php">Menu Items</a></li>
    <li><a href="variants.php">Variants</a></li>
    <li class="active"><a href="banners.php">Banners</a></li>
    <li><a href="articles.php">Articles</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</div>
<div class="content">
  <h3>Banners</h3>
  <?php if ($msg): ?><div class="alert alert-success"><?php echo $msg; ?></div><?php endif; ?>
  <div class="row">
    <div class="col-sm-6">
      <h4>Create Banner</h4>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Title</label><input name="title" type="text" class="form-control"></div>
        <div class="form-group"><label>Subtitle</label><input name="subtitle" type="text" class="form-control"></div>
        <div class="form-group"><label>Order</label><input name="sort_order" type="number" class="form-control" value="0"></div>
        <div class="checkbox"><label><input type="checkbox" name="active" checked> Active</label></div>
        <div class="form-group"><label>Image</label><input type="file" name="image" class="form-control" accept="image/*" required></div>
        <button class="btn btn-primary" type="submit">Create</button>
      </form>
    </div>
    <div class="col-sm-6">
      <h4>Existing Banners</h4>
      <table class="table table-bordered"><thead><tr><th>Image</th><th>Title</th><th>Active</th><th>Order</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($banners as $b): ?>
        <tr>
          <td><img class="thumb" src="../<?php echo htmlspecialchars($b['image_url']); ?>" alt=""></td>
          <td><?php echo htmlspecialchars($b['title']); ?></td>
          <td><?php echo $b['active']? 'Yes':'No'; ?></td>
          <td><?php echo (int)$b['sort_order']; ?></td>
          <td>
            <button class="btn btn-xs btn-default" data-toggle="modal" data-target="#editModal" data-id="<?php echo (int)$b['id']; ?>" data-title="<?php echo htmlspecialchars($b['title']); ?>" data-subtitle="<?php echo htmlspecialchars($b['subtitle']); ?>" data-order="<?php echo (int)$b['sort_order']; ?>" data-active="<?php echo (int)$b['active']; ?>">Edit</button>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this banner?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>"><button class="btn btn-xs btn-danger" type="submit">Delete</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>

<div id="editModal" class="modal fade" tabindex="-1" role="dialog"><div class="modal-dialog" role="document"><div class="modal-content">
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="update"><input type="hidden" name="id" id="editId">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button><h4 class="modal-title">Edit Banner</h4></div>
    <div class="modal-body">
      <div class="form-group"><label>Title</label><input name="title" id="editTitle" type="text" class="form-control"></div>
      <div class="form-group"><label>Subtitle</label><input name="subtitle" id="editSubtitle" type="text" class="form-control"></div>
      <div class="form-group"><label>Order</label><input name="sort_order" id="editOrder" type="number" class="form-control"></div>
      <div class="checkbox"><label><input type="checkbox" name="active" id="editActive"> Active</label></div>
      <div class="form-group"><label>Replace Image</label><input type="file" name="image" class="form-control" accept="image/*"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button><button class="btn btn-primary" type="submit">Save</button></div>
  </form>
</div></div></div>

<script src="../js/jquery.js"></script><script src="../js/bootstrap.min.js"></script>
<script>
$('#editModal').on('show.bs.modal', function(e){ var b=$(e.relatedTarget); $('#editId').val(b.data('id')); $('#editTitle').val(b.data('title')); $('#editSubtitle').val(b.data('subtitle')); $('#editOrder').val(b.data('order')); $('#editActive').prop('checked', b.data('active')==1); });
</script>
</body></html>
