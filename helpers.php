<?php
function generateTrackingCode(): string {
    return 'ORD' . date('YmdHis') . substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 4);
}
function formatCurrency(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}
function whatsappLink(string $phone, string $message): string {
    $encoded = urlencode($message);
    return 'https://wa.me/' . preg_replace('/\D+/', '', $phone) . '?text=' . $encoded;
}
?>
