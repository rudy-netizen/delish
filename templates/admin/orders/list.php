<?php require __DIR__ . '/../partials/header.php'; ?>

<h1 class="text-3xl font-bold mb-6">Order Management</h1>

<div class="bg-white shadow-md rounded my-6 overflow-x-auto">
    <table class="min-w-full table-auto">
        <thead class="bg-gray-200">
            <tr>
                <th class="px-6 py-3 border-b-2 border-gray-300 text-left text-xs leading-4 font-medium text-gray-600 uppercase tracking-wider">Tracking Code</th>
                <th class="px-6 py-3 border-b-2 border-gray-300 text-left text-xs leading-4 font-medium text-gray-600 uppercase tracking-wider">Customer</th>
                <th class="px-6 py-3 border-b-2 border-gray-300 text-left text-xs leading-4 font-medium text-gray-600 uppercase tracking-wider">Total</th>
                <th class="px-6 py-3 border-b-2 border-gray-300 text-left text-xs leading-4 font-medium text-gray-600 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 border-b-2 border-gray-300 text-left text-xs leading-4 font-medium text-gray-600 uppercase tracking-wider">Date</th>
                <th class="px-6 py-3 border-b-2 border-gray-300 text-left text-xs leading-4 font-medium text-gray-600 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white">
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200 font-mono"><?php echo htmlspecialchars($order['tracking_code']); ?></td>
                    <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                    <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200">Rp <?php echo number_format($order['total']); ?></td>
                    <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200">
                        <form action="/admin.php?page=orders&action=list" method="POST" class="flex items-center">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <select name="status" class="border rounded p-1">
                                <?php foreach (['unconfirmed', 'payment_confirmed', 'on_process', 'in_delivery', 'complete', 'canceled', 'declined'] as $status): ?>
                                    <option value="<?php echo $status; ?>" <?php echo $order['status'] === $status ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="update_status" class="ml-2 bg-blue-500 hover:bg-blue-700 text-white text-xs font-bold py-1 px-2 rounded">
                                Update
                            </button>
                        </form>
                    </td>
                    <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200"><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></td>
                    <td class="px-6 py-4 whitespace-no-wrap border-b border-gray-200">
                        <a href="/admin.php?page=orders&action=detail&id=<?php echo $order['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View Details</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
