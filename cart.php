<?php
$page_title = 'Cart';
include_once 'header.php'; // Includes session_start() and $conn

if (!isset($_SESSION['user_id'])) {
    // Redirect unauthenticated users or guests back to home
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Handle Cart Actions (Update Quantity / Remove) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $product_id = $_POST['product_id'] ?? null;
    $quantity = $_POST['quantity'] ?? 0;

    if ($product_id) {
        if ($action === 'update_quantity') {
            $quantity = max(1, (int)$quantity); // Ensure quantity is at least 1
            
            // Basic stock check
            $stmt_stock = $conn->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt_stock->bind_param("i", $product_id);
            $stmt_stock->execute();
            $product_stock = $stmt_stock->get_result()->fetch_assoc()['stock'] ?? 0;
            $stmt_stock->close();

            if ($quantity > $product_stock) {
                $error = "Cannot update quantity: Only " . $product_stock . " available in stock.";
            } else {
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                $stmt->bind_param("iii", $quantity, $user_id, $product_id);
                $stmt->execute();
                $stmt->close();
            }

        } elseif ($action === 'remove_item') {
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $stmt->close();
        }
    }
    // Redirect to prevent form resubmission and update URL
    header("Location: cart.php");
    exit;
}

// --- Fetch Cart Items ---
$cart_items = [];
$total_amount = 0;

$stmt = $conn->prepare("
    SELECT c.product_id, c.quantity, p.name, p.price, p.image_url, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($item = $result->fetch_assoc()) {
    $subtotal = $item['price'] * $item['quantity'];
    $item['subtotal'] = $subtotal;
    $total_amount += $subtotal;
    $cart_items[] = $item;
}
$stmt->close();

// --- Handle Checkout Action ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    if (empty($cart_items)) {
        $error = "Your cart is empty!";
    } else {
        // Start a transaction for atomicity
        $conn->begin_transaction();
        $success = false;

        try {
            // 1. Insert into orders table
            $shipping_address = $_POST['shipping_address'] ?? "123 XAMPP Lane, Localhost";
            $stmt_order = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, shipping_address) VALUES (?, ?, 'Processing', ?)");
            $stmt_order->bind_param("ids", $user_id, $total_amount, $shipping_address);
            $stmt_order->execute();
            $order_id = $conn->insert_id;
            $stmt_order->close();

            // 2. Insert items into order_items and update product stock
            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt_stock_update = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
            
            foreach ($cart_items as $item) {
                // Insert item detail
                $stmt_item->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $stmt_item->execute();
                
                // Update stock (critical step)
                $stmt_stock_update->bind_param("iii", $item['quantity'], $item['product_id'], $item['quantity']);
                $stmt_stock_update->execute();

                if ($conn->affected_rows === 0) {
                    throw new Exception("Stock depletion failed for product ID: " . $item['product_id'] . ". Possible race condition or insufficient stock.");
                }
            }
            $stmt_item->close();
            $stmt_stock_update->close();

            // 3. Clear the cart
            $stmt_clear = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt_clear->bind_param("i", $user_id);
            $stmt_clear->execute();
            $stmt_clear->close();
            
            // Commit transaction
            $conn->commit();
            $success = true;

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Order processing failed: " . $e->getMessage();
        }

        if ($success) {
            header("Location: orders.php?success=placed");
            exit;
        }
    }
}
?>

<h1 class="text-4xl font-bold text-center mb-12 text-gray-900">Your Shopping Cart</h1>

<?php if (isset($error)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
        <strong class="font-bold">Error!</strong>
        <span class="block sm:inline"><?php echo $error; ?></span>
    </div>
<?php endif; ?>

<div class="max-w-4xl mx-auto bg-white rounded-xl shadow-2xl p-6 md:p-10 border-4 border-orange-100">
    
    <?php if (empty($cart_items)): ?>
        <p class="text-center text-gray-500 py-8"><i class="fas fa-box-open mr-2"></i> Your cart is empty. Start shopping!</p>
    <?php else: ?>

        <!-- Cart Items List -->
        <?php foreach ($cart_items as $item): ?>
            <div class="flex items-center justify-between border-b py-4">
                <div class="flex items-center space-x-4 w-1/2">
                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="w-16 h-16 object-cover rounded-md border border-gray-200">
                    <div>
                        <h5 class="font-semibold text-gray-900"><?php echo htmlspecialchars($item['name']); ?></h5>
                        <p class="text-sm text-orange-600"><?php echo formatCurrency($item['price']); ?></p>
                        <p class="text-xs text-gray-400">Max: <?php echo $item['stock']; ?></p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-3 w-1/2 justify-end">
                    <form method="POST" action="cart.php" class="flex items-center space-x-2">
                        <input type="hidden" name="action" value="update_quantity">
                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                        <input type="number" name="quantity" min="1" max="<?php echo $item['stock']; ?>" value="<?php echo $item['quantity']; ?>" 
                            onchange="this.form.submit()"
                            class="w-16 text-center border rounded-lg p-1 text-sm focus:ring-orange-500">
                    </form>
                    
                    <p class="font-bold w-20 text-right"><?php echo formatCurrency($item['subtotal']); ?></p>
                    
                    <form method="POST" action="cart.php">
                        <input type="hidden" name="action" value="remove_item">
                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                        <button type="submit" class="text-red-500 hover:text-red-700 transition-colors p-2 rounded-full hover:bg-red-100">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Total and Checkout Form -->
        <div class="flex justify-between items-center border-t-2 border-dashed pt-4 mt-6">
            <p class="text-2xl font-bold">Grand Total:</p>
            <p id="cart-total" class="text-3xl font-extrabold text-orange-600"><?php echo formatCurrency($total_amount); ?></p>
        </div>

        <form method="POST" action="cart.php" class="mt-8">
            <input type="hidden" name="action" value="checkout">
            <h4 class="text-xl font-bold mb-4 text-green-700">Shipping Details (Mock)</h4>
            <input type="text" name="shipping_address" placeholder="Shipping Address" value="123 XAMPP Lane, Localhost" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-green-500 mb-6" required>
            
            <button type="submit" 
                    class="w-full bg-green-600 text-white font-semibold py-3 rounded-xl shadow-lg hover:bg-green-700 transition-transform duration-200 transform hover:scale-[1.01]">
                Complete Order (<?php echo formatCurrency($total_amount); ?>) <i class="fas fa-arrow-right ml-2"></i>
            </button>
            <div class="bg-yellow-50 p-4 rounded-lg mt-4 text-sm text-yellow-800 border border-yellow-300">
                <i class="fas fa-exclamation-triangle mr-2"></i> This is a **simulated checkout**. Clicking "Complete Order" logs the order and deducts stock.
            </div>
        </form>

    <?php endif; ?>
</div>

<?php include_once 'footer.php'; ?>