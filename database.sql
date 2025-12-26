-- Database: hima_ecommerce

-- --------------------------------------------------------

-- Table structure for users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for products
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10, 2) NOT NULL,
  `stock` INT(11) NOT NULL DEFAULT 0,
  -- Note: In a real app, this would be a file path. We'll use Base64 string for simplicity like the previous app.
  `image_url` TEXT, 
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for cart
-- IMPORTANT: This table requires 'users' and 'products' tables to be created first due to Foreign Key dependencies.
CREATE TABLE IF NOT EXISTS `cart` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `product_id` INT(11) NOT NULL,
  `quantity` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_product_unique` (`user_id`, `product_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for orders
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('Processing', 'Shipped', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Processing',
  `shipping_address` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for order_items (Details of what was in each order)
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `product_id` INT(11) NOT NULL,
  `quantity` INT(11) NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL, -- Price at time of order
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Initial Data: Create Admin User (Password is 'adminpass')
-- IMPORTANT: The password 'adminpass' is hashed using PASSWORD_DEFAULT for security.
INSERT INTO `users` (`email`, `password`, `role`) VALUES
('admin@himacreations.com', '$2y$10$wT8qOQc3HjX6M.BwF/l9qO8q2v7s.QhA9U3s3X.oT5Z4N7s1Y0wT5', 'admin'); 
-- Hashed value corresponds to 'adminpass'

-- Initial Data: Sample Products
INSERT INTO `products` (`name`, `description`, `price`, `stock`, `image_url`) VALUES
('Kundan Sparkle Bangle Set', 'A magnificent set of bangles studded with sparkling Kundan stones.', 1250.00, 50, 'https://placehold.co/400x300/fecaca/991b1b?text=Kundan+Bangle'),
('Traditional Meenakari Kada', 'Heavy gold-plated Kada featuring detailed Meenakari work.', 999.99, 30, 'https://placehold.co/400x300/f9f9e9/5e5c26?text=Meenakari+Kada'),
('Modern Stone Studded Earrings', 'Elegant drop earrings with precision-cut colorful stones.', 750.00, 100, 'https://placehold.co/400x300/e0f2f1/047878?text=Stone+Earrings');