<?php

$pdo = get_db_connection();
$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        // Handle status updates from the list page
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
            $order_id = (int)$_POST['order_id'];
            $new_status = $_POST['status'];
            // Basic validation for status
            $allowed_statuses = ['unconfirmed', 'payment_confirmed', 'on_process', 'in_delivery', 'complete', 'canceled', 'declined'];
            if (in_array($new_status, $allowed_statuses)) {
                $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $stmt->execute([$new_status, $order_id]);
            }
            // Redirect to the same page to prevent form resubmission
            header("Location: /admin.php?page=orders");
            exit;
        }

        $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC');
        $orders = $stmt->fetchAll();
        require __DIR__ . '/../../../templates/admin/orders/list.php';
        break;

    case 'detail':
        $order_id = (int)($_GET['id'] ?? 0);
        if (!$order_id) {
            header('Location: /admin.php?page=orders');
            exit;
        }

        $order_stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $order_stmt->execute([$order_id]);
        $order = $order_stmt->fetch();

        if (!$order) {
            http_response_code(404);
            exit('Order not found.');
        }

        $items_stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $items_stmt->execute([$order_id]);
        $items = $items_stmt->fetchAll();

        require __DIR__ . '/../../../templates/admin/orders/detail.php';
        break;

    default:
        // Redirect to list if action is unknown
        header('Location: /admin.php?page=orders');
        exit;
}
