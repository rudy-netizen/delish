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
    $content = trim($_POST['content'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;
    $img = null;
    ensureUploads();
    if (isset($_FILES['image']) && $_FILES['image']['error']===UPLOAD_ERR_OK) {
      $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
      $path = '../uploads/article_'.time().'_'.mt_rand(1000,9999).'.'.$ext;
      move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/'.$path);
      $img = 'uploads/'.basename($path);
    }
    if ($title) { $pdo->prepare('INSERT INTO articles(title,content,image_url,active) VALUES (?,?,?,?)')->execute([$title,$content,$img,$active]); $msg='Article created'; }
  } elseif ($action==='update') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;
    ensureUploads();
    $imgSet=''; $params=[];
    if (isset($_FILES['image']) && $_FILES['image']['error']===UPLOAD_ERR_OK) {
      $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
      $path = '../uploads/article_'.time().'_'.mt_rand(1000,9999).'.'.$ext;
      move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/'.$path);
      $imgSet = ', image_url=?'; $params[] = 'uploads/'.basename($path);
    }
    $sql = 'UPDATE articles SET title=?, content=?, active=?' . $imgSet . ' WHERE id=?';
    $params = array_merge([$title,$content,$active], $params, [$id]);
    $pdo->prepare($sql)->execute($params);
    $msg='Article updated';
  } elseif ($action==='delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) { $pdo->prepare('DELETE FROM articles WHERE id=?')->execute([$id]); $msg='Article deleted'; }
  }
}
$articles = $pdo->query('SELECT * FROM articles ORDER BY created_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Articles</title><link rel="stylesheet" href="../css/bootstrap.min.css"><style>.sidebar{position:fixed;top:0;bottom:0;width:220px;background:#f8f8f8;border-right:1px solid #e7e7e7;padding-top:20px}.content{margin-left:240px;padding:20px}.thumb{width:100px;height:60px;object-fit:cover;border:1px solid #ddd;margin-right:6px}</style></head>
<body>
<div class="sidebar">
  <ul class="nav nav-pills nav-stacked">
    <li><a href="index.php">Dashboard</a></li>
    <li><a href="menu_types.php">Menu Types</a></li>
    <li><a href="menu_items.php">Menu Items</a></li>
    <li><a href="variants.php">Variants</a></li>
    <li><a href="banners.php">Banners</a></li>
    <li class="active"><a href="articles.php">Articles</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</div>
<div class="content">
  <h3>Articles</h3>
  <?php if ($msg): ?><div class="alert alert-success"><?php echo $msg; ?></div><?php endif; ?>
  <div class="row">
    <div class="col-sm-6">
      <h4>Create Article</h4>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Title</label><input name="title" type="text" class="form-control" required></div>
        <div class="form-group"><label>Content</label><textarea name="content" class="form-control" rows="6"></textarea></div>
        <div class="checkbox"><label><input type="checkbox" name="active" checked> Active</label></div>
        <div class="form-group"><label>Cover Image</label><input type="file" name="image" class="form-control" accept="image/*"></div>
        <button class="btn btn-primary" type="submit">Create</button>
      </form>
    </div>
    <div class="col-sm-6">
      <h4>Existing Articles</h4>
      <table class="table table-bordered"><thead><tr><th>Image</th><th>Title</th><th>Active</th><th>Created</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($articles as $a): ?>
        <tr>
          <td><?php if ($a['image_url']) { ?><img class="thumb" src="../<?php echo htmlspecialchars($a['image_url']); ?>" alt=""><?php } ?></td>
          <td><?php echo htmlspecialchars($a['title']); ?></td>
          <td><?php echo $a['active']? 'Yes':'No'; ?></td>
          <td><?php echo htmlspecialchars($a['created_at']); ?></td>
          <td>
            <button class="btn btn-xs btn-default" data-toggle="modal" data-target="#editModal" data-id="<?php echo (int)$a['id']; ?>" data-title="<?php echo htmlspecialchars($a['title']); ?>" data-content="<?php echo htmlspecialchars($a['content']); ?>" data-active="<?php echo (int)$a['active']; ?>">Edit</button>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this article?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><button class="btn btn-xs btn-danger" type="submit">Delete</button></form>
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
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button><h4 class="modal-title">Edit Article</h4></div>
    <div class="modal-body">
      <div class="form-group"><label>Title</label><input name="title" id="editTitle" type="text" class="form-control" required></div>
      <div class="form-group"><label>Content</label><textarea name="content" id="editContent" class="form-control" rows="6"></textarea></div>
      <div class="checkbox"><label><input type="checkbox" name="active" id="editActive"> Active</label></div>
      <div class="form-group"><label>Replace Cover Image</label><input type="file" name="image" class="form-control" accept="image/*"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button><button class="btn btn-primary" type="submit">Save</button></div>
  </form>
</div></div></div>

<script src="../js/jquery.js"></script><script src="../js/bootstrap.min.js"></script>
<script>
$('#editModal').on('show.bs.modal', function(e){ var b=$(e.relatedTarget); $('#editId').val(b.data('id')); $('#editTitle').val(b.data('title')); $('#editContent').val(b.data('content')); $('#editActive').prop('checked', b.data('active')==1); });
</script>
</body></html>
