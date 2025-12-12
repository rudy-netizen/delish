<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/config.php';
function bad($m){ http_response_code(400); echo $m; exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') bad('Invalid');
$name = trim($_POST['name'] ?? '');
$whatsapp = trim($_POST['whatsapp'] ?? '');
$email = trim($_POST['email'] ?? '');
$address_street = trim($_POST['address_street'] ?? '');
$address_number = trim($_POST['address_number'] ?? '');
$address_floor = trim($_POST['address_floor'] ?? '');
$address_kecamatan = trim($_POST['address_kecamatan'] ?? '');
$address_kelurahan = trim($_POST['address_kelurahan'] ?? '');
$payment_method = $_POST['payment_method'] ?? 'bank_transfer';
$cart = json_decode($_POST['cart_payload'] ?? '[]', true);
if (!$name || !$whatsapp) bad('Missing required fields');
if (!is_array($cart) || count($cart)==0) bad('Cart is empty');
$subtotal = 0; $itemsCalc = [];
foreach ($cart as $it) {
  $delta = 0;
  if (!empty($it['base_variant'])) $delta += (float)($it['base_variant']['delta'] ?? 0);
  if (!empty($it['additional_variants'])) foreach ($it['additional_variants'] as $v) { $delta += (float)($v['delta'] ?? 0); }
  $unit = (float)$it['base_price'] + $delta;
  $line = $unit * (int)$it['quantity'];
  $subtotal += $line;
  $itemsCalc[] = [
    'item_id' => (int)$it['id'],
    'item_name' => $it['name'],
    'base_price' => (float)$it['base_price'],
    'quantity' => (int)$it['quantity'],
    'base_variant_label' => !empty($it['base_variant']) ? ($it['base_variant']['label'] ?? '') : null,
    'base_variant_delta' => !empty($it['base_variant']) ? (float)($it['base_variant']['delta'] ?? 0) : 0,
    'additional_variants' => !empty($it['additional_variants']) ? $it['additional_variants'] : [],
    'line_total' => $line,
  ];
}
$codAllowed = $subtotal < (float)$COD_MAX_AMOUNT;
if ($payment_method === 'cod' && !$codAllowed) bad('COD not allowed for this total');
$proofPath = null;
if ($payment_method === 'bank_transfer' && $PROOF_REQUIRED) {
  if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error']!==UPLOAD_ERR_OK) bad('Proof of payment required');
  $ext = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
  $fname = 'uploads/proof_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
  if (!is_dir('uploads')) mkdir('uploads');
  move_uploaded_file($_FILES['payment_proof']['tmp_name'], $fname);
  $proofPath = $fname;
}
$tax = 0; $shipping = 0; $additional = 0; $discount = 0;
$total = $subtotal + $tax + $shipping + $additional - $discount;
$tracking = generateTrackingCode();
$pdo->beginTransaction();
$stmt = $pdo->prepare('INSERT INTO orders(tracking_code, customer_name, whatsapp, email, address_street, address_number, address_floor, address_kecamatan, address_kelurahan, payment_method, payment_proof_path, subtotal, tax, shipping, additional_charges, discount_total, total, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$stmt->execute([$tracking, $name, $whatsapp, $email, $address_street, $address_number, $address_floor, $address_kecamatan, $address_kelurahan, $payment_method, $proofPath, $subtotal, $tax, $shipping, $additional, $discount, $total, 'unconfirmed']);
$orderId = (int)$pdo->lastInsertId();
$itemStmt = $pdo->prepare('INSERT INTO order_items(order_id, item_id, item_name, base_price, quantity, base_variant_label, base_variant_delta, additional_variants, line_total) VALUES (?,?,?,?,?,?,?,?,?)');
foreach ($itemsCalc as $i) {
  $itemStmt->execute([$orderId, $i['item_id'], $i['item_name'], $i['base_price'], $i['quantity'], $i['base_variant_label'], $i['base_variant_delta'], json_encode($i['additional_variants']), $i['line_total']]);
}
$pdo->commit();
$invHtml = '<html><head><meta charset="utf-8"><style>body{font-family:Arial}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ccc;padding:6px}</style></head><body>';
$invHtml .= '<h2>Invoice ' . $tracking . '</h2>';
$invHtml .= '<p>Name: ' . htmlspecialchars($name) . '<br>Whatsapp: ' . htmlspecialchars($whatsapp) . '</p>';
$invHtml .= '<table><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr>';
foreach ($itemsCalc as $i) {
  $invHtml .= '<tr><td>' . htmlspecialchars($i['item_name']) . '</td><td>' . intval($i['quantity']) . '</td><td>' . number_format($i['base_price']+$i['base_variant_delta'],0,',','.') . '</td><td>' . number_format($i['line_total'],0,',','.') . '</td></tr>';
}
$invHtml .= '</table><p>Subtotal: ' . number_format($subtotal,0,',','.') . '</p><p>Total: ' . number_format($total,0,',','.') . '</p></body></html>';
$pdfPath = 'uploads/invoice_' . $tracking . '.pdf';
$uploadsDir = dirname($pdfPath);
if (!is_dir($uploadsDir)) { mkdir($uploadsDir, 0777, true); }
$pdfReady = false;
if (file_exists(__DIR__ . '/libs/dompdf/autoload.inc.php')) {
  require_once __DIR__ . '/libs/dompdf/autoload.inc.php';
}
if (class_exists('\\Dompdf\\Dompdf')) {
  $dompdf = new \Dompdf\Dompdf();
  $dompdf->loadHtml($invHtml);
  $dompdf->setPaper('A4');
  $dompdf->render();
  file_put_contents($pdfPath, $dompdf->output());
  $pdfReady = true;
} elseif (file_exists(__DIR__ . '/libs/fpdf/fpdf.php')) {
  require_once __DIR__ . '/libs/fpdf/fpdf.php';
  $pdf = new FPDF();
  $pdf->AddPage();
  $pdf->SetFont('Helvetica','',16);
  $pdf->Cell(0,10,'Invoice '.$tracking,0,1);
  $pdf->SetFont('Helvetica','',12);
  $pdf->Cell(0,8,'Name: '.$name,0,1);
  $pdf->Cell(0,8,'Whatsapp: '.$whatsapp,0,1);
  $pdf->Ln(4);
  $pdf->SetFont('Helvetica','',12);
  $pdf->Cell(100,8,'Item',1);
  $pdf->Cell(30,8,'Qty',1);
  $pdf->Cell(60,8,'Total',1,1);
  $pdf->SetFont('Helvetica','',12);
  foreach ($itemsCalc as $i) {
    $pdf->Cell(100,8,$i['item_name'],1);
    $pdf->Cell(30,8,$i['quantity'],1);
    $pdf->Cell(60,8,number_format($i['line_total'],0,',','.'),1,1);
  }
  $pdf->Ln(4);
  $pdf->Cell(0,8,'Subtotal: '.number_format($subtotal,0,',','.'),0,1);
  $pdf->Cell(0,8,'Total: '.number_format($total,0,',','.'),0,1);
  $pdf->Output('F', $pdfPath);
  $pdfReady = true;
}
$waText = 'Order ' . $tracking . "\n" . 'Total: ' . number_format($total,0,',','.') . "\n" . 'Name: ' . $name . "\n" . 'Items:';
foreach ($itemsCalc as $i) { $waText .= "\n- " . $i['item_name'] . ' x' . $i['quantity']; }
$wa = whatsappLink($PRIMARY_WHATSAPP, $waText);
echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Order Processed</title></head><body>';
if ($pdfReady) {
  $dl = '<a id="dl" href="' . $pdfPath . '" download>Download</a>';
  echo $dl;
}
echo '<script>setTimeout(function(){' . ($pdfReady? 'document.getElementById("dl").click();' : '') . ' window.location.href="' . $wa . '";}, 300);</script>';
echo '</body></html>';
?>
