<?php
require_once __DIR__ . '/_auth.php';
requireLogin();
require_once __DIR__ . '/../db.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id=?');
$stmt->execute([$id]);
$order = $stmt->fetch();
$items = [];
if ($order) { $s = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?'); $s->execute([$order['id']]); $items = $s->fetchAll(); }
header('Content-Type: application/json');
echo json_encode(['order'=>$order,'items'=>$items]);
?>
