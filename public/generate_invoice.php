<?php
require_once __DIR__ . '/../src/lib/database.php';
require_once __DIR__ . '/../src/lib/fpdf/fpdf.php';

// --- Security: Basic validation of tracking code ---
$tracking_code = $_GET['tracking_code'] ?? '';
if (empty($tracking_code) || !preg_match('/^[A-Z0-9]{8}$/', $tracking_code)) {
    http_response_code(400);
    exit('Invalid tracking code.');
}

try {
    $pdo = get_db_connection();

    // --- Fetch Order Data ---
    $order_stmt = $pdo->prepare('SELECT * FROM orders WHERE tracking_code = ?');
    $order_stmt->execute([$tracking_code]);
    $order = $order_stmt->fetch();

    if (!$order) {
        http_response_code(404);
        exit('Order not found.');
    }

    $items_stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
    $items_stmt->execute([$order['id']]);
    $items = $items_stmt->fetchAll();

    // --- PDF Generation using FPDF ---
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);

    // Header
    $pdf->Cell(0, 10, 'Invoice: ' . $order['tracking_code'], 0, 1, 'C');
    $pdf->Ln(10);

    // Customer Details
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 7, 'Customer Name: ' . $order['customer_name'], 0, 1);
    $pdf->Cell(0, 7, 'WhatsApp: ' . $order['customer_whatsapp'], 0, 1);
    if (!empty($order['customer_email'])) {
        $pdf->Cell(0, 7, 'Email: ' . $order['customer_email'], 0, 1);
    }
    $pdf->Ln(5);

    // Items Table Header
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(90, 8, 'Item', 1);
    $pdf->Cell(30, 8, 'Quantity', 1, 0, 'C');
    $pdf->Cell(35, 8, 'Unit Price', 1, 0, 'R');
    $pdf->Cell(35, 8, 'Line Total', 1, 1, 'R');

    // Items Table Body
    $pdf->SetFont('Arial', '', 12);
    foreach ($items as $item) {
        $pdf->Cell(90, 8, $item['item_name'], 1);
        $pdf->Cell(30, 8, $item['quantity'], 1, 0, 'C');
        $unit_price = $item['line_total'] / $item['quantity'];
        $pdf->Cell(35, 8, 'Rp ' . number_format($unit_price), 1, 0, 'R');
        $pdf->Cell(35, 8, 'Rp ' . number_format($item['line_total']), 1, 1, 'R');
    }

    // Totals
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(125, 8, '', 0); // Spacer
    $pdf->Cell(30, 8, 'Subtotal', 1);
    $pdf->Cell(35, 8, 'Rp ' . number_format($order['subtotal']), 1, 1, 'R');

    $pdf->Cell(125, 8, '', 0);
    $pdf->Cell(30, 8, 'Total', 1);
    $pdf->Cell(35, 8, 'Rp ' . number_format($order['total']), 1, 1, 'R');

    // --- Output PDF ---
    $pdf->Output('D', 'invoice_' . $tracking_code . '.pdf');
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    error_log($e->getMessage());
    exit('An error occurred while generating the invoice.');
}
