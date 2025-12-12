<?php

$pdo = get_db_connection();
$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        $stmt = $pdo->query('SELECT * FROM categories ORDER BY name');
        $categories = $stmt->fetchAll();
        require __DIR__ . '/../../../templates/admin/categories/list.php';
        break;

    case 'create':
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';

            if (empty($name)) {
                $error = 'Category name is required.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
                $stmt->execute([$name, $description]);
                header('Location: /admin.php?page=categories');
                exit;
            }
        }
        require __DIR__ . '/../../../templates/admin/categories/form.php';
        break;

    case 'edit':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            header('Location: /admin.php?page=categories');
            exit;
        }

        $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $category = $stmt->fetch();

        if (!$category) {
            // Handle not found
            http_response_code(404);
            echo "Category not found.";
            exit;
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';

            if (empty($name)) {
                $error = 'Category name is required.';
            } else {
                $stmt = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
                $stmt->execute([$name, $description, $id]);
                header('Location: /admin.php?page=categories');
                exit;
            }
        }
        require __DIR__ . '/../../../templates/admin/categories/form.php';
        break;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            // You might want to add a confirmation step here in a real app
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
        }
        header('Location: /admin.php?page=categories');
        exit;
}
