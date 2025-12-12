<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/libs/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Fetch all settings from the configurations table
$configs = [];
foreach ($pdo->query("SELECT * FROM configurations") as $row) {
    $configs[$row['key_name']] = $row['key_value'];
}
function getConfig($key, $default = '') {
    global $configs;
    return $configs[$key] ?? $default;
}


function bad($m){ http_response_code(400); echo $m; exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') bad('Invalid request method.');

// --- Form data validation ---
$name = trim($_POST['name'] ?? '');
$whatsapp = trim($_POST['whatsapp'] ?? '');
if (!$name || !$whatsapp) bad('Missing required fields: Name and WhatsApp number.');

$email = trim($_POST['email'] ?? '');
$address_street = trim($_POST['address_street'] ?? '');
$address_number = trim($_POST['address_number'] ?? '');
$address_floor = trim($_POST['address_floor'] ?? '');
$address_kecamatan = trim($_POST['address_kecamatan'] ?? '');
$address_kelurahan = trim($_POST['address_kelurahan'] ?? '');
$payment_method = $_POST['payment_method'] ?? '';
$cart = json_decode($_POST['cart_payload'] ?? '[]', true);

if (!is_array($cart) || count($cart) == 0) bad('Cart is empty.');

// --- Cart and total calculation ---
$subtotal = 0;
$itemsCalc = [];
foreach ($cart as $it) {
  $delta = 0;
  if (!empty($it['base_variant'])) $delta += (float)($it['base_variant']['delta'] ?? 0);
  if (!empty($it['additional_variants'])) foreach ($it['additional_variants'] as $v) { $delta += (float)($v['delta'] ?? 0); }
  $unit = (float)$it['base_price'] + $delta;
  $line = $unit * (int)$it['quantity'];
  $subtotal += $line;
  $itemsCalc[] = [
    'item_id' => (int)$it['id'], 'item_name' => $it['name'], 'base_price' => (float)$it['base_price'],
    'quantity' => (int)$it['quantity'], 'base_variant_label' => $it['base_variant']['label'] ?? null,
    'base_variant_delta' => (float)($it['base_variant']['delta'] ?? 0),
    'additional_variants' => $it['additional_variants'] ?? [], 'line_total' => $line,
  ];
}

// --- Dynamic costs and discounts ---
$tax_rate = (float)$pdo->query("SELECT SUM(value) FROM costs WHERE active=1 AND type='tax'")->fetchColumn();
$shipping = (float)$pdo->query("SELECT SUM(value) FROM costs WHERE active=1 AND type='shipping'")->fetchColumn();
$additional = (float)$pdo->query("SELECT SUM(value) FROM costs WHERE active=1 AND type='additional'")->fetchColumn();

$tax = $subtotal * ($tax_rate / 100);

// Apply auto-discounts
$discount_total = 0;
$discounts = $pdo->query("SELECT * FROM discounts WHERE active=1 AND activation='auto'")->fetchAll();
foreach ($discounts as $d) {
    if ($subtotal >= (float)$d['min_total'] && count($cart) >= (int)$d['min_quantity']) {
        if ($d['type'] === 'percentage') {
            $discount_total += $subtotal * ((float)$d['value'] / 100);
        } else {
            $discount_total += (float)$d['value'];
        }
    }
}


$total = $subtotal + $tax + $shipping + $additional - $discount_total;

// --- Payment method validation ---
$codAllowed = $total < (float)getConfig('cod_max_amount', 50000);
if ($payment_method === 'COD' && !$codAllowed) bad('COD not allowed for this order total.');

$proofPath = null;
$pm_db = $pdo->prepare("SELECT proof_required FROM payment_methods WHERE name = ? AND active = 1");
$pm_db->execute([$payment_method]);
$pm_exists = $pm_db->fetch();

if ($pm_exists && $pm_exists['proof_required']) {
  if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) bad('Proof of payment is required for this payment method.');

  $uploads_dir = __DIR__ . '/uploads/proofs';
  if (!is_dir($uploads_dir)) mkdir($uploads_dir, 0755, true);

  $ext = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
  $fname = 'proof_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
  if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $uploads_dir . '/' . $fname)) {
      $proofPath = 'uploads/proofs/' . $fname;
  } else {
      bad('Failed to upload payment proof.');
  }
}

// --- Database insertion ---
$tracking = generateTrackingCode();
$pdo->beginTransaction();
$stmt = $pdo->prepare('INSERT INTO orders(tracking_code, customer_name, whatsapp, email, address_street, address_number, address_floor, address_kecamatan, address_kelurahan, payment_method, payment_proof_path, subtotal, tax, shipping, additional_charges, discount_total, total, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$stmt->execute([$tracking, $name, $whatsapp, $email, $address_street, $address_number, $address_floor, $address_kecamatan, $address_kelurahan, $payment_method, $proofPath, $subtotal, $tax, $shipping, $additional, $discount_total, $total, 'unconfirmed']);
$orderId = (int)$pdo->lastInsertId();
$itemStmt = $pdo->prepare('INSERT INTO order_items(order_id, item_id, item_name, base_price, quantity, base_variant_label, base_variant_delta, additional_variants, line_total) VALUES (?,?,?,?,?,?,?,?,?)');
foreach ($itemsCalc as $i) {
  $itemStmt->execute([$orderId, $i['item_id'], $i['item_name'], $i['base_price'], $i['quantity'], $i['base_variant_label'], $i['base_variant_delta'], json_encode($i['additional_variants']), $i['line_total']]);
}
$pdo->commit();


// --- PDF Invoice Generation ---
$invHtml = '<html><body><h1>Invoice ' . $tracking . '</h1>' .
           '<p>Name: ' . htmlspecialchars($name) . '</p>' .
           '<p>Total: ' . formatCurrency($total) . '</p>' .
           '</body></html>'; // Simplified for brevity

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($invHtml);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$pdfOutput = $dompdf->output();
$pdfPath = __DIR__ . '/uploads/invoices/invoice_' . $tracking . '.pdf';
$invoices_dir = dirname($pdfPath);
if (!is_dir($invoices_dir)) mkdir($invoices_dir, 0755, true);
file_put_contents($pdfPath, $pdfOutput);

// --- WhatsApp Redirect ---
$waText = "Hello, I'd like to confirm my order with tracking code: " . $tracking . "\n" .
          "Total: " . formatCurrency($total) . "\n" .
          "Name: " . $name;
$wa_number = getConfig('primary_whatsapp');
$wa_link = whatsappLink($wa_number, $waText);


// --- Final Redirect Page ---
echo '<!DOCTYPE html><html><head><title>Order Successful</title><meta http-equiv="refresh" content="3;url=' . $wa_link . '"></head><body>' .
     '<h2>Your order has been placed!</h2>' .
     '<p>Your tracking code is: <strong>' . $tracking . '</strong></p>' .
     '<p>Please <a href="' . 'uploads/invoices/invoice_' . $tracking . '.pdf' . '" download>download your invoice</a>.</p>' .
     '<p>You will be redirected to WhatsApp to confirm your order shortly.</p>' .
     '</body></html>';
