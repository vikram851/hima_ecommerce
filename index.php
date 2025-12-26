<?php
$page_title = 'Catalog';
include_once 'header.php';

// --- Handle Add to Cart Action ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    if (!isset($_SESSION['user_id'])) {
        // Simple anonymous session handling for demonstration
        // In a real app, prompt for registration/login
        $_SESSION['user_id'] = session_id(); 
        $_SESSION['user_role'] = 'customer';
        // Note: For persistent cart, this session ID must map to a database user or a guest ID.
    }
    
    $product_id = $_POST['product_id'] ?? null;
    $quantity = 1;
    $user_id = $_SESSION['user_id'];
    
    if ($product_id) {
        // 1. Check stock
        $stmt_stock = $conn->prepare("SELECT stock FROM products WHERE id = ?");
        $stmt_stock->bind_param("i", $product_id);
        $stmt_stock->execute();
        $product_stock = $stmt_stock->get_result()->fetch_assoc()['stock'] ?? 0;
        $stmt_stock->close();

        if ($product_stock > 0) {
            // 2. Insert or update cart
            $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) 
                                    VALUES (?, ?, ?)
                                    ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)");
            $stmt->bind_param("iii", $user_id, $product_id, $quantity);
            if ($stmt->execute()) {
                // Successful addition, refresh header to update cart count
                header("Location: index.php?success=added");
                exit;
            } else {
                $error = "Failed to add to cart: " . $conn->error;
            }
            $stmt->close();
        } else {
            $error = "Product is out of stock!";
        }
    }
}

// --- Fetch all products ---
$products = [];
$result = $conn->query("SELECT * FROM products ORDER BY name ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<h1 class="text-5xl font-dancing font-extrabold text-center my-12 text-orange-900">Our Handcrafted Collections</h1>

<?php if (isset($_GET['success']) && $_GET['success'] === 'added'): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
        <strong class="font-bold">Success!</strong>
        <span class="block sm:inline">Item added to cart successfully.</span>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
        <strong class="font-bold">Error!</strong>
        <span class="block sm:inline"><?php echo $error; ?></span>
    </div>
<?php endif; ?>


<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
    <?php if (empty($products)): ?>
        <p class="text-center text-gray-500 col-span-full py-8">No products found. Admin, please add items.</p>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
            <div class="bg-white rounded-xl shadow-lg overflow-hidden transform hover:scale-[1.02] transition-transform duration-300 border border-orange-100 flex flex-col">
                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     class="w-full card-image object-cover object-top" 
                     onerror="this.onerror=null;this.src='https://placehold.co/400x300/fecaca/991b1b?text=Image+Missing';">
                
                <div class="p-5 flex flex-col flex-grow">
                    <h2 class="font-bold text-xl mb-1 text-gray-900 line-clamp-1"><?php echo htmlspecialchars($product['name']); ?></h2>
                    <p class="text-lg font-semibold text-orange-600 mb-2"><?php echo formatCurrency($product['price']); ?></p>
                    <p class="text-gray-600 text-sm mb-4 flex-grow line-clamp-3"><?php echo htmlspecialchars($product['description']); ?></p>
                    
                    <div class="text-sm text-gray-500 mb-3">
                        Stock: 
                        <span class="font-semibold <?php echo $product['stock'] > 10 ? 'text-green-600' : ($product['stock'] > 0 ? 'text-yellow-600' : 'text-red-600'); ?>">
                            <?php echo $product['stock'] > 0 ? $product['stock'] : 'Out of Stock'; ?>
                        </span>
                    </div>

                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="add_to_cart">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <button type="submit" 
                                <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>
                                class="w-full bg-orange-600 text-white font-semibold py-2 rounded-full shadow-md hover:bg-orange-700 transition-colors duration-200 disabled:bg-gray-400 disabled:cursor-not-allowed">
                            <?php echo $product['stock'] <= 0 ? 'Sold Out' : '<i class="fas fa-cart-plus mr-2"></i> Add to Cart'; ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include_once 'footer.php'; ?>