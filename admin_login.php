<?php
$page_title = 'Admin Login';
include_once 'config.php'; 

// Check if admin is already logged in
if (isAdmin()) {
    header("Location: admin_dashboard.php");
    exit;
}

$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Simple validation
    if (empty($email) || empty($password)) {
        $login_error = "Email and password are required.";
    } else {
        // Query database for admin user
        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ? AND role = 'admin'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password hash
            // The password in database.sql is 'adminpass'
            if (password_verify($password, $user['password'])) {
                // Successful login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                header("Location: admin_dashboard.php");
                exit;
            } else {
                $login_error = "Invalid password.";
            }
        } else {
            $login_error = "No admin account found with that email.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Hima's Creations</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;700&family=Dancing+Script:wght@700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #fefcfb; }
        .font-dancing { font-family: 'Dancing Script', cursive; }
    </style>
</head>
<body class="text-gray-800 min-h-screen flex items-center justify-center">

    <div class="max-w-md mx-auto bg-white p-8 rounded-xl shadow-2xl border-4 border-red-100">
        <h1 class="text-4xl font-bold text-center mb-6 text-red-700">Admin Portal</h1>
        <p class="text-center text-gray-500 mb-8">Sign in to manage inventory and orders.</p>
        
        <?php if (!empty($login_error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                <strong class="font-bold">Error!</strong>
                <span class="block sm:inline"><?php echo $login_error; ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-red-50 p-4 rounded-lg mb-6 text-sm text-red-700 border border-red-300">
            <p class="font-semibold mb-2">Login Credentials (From `database.sql`):</p>
            <p>Email: <span class="font-mono">admin@himacreations.com</span></p>
            <p>Password: <span class="font-mono">adminpass</span></p>
        </div>
        
        <form method="POST" action="admin_login.php">
            <div class="space-y-4">
                <input type="email" id="email" name="email" placeholder="Admin Email" value="admin@himacreations.com" class="w-full p-3 border border-gray-300 rounded-md focus:ring-red-500" required>
                <input type="password" id="password" name="password" placeholder="Password" value="adminpass" class="w-full p-3 border border-gray-300 rounded-md focus:ring-red-500" required>
                <button type="submit" class="w-full bg-red-600 text-white font-semibold py-3 rounded-md shadow-lg hover:bg-red-700 transition-colors transform hover:scale-[1.01]">
                    <i class="fas fa-lock mr-2"></i> Log In
                </button>
            </div>
        </form>
    </div>

</body>
</html>