<?php
$page_title = 'Admin Dashboard';
include_once 'config.php'; 
requireAdmin();

$action = $_GET['tab'] ?? 'products';
$error = '';
$success = '';
$edit_product = null;

// --- Product CRUD Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_action'])) {
    $form_action = $_POST['form_action'];
    
    // Product data shared by Add/Update
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $image_url = trim($_POST['image_url'] ?? 'https://placehold.co/400x300/fecaca/991b1b?text=New+Product');
    
    if ($form_action === 'add_product') {
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdis", $name, $description, $price, $stock, $image_url);
        if ($stmt->execute()) {
            $success = "Product '{$name}' added successfully.";
        } else {
            $error = "Error adding product: " . $conn->error;
        }
        $stmt->close();
    } elseif ($form_action === 'update_product') {
        $product_id = (int)$_POST['product_id'];
        $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ?, image_url = ? WHERE id = ?");
        $stmt->bind_param("ssdisi", $name, $description, $price, $stock, $image_url, $product_id);
        if ($stmt->execute()) {
            $success = "Product ID {$product_id} updated successfully.";
        } else {
            $error = "Error updating product: " . $conn->error;
        }
        $stmt->close();
    }
    // Redirect to prevent form resubmission
    header("Location: admin_dashboard.php?tab=products&success=" . urlencode($success));
    exit;
} 

// Delete Product
if (isset($_GET['delete_product_id'])) {
    $product_id = (int)$_GET['delete_product_id'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    if ($stmt->execute()) {
        $success = "Product ID {$product_id} deleted successfully.";
    } else {
        $error = "Error deleting product (Check if it's referenced in existing orders): " . $conn->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?tab=products&success=" . urlencode($success) . "&error=" . urlencode($error));
    exit;
}

// Load Product for Edit
if (isset($_GET['edit_product_id'])) {
    $product_id = (int)$_GET['edit_product_id'];
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_product = $result->fetch_assoc();
    $stmt->close();
    $action = 'products'; // Ensure we stay on the products tab
}

// --- Order Management Logic ---
if (isset($_GET['update_order_id']) && isset($_GET['new_status'])) {
    $order_id = (int)$_GET['update_order_id'];
    $new_status = $_GET['new_status'];

    if (in_array($new_status, ['Processing', 'Shipped', 'Delivered', 'Cancelled'])) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        if ($stmt->execute()) {
            $success = "Order ID {$order_id} status updated to '{$new_status}'.";
        } else {
            $error = "Error updating order status: " . $conn->error;
        }
        $stmt->close();
    } else {
        $error = "Invalid status provided.";
    }
    header("Location: admin_dashboard.php?tab=orders&success=" . urlencode($success) . "&error=" . urlencode($error));
    exit;
}

// Display error/success messages from GET parameters
if (isset($_GET['success'])) $success = htmlspecialchars($_GET['success']);
if (isset($_GET['error'])) $error = htmlspecialchars($_GET['error']);

// --- Data Fetching ---
// Fetch all products
$products = [];
$result = $conn->query("SELECT * FROM products ORDER BY id DESC");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Fetch all orders
$orders = [];
$result = $conn->query("
    SELECT o.*, u.email AS user_email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
");
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

include_once 'header.php';
?>

<h1 class="text-4xl font-bold text-center mb-12 text-red-700">Admin Dashboard</h1>

<div class="max-w-7xl mx-auto">
    <?php if (!empty($success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
            <strong class="font-bold">Success!</strong>
            <span class="block sm:inline"><?php echo $success; ?></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
            <strong class="font-bold">Error!</strong>
            <span class="block sm:inline"><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="mb-8 border-b border-gray-200">
        <ul class="flex flex-wrap -mb-px">
            <li class="mr-2">
                <a href="?tab=products" class="inline-block p-4 border-b-2 <?php echo $action === 'products' ? 'text-red-600 border-red-600 font-bold' : 'text-gray-500 hover:text-gray-600 hover:border-gray-300'; ?>">
                    <i class="fas fa-boxes mr-2"></i> Product Management
                </a>
            </li>
            <li class="mr-2">
                <a href="?tab=orders" class="inline-block p-4 border-b-2 <?php echo $action === 'orders' ? 'text-red-600 border-red-600 font-bold' : 'text-gray-500 hover:text-gray-600 hover:border-gray-300'; ?>">
                    <i class="fas fa-clipboard-list mr-2"></i> Order Management
                </a>
            </li>
        </ul>
    </div>

    <!-- Product Management Tab -->
    <?php if ($action === 'products'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
            
            <!-- Product Form (2/5) -->
            <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-2xl border-2 border-red-300 h-fit">
                <h4 class="text-2xl font-bold mb-6 border-b pb-2 text-red-700">
                    <?php echo $edit_product ? 'Edit Product: ' . htmlspecialchars($edit_product['name']) : 'Add New Product'; ?>
                </h4>
                <form method="POST" action="admin_dashboard.php">
                    <input type="hidden" name="form_action" value="<?php echo $edit_product ? 'update_product' : 'add_product'; ?>">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="space-y-4">
                        <input type="text" name="name" placeholder="Product Name" value="<?php echo htmlspecialchars($edit_product['name'] ?? ''); ?>" class="w-full p-3 border border-gray-300 rounded-md" required>
                        <input type="number" name="price" placeholder="Price (e.g., 1200.50)" step="0.01" value="<?php echo htmlspecialchars($edit_product['price'] ?? ''); ?>" class="w-full p-3 border border-gray-300 rounded-md" required>
                        <input type="number" name="stock" placeholder="Stock Quantity" min="0" value="<?php echo htmlspecialchars($edit_product['stock'] ?? ''); ?>" class="w-full p-3 border border-gray-300 rounded-md" required>
                        <input type="text" name="image_url" placeholder="Image URL (Base64/Placeholder URL)" value="<?php echo htmlspecialchars($edit_product['image_url'] ?? ''); ?>" class="w-full p-3 border border-gray-300 rounded-md" required>
                        
                        <textarea name="description" placeholder="Product Description" rows="4" class="w-full p-3 border border-gray-300 rounded-md resize-none" required><?php echo htmlspecialchars($edit_product['description'] ?? ''); ?></textarea>
                        
                        <button type="submit" class="w-full bg-red-600 text-white font-semibold py-3 rounded-md shadow-lg hover:bg-red-700 transition-colors transform hover:scale-[1.01]">
                            <?php echo $edit_product ? '<i class="fas fa-edit mr-2"></i> Update Product' : '<i class="fas fa-plus-circle mr-2"></i> Add Product'; ?>
                        </button>
                        <?php if ($edit_product): ?>
                            <a href="admin_dashboard.php?tab=products" class="block text-center w-full bg-gray-300 text-gray-800 font-semibold py-3 rounded-md hover:bg-gray-400 transition-colors">
                                Cancel Edit
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Inventory List (3/5) -->
            <div class="lg:col-span-3 bg-white p-6 rounded-xl shadow-2xl border border-red-200 overflow-x-auto">
                <h4 class="text-2xl font-bold mb-4 border-b pb-2 text-red-700">Current Inventory</h4>
                <table class="min-w-full bg-white rounded-lg table-auto">
                    <thead>
                        <tr class="bg-red-100 text-left text-red-800 font-medium">
                            <th class="p-4 w-1/2">Product</th>
                            <th class="p-4">Price</th>
                            <th class="p-4">Stock</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="admin-products-list">
                        <?php if (empty($products)): ?>
                            <tr><td colspan="4" class="text-center text-gray-500 py-4">No products in catalog.</td></tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                                <tr class="border-b hover:bg-red-50 transition-colors">
                                    <td class="p-4 flex items-center">
                                        <img src="<?php echo htmlspecialchars($p['image_url']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" class="w-10 h-10 object-cover rounded-full mr-3 border border-gray-200" onerror="this.onerror=null;this.src='https://placehold.co/400x300/fecaca/991b1b?text=Img';">
                                        <div>
                                            <div class="font-semibold"><?php echo htmlspecialchars($p['name']); ?></div>
                                            <div class="text-xs text-gray-500 line-clamp-1"><?php echo htmlspecialchars($p['description']); ?></div>
                                        </div>
                                    </td>
                                    <td class="p-4"><?php echo formatCurrency($p['price']); ?></td>
                                    <td class="p-4 font-bold <?php echo $p['stock'] <= 10 ? 'text-red-500' : 'text-green-600'; ?>"><?php echo $p['stock']; ?></td>
                                    <td class="p-4 text-right whitespace-nowrap">
                                        <a href="?tab=products&edit_product_id=<?php echo $p['id']; ?>" class="text-blue-600 hover:text-blue-800 font-medium mr-3 p-1 rounded-md hover:bg-blue-100">Edit</a>
                                        <a href="?tab=products&delete_product_id=<?php echo $p['id']; ?>" onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($p['name']); ?>?')" class="text-red-600 hover:text-red-800 font-medium p-1 rounded-md hover:bg-red-100">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Order Management Tab -->
    <?php if ($action === 'orders'): ?>
        <div class="bg-white p-6 rounded-xl shadow-2xl border border-red-200 overflow-x-auto">
            <h4 class="text-2xl font-bold mb-4 border-b pb-2 text-red-700">Latest Orders Log</h4>
            <table class="min-w-full bg-white rounded-lg table-auto">
                <thead>
                    <tr class="bg-red-100 text-left text-red-800 font-medium">
                        <th class="p-4">Order ID</th>
                        <th class="p-4">Date</th>
                        <th class="p-4">Total</th>
                        <th class="p-4">Customer Email</th>
                        <th class="p-4 w-[150px]">Status</th>
                    </tr>
                </thead>
                <tbody id="admin-orders-list">
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="5" class="text-center text-gray-500 py-4">No orders received yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): 
                            $status_class = $o['status'] === 'Processing' ? 'bg-yellow-100 text-yellow-800' : 
                                            ($o['status'] === 'Shipped' ? 'bg-blue-100 text-blue-800' : 
                                            ($o['status'] === 'Delivered' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'));
                        ?>
                            <tr class="border-b hover:bg-red-50 transition-colors">
                                <td class="p-4 text-sm font-mono"><?php echo $o['id']; ?></td>
                                <td class="p-4 text-sm"><?php echo date('M d, Y H:i', strtotime($o['created_at'])); ?></td>
                                <td class="p-4 font-bold text-green-700"><?php echo formatCurrency($o['total_amount']); ?></td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($o['user_email'] ?? 'Guest/Anonymous'); ?></td>
                                <td class="p-4">
                                    <select onchange="window.location.href='?tab=orders&update_order_id=<?php echo $o['id']; ?>&new_status='+this.value" 
                                            class="p-2 border rounded-md focus:ring-red-500 text-sm <?php echo $status_class; ?>">
                                        <?php foreach (['Processing', 'Shipped', 'Delivered', 'Cancelled'] as $status): ?>
                                            <option value="<?php echo $status; ?>" <?php echo $o['status'] === $status ? 'selected' : ''; ?>>
                                                <?php echo $status; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include_once 'footer.php'; ?>