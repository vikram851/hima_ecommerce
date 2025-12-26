<?php
// Load configuration and start session
include_once 'config.php'; 

// Fetch cart item count for display
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT SUM(quantity) AS total_items FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $cart_count = (int)$row['total_items'];
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hima's Creations - <?php echo $page_title ?? 'Home'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Dancing+Script:wght@400;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #fefcfb; }
        .font-dancing { font-family: 'Dancing Script', cursive; }
        /* Simple utility for image aspect ratio */
        .card-image { aspect-ratio: 4/3; }
    </style>
</head>
<body class="text-gray-800">
    <!-- Header & Navigation -->
    <header class="bg-gray-900 shadow-xl sticky top-0 z-50 border-b border-orange-500/30">
        <nav class="container mx-auto px-6 py-4 flex justify-between items-center">
            <!-- Logo Section -->
            <div class="flex items-center space-x-2">
                <a href="index.php" class="text-3xl font-dancing font-bold text-white">Hima's Creations</a>
            </div>

            <!-- Navigation Links -->
            <div class="flex space-x-4 md:space-x-8 text-sm font-medium items-center">
                <a href="index.php" class="text-gray-300 hover:text-orange-400 transition-colors">Catalog</a>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'customer'): ?>
                    <a href="orders.php" class="text-gray-300 hover:text-orange-400 transition-colors">My Orders</a>
                <?php endif; ?>
                <a href="admin_login.php" class="text-red-400 hover:text-red-500 transition-colors font-bold">Admin</a>
            </div>

            <!-- Cart Button and Auth -->
            <div class="flex items-center space-x-4">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="text-sm text-gray-400 hidden sm:block">
                        Logged in as: <?php echo $_SESSION['user_role']; ?>
                    </span>
                    <a href="logout.php" class="text-gray-300 hover:text-orange-400 transition-colors text-sm"><i class="fas fa-sign-out-alt mr-1"></i>Sign Out</a>
                <?php else: ?>
                    <a href="login.php" class="text-gray-300 hover:text-orange-400 transition-colors text-sm"><i class="fas fa-sign-in-alt mr-1"></i>Sign In</a>
                <?php endif; ?>

                <?php if (!isAdmin()): // Hide cart for admin ?>
                    <a href="cart.php" class="bg-orange-600 text-white font-semibold py-2 px-4 rounded-full shadow-lg hover:bg-orange-700 transition-transform text-sm transform hover:scale-105">
                         <i class="fas fa-shopping-cart mr-2"></i> Cart (<?php echo $cart_count; ?>)
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main class="min-h-screen pt-8 container mx-auto px-6">