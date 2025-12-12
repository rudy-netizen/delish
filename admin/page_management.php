<?php
require_once __DIR__ . '/includes/header.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token();
}

// --- About Us Page Management ---
if (isset($_POST['save_about_us'])) {
    $title = $_POST['about_title'] ?? 'About Us';
    $content = $_POST['about_content'] ?? '';
    $is_active = isset($_POST['about_active']) ? 1 : 0;

    // Check if 'about-us' page exists
    $stmt = $pdo->prepare("SELECT id FROM pages WHERE slug = 'about-us'");
    $stmt->execute();
    $page = $stmt->fetch();

    if ($page) {
        $pdo->prepare("UPDATE pages SET title=?, content=?, is_active=? WHERE slug='about-us'")->execute([$title, $content, $is_active]);
    } else {
        $pdo->prepare("INSERT INTO pages (slug, title, content, is_active) VALUES ('about-us', ?, ?, ?)")->execute([$title, $content, $is_active]);
    }
    header('Location: page_management.php');
    exit;
}

// --- Testimonial Management ---
if (isset($_POST['add_testimonial'])) {
    $name = $_POST['testimonial_name'];
    $quote = $_POST['testimonial_quote'];
    if ($name && $quote) {
        $pdo->prepare("INSERT INTO testimonials (customer_name, quote, is_active) VALUES (?, ?, 1)")->execute([$name, $quote]);
        header('Location: page_management.php');
        exit;
    }
}

if (isset($_GET['delete_testimonial'])) {
    $id = (int)$_GET['delete_testimonial'];
    $pdo->prepare("DELETE FROM testimonials WHERE id=?")->execute([$id]);
    header('Location: page_management.php');
    exit;
}


// Fetch current data
$about_page = $pdo->query("SELECT * FROM pages WHERE slug = 'about-us'")->fetch();
$testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC")->fetchAll();

?>
<h1 class="page-header">Page Content Management</h1>

<?php echo $msg; ?>

<!-- About Us Section -->
<div class="panel panel-default">
    <div class="panel-heading">
        <h3 class="panel-title">About Us Section</h3>
    </div>
    <div class="panel-body">
        <form method="POST">
            <?php csrf_input_field(); ?>
            <div class="form-group">
                <label>Section Title</label>
                <input type="text" name="about_title" class="form-control" value="<?php echo htmlspecialchars($about_page['title'] ?? 'About Us'); ?>">
            </div>
            <div class="form-group">
                <label>Content</label>
                <textarea name="about_content" class="form-control" rows="5"><?php echo htmlspecialchars($about_page['content'] ?? ''); ?></textarea>
            </div>
            <div class="checkbox">
                <label><input type="checkbox" name="about_active" value="1" <?php echo ($about_page['is_active'] ?? 1) ? 'checked' : ''; ?>> Show this section on the homepage</label>
            </div>
            <button type="submit" name="save_about_us" class="btn btn-primary">Save About Us</button>
        </form>
    </div>
</div>

<!-- Testimonials Section -->
<div class="panel panel-default">
    <div class="panel-heading">
        <h3 class="panel-title">Testimonials</h3>
    </div>
    <div class="panel-body">
        <h4>Add New Testimonial</h4>
        <form method="POST">
             <?php csrf_input_field(); ?>
            <div class="form-group">
                <label>Customer Name</label>
                <input type="text" name="testimonial_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Quote</label>
                <textarea name="testimonial_quote" class="form-control" rows="3" required></textarea>
            </div>
            <button type="submit" name="add_testimonial" class="btn btn-primary">Add Testimonial</button>
        </form>
        <hr>
        <h4>Existing Testimonials</h4>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Quote</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($testimonials as $t): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($t['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars($t['quote']); ?></td>
                        <td>
                            <a href="?delete_testimonial=<?php echo $t['id']; ?>" class="btn btn-danger btn-xs" onclick="return confirm('Are you sure?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
