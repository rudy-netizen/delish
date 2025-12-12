<?php

require_once __DIR__ . '/../src/lib/database.php';
require_once __DIR__ . '/../config/app.php'; // For app config like WhatsApp number

$tracking_code = $_GET['tracking_code'] ?? '';
if (empty($tracking_code)) {
    // Redirect to home if no tracking code is provided
    header('Location: /');
    exit;
}

$whatsapp_link = '';
$pdf_download_link = "/generate_invoice.php?tracking_code=" . urlencode($tracking_code);

try {
    $pdo = get_db_connection();

    // Fetch order details
    $order_stmt = $pdo->prepare('SELECT * FROM orders WHERE tracking_code = ?');
    $order_stmt->execute([$tracking_code]);
    $order = $order_stmt->fetch();

    if ($order) {
        // Fetch order items
        $items_stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $items_stmt->execute([$order['id']]);
        $items = $items_stmt->fetchAll();

        // Construct the WhatsApp message
        $config = require __DIR__ . '/../config/app.php';
        $primary_whatsapp = $config['app']['primary_whatsapp'];

        $message = "New Order Confirmation: #" . $order['tracking_code'] . "\n\n";
        $message .= "Name: " . $order['customer_name'] . "\n";
        $message .= "WhatsApp: " . $order['customer_whatsapp'] . "\n\n";
        $message .= "Items Ordered:\n";
        foreach ($items as $item) {
            $message .= "- " . $item['item_name'] . " (x" . $item['quantity'] . ")\n";
        }
        $message .= "\nTotal: Rp " . number_format($order['total']);

        $whatsapp_link = "https://wa.me/" . $primary_whatsapp . "?text=" . urlencode($message);
    }

} catch (PDOException $e) {
    // If there's a DB error, we can't generate the links, but we can still show the page.
    error_log("Failed to generate WhatsApp link for order {$tracking_code}: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Successful!</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-10 rounded-lg shadow-lg text-center max-w-md">
        <h1 class="text-3xl font-bold text-green-600">Thank You!</h1>
        <p class="text-gray-700 mt-4 text-lg">Your order has been placed successfully.</p>

        <div class="mt-6">
            <p class="text-gray-600">Your tracking code is:</p>
            <p class="text-2xl font-semibold text-gray-800 my-2 bg-gray-200 px-4 py-2 rounded"><?php echo htmlspecialchars($tracking_code); ?></p>
        </div>

        <div class="mt-8 space-y-4">
            <a href="<?php echo $pdf_download_link; ?>"
               class="block w-full bg-blue-500 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded text-center">
                Download Invoice (PDF)
            </a>
            <?php if ($whatsapp_link): ?>
                <a href="<?php echo $whatsapp_link; ?>"
                   target="_blank"
                   class="block w-full bg-green-500 hover:bg-green-700 text-white font-bold py-3 px-4 rounded text-center">
                    Send Order via WhatsApp
                </a>
            <?php endif; ?>
        </div>

        <div class="mt-8">
            <a href="/" class="text-blue-600 hover:underline">&larr; Back to Menu</a>
        </div>
    </div>
</body>
</html>
