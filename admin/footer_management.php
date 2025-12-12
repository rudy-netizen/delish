<?php
require_once __DIR__ . '/includes/header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $active = isset($_POST['active']) ? 1 : 0;

    if ($action === 'create') {
        if ($title) {
            $sql = "INSERT INTO footer_sections (title, content, sort_order, active) VALUES (?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$title, $content, $sort_order, $active]);
            header('Location: footer_management.php');
            exit;
        }
    } elseif ($action === 'update') {
        if ($id && $title) {
            $sql = "UPDATE footer_sections SET title=?, content=?, sort_order=?, active=? WHERE id=?";
            $pdo->prepare($sql)->execute([$title, $content, $sort_order, $active, $id]);
            header('Location: footer_management.php');
            exit;
        }
    } elseif ($action === 'delete') {
        if ($id) {
            $pdo->prepare('DELETE FROM footer_sections WHERE id=?')->execute([$id]);
            header('Location: footer_management.php');
            exit;
        }
    }
}

$sections = $pdo->query('SELECT * FROM footer_sections ORDER BY sort_order, title')->fetchAll();
?>

<h1 class="page-header">Footer Content Management</h1>
<?php echo $msg; ?>

<div class="row">
    <div class="col-md-5">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><?php echo isset($_GET['edit']) ? 'Edit Section' : 'Add New Section'; ?></h3>
            </div>
            <div class="panel-body">
                <?php
                $edit_section = null;
                if (isset($_GET['edit'])) {
                    $stmt = $pdo->prepare('SELECT * FROM footer_sections WHERE id=?');
                    $stmt->execute([(int)$_GET['edit']]);
                    $edit_section = $stmt->fetch();
                }
                ?>
                <form method="POST">
                    <?php csrf_input_field(); ?>
                    <input type="hidden" name="action" value="<?php echo $edit_section ? 'update' : 'create'; ?>">
                    <?php if ($edit_section): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_section['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($edit_section['title'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Content</label>
                        <textarea name="content" class="form-control" rows="4"><?php echo htmlspecialchars($edit_section['content'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="<?php echo $edit_section['sort_order'] ?? 0; ?>">
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="active" value="1" <?php echo ($edit_section['active'] ?? 1) ? 'checked' : ''; ?>> Active</label>
                    </div>

                    <button type="submit" class="btn btn-primary"><?php echo $edit_section ? 'Update Section' : 'Create Section'; ?></button>
                    <?php if ($edit_section): ?>
                        <a href="footer_management.php" class="btn btn-default">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Existing Sections</h3>
            </div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Sort Order</th>
                            <th>Active</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sections as $s): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($s['title']); ?></td>
                                <td><?php echo $s['sort_order']; ?></td>
                                <td><?php echo $s['active'] ? 'Yes' : 'No'; ?></td>
                                <td>
                                    <a href="?edit=<?php echo $s['id']; ?>" class="btn btn-xs btn-primary">Edit</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                         <?php csrf_input_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                                        <button type="submit" class="btn btn-xs btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
