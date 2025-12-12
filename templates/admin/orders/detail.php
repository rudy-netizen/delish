<?php require __DIR__ . '/../partials/header.php'; ?>

<a href="/admin.php?page=orders" class="text-blue-500 hover:underline mb-6 block">&larr; Back to All Orders</a>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <!-- Main Order Details -->
    <div class="md:col-span-2 bg-white p-6 rounded-lg shadow-md">
        <h1 class="text-3xl font-bold mb-4">Order #<?php echo htmlspecialchars($order['tracking_code']); ?></h1>

        <div class="mb-6">
            <h2 class="text-xl font-semibold border-b pb-2 mb-2">Customer Details</h2>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
            <p><strong>WhatsApp:</strong> <?php echo htmlspecialchars($order['customer_whatsapp']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email'] ?? 'N/A'); ?></p>
        </div>

        <div class="mb-6">
            <h2 class="text-xl font-semibold border-b pb-2 mb-2">Delivery Address</h2>
            <p><?php echo htmlspecialchars($order['address_street'] ?? ''); ?></p>
            <p><?php echo htmlspecialchars($order['address_number'] ?? ''); ?>, Floor <?php echo htmlspecialchars($order['address_floor'] ?? ''); ?></p>
            <p><?php echo htmlspecialchars($order['address_kelurahan'] ?? ''); ?>, <?php echo htmlspecialchars($order['address_kecamatan'] ?? ''); ?></p>
        </div>

        <div>
            <h2 class="text-xl font-semibold border-b pb-2 mb-4">Order Items</h2>
            <table class="min-w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="py-2 px-4 text-left">Item</th>
                        <th class="py-2 px-4 text-center">Qty</th>
                        <th class="py-2 px-4 text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $item): ?>
                        <tr class="border-b">
                            <td class="py-2 px-4">
                                <p class="font-semibold"><?php echo htmlspecialchars($item['item_name']); ?></p>
                                <?php if($item['variants_json']): ?>
                                    <p class="text-sm text-gray-600">
                                        <?php
                                        $variants = json_decode($item['variants_json'], true);
                                        echo htmlspecialchars($variants['base']['name'] ?? '');
                                        if (!empty($variants['additional'])) {
                                            echo ' + ' . implode(', ', array_column($variants['additional'], 'name'));
                                        }
                                        ?>
                                    </p>
                                <?php endif; ?>
                            </td>
                            <td class="py-2 px-4 text-center"><?php echo $item['quantity']; ?></td>
                            <td class="py-2 px-4 text-right">Rp <?php echo number_format($item['line_total']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="font-bold">
                    <tr>
                        <td colspan="2" class="text-right py-2 px-4">Subtotal</td>
                        <td class="text-right py-2 px-4">Rp <?php echo number_format($order['subtotal']); ?></td>
                    </tr>
                    <tr>
                        <td colspan="2" class="text-right py-2 px-4">Total</td>
                        <td class="text-right py-2 px-4">Rp <?php echo number_format($order['total']); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Status & Payment Proof -->
    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-xl font-semibold border-b pb-2 mb-4">Status & Payment</h2>
        <p><strong>Current Status:</strong> <span class="font-bold text-blue-600"><?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?></span></p>
        <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>

        <?php if ($order['payment_proof_path']): ?>
            <div class="mt-4">
                <h3 class="font-semibold mb-2">Payment Proof:</h3>
                <a href="/<?php echo htmlspecialchars($order['payment_proof_path']); ?>" target="_blank">
                    <img src="/<?php echo htmlspecialchars($order['payment_proof_path']); ?>" alt="Payment Proof" class="w-full rounded border hover:opacity-80 transition-opacity">
                </a>
            </div>
        <?php else: ?>
            <p class="mt-4 text-gray-600">No payment proof was uploaded for this order.</p>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
