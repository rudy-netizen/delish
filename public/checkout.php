<?php
session_start();

require_once __DIR__ . '/../src/lib/database.php';

// --- Helper function for generating a unique tracking code ---
function generateTrackingCode($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    exit('Invalid request method.');
}

// --- Data Validation ---
$name = trim($_POST['name'] ?? '');
$whatsapp = trim($_POST['whatsapp'] ?? '');
$cart_payload = $_POST['cart_payload'] ?? '[]';
$cart = json_decode($cart_payload, true);

if (empty($name) || empty($whatsapp) || empty($cart) || !is_array($cart)) {
    http_response_code(400); // Bad Request
    exit('Missing required fields or invalid cart data.');
}

// --- File Upload Handling (Proof of Payment) ---
$proof_path = null;
if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = __DIR__ . '/uploads/proofs/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    $file_extension = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
    $safe_filename = 'proof_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $file_extension;
    $upload_path = $upload_dir . $safe_filename;

    if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $upload_path)) {
        $proof_path = '/uploads/proofs/' . $safe_filename;
    }
}

// --- Database Transaction ---
try {
    $pdo = get_db_connection();
    $pdo->beginTransaction();

    // 1. Calculate totals from the cart data
    $subtotal = 0;
    foreach ($cart as $item) {
        $subtotal += (float)$item['unit_price'] * (int)$item['quantity'];
    }
    // For now, tax, shipping, etc., are hardcoded. These can be dynamic later.
    $tax = 0.0;
    $shipping_cost = 0.0;
    $total = $subtotal + $tax + $shipping_cost;

    // 2. Insert into `orders` table
    $tracking_code = generateTrackingCode();
    $order_stmt = $pdo->prepare('
        INSERT INTO orders
        (tracking_code, customer_name, customer_whatsapp, customer_email, address_street, address_number, address_floor, address_kecamatan, address_kelurahan, payment_method, payment_proof_path, subtotal, tax, shipping_cost, total, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $order_stmt->execute([
        $tracking_code,
        $name,
        $whatsapp,
        $_POST['email'] ?? null,
        $_POST['address_street'] ?? null,
        $_POST['address_number'] ?? null,
        $_POST['address_floor'] ?? null,
        $_POST['address_kecamatan'] ?? null,
        $_POST['address_kelurahan'] ?? null,
        $_POST['payment_method'] ?? 'bank_transfer',
        $proof_path,
        $subtotal,
        $tax,
        $shipping_cost,
        $total,
        'unconfirmed'
    ]);
    $order_id = $pdo->lastInsertId();

    // 3. Insert into `order_items` table
    $item_stmt = $pdo->prepare('
        INSERT INTO order_items (order_id, item_id, item_name, quantity, base_price, line_total, variants_json)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    foreach ($cart as $item) {
        $item_stmt->execute([
            $order_id,
            $item['id'],
            $item['name'],
            $item['quantity'],
            $item['base_price'],
            (float)$item['unit_price'] * (int)$item['quantity'],
            json_encode($item['selected_variants'])
        ]);
    }

    $pdo->commit();

    // --- Redirect to Success Page ---
    // Pass the tracking code so the success page can display it.
    header('Location: /success.php?tracking_code=' . urlencode($tracking_code));
    exit;

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // In a real app, log this error and show a generic error page.
    http_response_code(500);
    error_log($e->getMessage());
    exit('An error occurred while processing your order.');
}
