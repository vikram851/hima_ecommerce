<?php
$page_title = 'My Orders';
include_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$orders = [];

// --- Handle Success Message ---
if (isset($_GET['success']) && $_GET['success'] === 'placed') {
    $success_message = "Your order has been successfully placed! We will begin processing it shortly.";
}

// --- Fetch Orders with Items ---
$stmt = $conn->prepare("
    SELECT 
        o.id AS order_id, o.total_amount, o.status, o.created_at, 
        oi.quantity, oi.price AS item_price, p.name AS product_name
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Organize results by order_id
$orders_data = [];
while ($row = $result->fetch_assoc()) {
    $order_id = $row['order_id'];
    if (!isset($orders_data[$order_id])) {
        $orders_data[$order_id] = [
            'id' => $order_id,
            'total_amount' => $row['total_amount'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
            'items' => []
        ];
    }
    if ($row['product_name']) {
        $orders_data[$order_id]['items'][] = [
            'name' => $row['product_name'],
            'quantity' => $row['quantity'],
            'price' => $row['item_price']
        ];
    }
}
$stmt->close();
$orders = array_values($orders_data);
?>

<h1 class="text-4xl font-bold text-center mb-12 text-gray-900">Your Order History</h1>

<?php if (isset($success_message)): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
        <strong class="font-bold">Order Confirmed!</strong>
        <span class="block sm:inline"><?php echo $success_message; ?></span>
    </div>
<?php endif; ?>

<div id="user-orders-list" class="max-w-4xl mx-auto">
    <?php if (empty($orders)): ?>
        <p class="text-center text-gray-500 py-8"><i class="fas fa-history mr-2"></i> You have not placed any orders yet.</p>
    <?php else: ?>
        <?php foreach ($orders as $order): 
            $status_class = $order['status'] === 'Processing' ? 'bg-yellow-500' : ($order['status'] === 'Shipped' ? 'bg-blue-500' : 'bg-green-600');
        ?>
            <div class="bg-white p-6 rounded-xl shadow-md mb-4 border border-orange-200 hover:shadow-lg transition-shadow">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b pb-3 mb-3">
                    <p class="font-bold text-lg text-orange-700">Order ID: <span class="font-mono text-sm"><?php echo $order['id']; ?></span></p>
                    <p class="text-sm text-gray-600"><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></p>
                </div>
                
                <div class="flex justify-between items-center mb-4">
                    <p class="text-lg">Total: <span class="font-extrabold text-2xl text-green-600"><?php echo formatCurrency($order['total_amount']); ?></span></p>
                    <p>Status: 
                        <span class="font-medium px-3 py-1 rounded-full text-white <?php echo $status_class; ?>">
                            <?php echo htmlspecialchars($order['status']); ?>
                        </span>
                    </p>
                </div>
                
                <div class="mt-4 pt-4 border-t border-dashed">
                    <p class="font-semibold text-sm mb-2 text-gray-700">Items Ordered:</p>
                    <ul class="space-y-1">
                        <?php foreach ($order['items'] as $item): ?>
                            <li class="text-xs text-gray-600 flex justify-between">
                                <span><?php echo htmlspecialchars($item['name']); ?></span>
                                <span class="font-medium"><?php echo $item['quantity']; ?> x <?php echo formatCurrency($item['price']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include_once 'footer.php'; ?>