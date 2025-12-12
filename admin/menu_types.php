<?php
require_once __DIR__ . '/_auth.php';
requireLogin();
require_once __DIR__ . '/../db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $action = $_POST['action'] ?? '';
  if ($action==='create') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;
    if ($name) { $stmt = $pdo->prepare('INSERT INTO categories(name, description, active) VALUES (?,?,?)'); $stmt->execute([$name,$desc,$active]); $msg='Created'; }
  } elseif ($action==='update') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;
    if ($id && $name) { $stmt = $pdo->prepare('UPDATE categories SET name=?, description=?, active=? WHERE id=?'); $stmt->execute([$name,$desc,$active,$id]); $msg='Updated'; }
  } elseif ($action==='delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) { $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]); $msg='Deleted'; }
  }
}
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Menu Categories</title><link rel="stylesheet" href="../css/bootstrap.min.css"><style>.sidebar{position:fixed;top:0;bottom:0;width:220px;background:#f8f8f8;border-right:1px solid #e7e7e7;padding-top:20px}.content{margin-left:240px;padding:20px}</style></head>
<body>
<div class="sidebar">
  <ul class="nav nav-pills nav-stacked">
    <li><a href="index.php">Dashboard</a></li>
    <li class="active"><a href="menu_types.php">Menu Types</a></li>
    <li><a href="menu_items.php">Menu Items</a></li>
    <li><a href="variants.php">Variants</a></li>
    <li><a href="banners.php">Banners</a></li>
    <li><a href="articles.php">Articles</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</div>
<div class="content">
  <h3>Menu Categories</h3>
  <?php if ($msg): ?><div class="alert alert-success"><?php echo $msg; ?></div><?php endif; ?>
  <div class="row">
    <div class="col-sm-6">
      <h4>Create Category</h4>
      <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Name</label><input name="name" type="text" class="form-control" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control"></textarea></div>
        <div class="checkbox"><label><input type="checkbox" name="active" checked> Active</label></div>
        <button class="btn btn-primary" type="submit">Create</button>
      </form>
    </div>
    <div class="col-sm-6">
      <h4>Existing Categories</h4>
      <table class="table table-bordered"><thead><tr><th>Name</th><th>Active</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($cats as $c): ?>
        <tr>
          <td><?php echo htmlspecialchars($c['name']); ?></td>
          <td><?php echo $c['active'] ? 'Yes' : 'No'; ?></td>
          <td>
            <button class="btn btn-xs btn-default" data-toggle="modal" data-target="#editModal" data-id="<?php echo (int)$c['id']; ?>" data-name="<?php echo htmlspecialchars($c['name']); ?>" data-desc="<?php echo htmlspecialchars($c['description']); ?>" data-active="<?php echo (int)$c['active']; ?>">Edit</button>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this category?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>"><button class="btn btn-xs btn-danger" type="submit">Delete</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>

<div id="editModal" class="modal fade" tabindex="-1" role="dialog"><div class="modal-dialog" role="document"><div class="modal-content">
  <form method="post">
    <input type="hidden" name="action" value="update"><input type="hidden" name="id" id="editId">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button><h4 class="modal-title">Edit Category</h4></div>
    <div class="modal-body">
      <div class="form-group"><label>Name</label><input name="name" id="editName" type="text" class="form-control" required></div>
      <div class="form-group"><label>Description</label><textarea name="description" id="editDesc" class="form-control"></textarea></div>
      <div class="checkbox"><label><input type="checkbox" name="active" id="editActive"> Active</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Save</button></div>
  </form>
</div></div></div>

<script src="../js/jquery.js"></script><script src="../js/bootstrap.min.js"></script>
<script>
$('#editModal').on('show.bs.modal', function(e){ var b=$(e.relatedTarget); $('#editId').val(b.data('id')); $('#editName').val(b.data('name')); $('#editDesc').val(b.data('desc')); $('#editActive').prop('checked', b.data('active')==1); });
</script>
</body></html>
