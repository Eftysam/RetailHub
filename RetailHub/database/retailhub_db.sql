-- ============================================================================
-- RetailHub - Retail Store Management & Shopping System
-- Database Schema & Realistic Sample Data (Bangladeshi Taka - BDT)
-- Compatible with MySQL 8+ / MariaDB 10.4+ (XAMPP)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+06:00";

-- Create database if it does not exist
CREATE DATABASE IF NOT EXISTS `retailhub_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `retailhub_db`;

-- Drop tables in reverse dependency order for clean re-import
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `cart`;
DROP TABLE IF EXISTS `wishlist`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. USERS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(25) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. CATEGORIES TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. PRODUCTS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `products` (
  `product_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_status` (`status`),
  KEY `idx_products_stock` (`stock_quantity`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. WISHLIST TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `wishlist` (
  `wishlist_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`wishlist_id`),
  UNIQUE KEY `uq_wishlist_user_product` (`user_id`, `product_id`),
  KEY `idx_wishlist_product` (`product_id`),
  CONSTRAINT `fk_wishlist_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. CART TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `cart` (
  `cart_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_id`),
  UNIQUE KEY `uq_cart_user` (`user_id`),
  CONSTRAINT `fk_cart_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. CART_ITEMS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `cart_items` (
  `cart_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`cart_item_id`),
  UNIQUE KEY `uq_cart_items_cart_product` (`cart_id`, `product_id`),
  KEY `idx_cart_items_product` (`product_id`),
  CONSTRAINT `fk_cart_items_cart`
    FOREIGN KEY (`cart_id`) REFERENCES `cart` (`cart_id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_cart_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. ORDERS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `order_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `delivery_address` TEXT NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery',
  `payment_status` ENUM('Pending', 'Paid', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `order_status` ENUM('Pending', 'Processing', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `stock_deducted` TINYINT(1) NOT NULL DEFAULT 1,
  `order_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`order_status`),
  KEY `idx_orders_date` (`order_date`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. ORDER_ITEMS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
  `order_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`order_item_id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SAMPLE / DEMO DATA (Clearly identified for university presentation & testing)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- DEMO USERS
-- Default Admin    : admin@retailhub.com    / Admin@123
-- Demo Customer    : customer@retailhub.com / Customer@123
-- Additional Demos : nusrat@example.com, tanvir@example.com, farhana@example.com / Customer@123
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `phone`, `address`, `role`, `created_at`) VALUES
(1, 'RetailHub Admin', 'admin@retailhub.com', '$2y$10$eywn8d5SJGKUTxZX/13EAOMpltX6Bstf2dThk4O9CsiYmWVh.xB76', '01711-000001', 'House 12, Road 4, Dhanmondi, Dhaka 1205', 'admin', '2026-06-01 09:00:00'),
(2, 'Arafat Hossain [Demo]', 'customer@retailhub.com', '$2y$10$JUYVdBADm.8YTOsw/d9dEubP2VBcifNDyXrx/CaKmyjeD0JiOiUEe', '01712-345678', 'Flat 4B, Block C, Bashundhara R/A, Dhaka 1229', 'customer', '2026-07-02 10:15:00'),
(3, 'Nusrat Jahan [Demo]', 'nusrat@example.com', '$2y$10$JUYVdBADm.8YTOsw/d9dEubP2VBcifNDyXrx/CaKmyjeD0JiOiUEe', '01819-223344', 'House 28, Sector 7, Uttara, Dhaka 1230', 'customer', '2026-08-05 14:20:00'),
(4, 'Tanvir Ahmed [Demo]', 'tanvir@example.com', '$2y$10$JUYVdBADm.8YTOsw/d9dEubP2VBcifNDyXrx/CaKmyjeD0JiOiUEe', '01911-556677', '142 Agrabad C/A, Chattogram 4100', 'customer', '2026-09-10 11:45:00'),
(5, 'Farhana Rahman [Demo]', 'farhana@example.com', '$2y$10$JUYVdBADm.8YTOsw/d9dEubP2VBcifNDyXrx/CaKmyjeD0JiOiUEe', '01611-889900', 'Zindabazar Main Road, Sylhet 3100', 'customer', '2026-10-03 16:30:00');

-- ----------------------------------------------------------------------------
-- SAMPLE CATEGORIES (7 Categories)
-- ----------------------------------------------------------------------------
INSERT INTO `categories` (`category_id`, `category_name`, `description`) VALUES
(1, 'Electronics & Gadgets', 'Smartwatches, wireless earbuds, power banks, keyboards, and everyday tech accessories.'),
(2, 'Fashion & Apparel', 'Breathable cotton panjabis, polo shirts, leather bags, and casual footwear.'),
(3, 'Home & Living', 'Modern desk lamps, ceramic mugs, bamboo organizers, and cozy living essentials.'),
(4, 'Beauty & Personal Care', 'Daily skincare serums, grooming kits, and gentle botanical care products.'),
(5, 'Groceries & Essentials', 'Pure Sundarbans honey, Sylhet green tea, aromatic polao rice, and kitchen staples.'),
(6, 'Sports & Fitness', 'Anti-slip yoga mats, insulated flasks, and home workout equipment.'),
(7, 'Books & Stationery', 'Dotted journals, classic fountain pens, and steel desk organizers.');

-- ----------------------------------------------------------------------------
-- SAMPLE PRODUCTS (24 Products with BDT prices and varied stock levels)
-- Note: Stock <= 10 triggers Low Stock alerts; Stock = 0 triggers Out of Stock alerts.
-- ----------------------------------------------------------------------------
INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `price`, `stock_quantity`, `image`, `status`, `created_at`) VALUES
(1, 1, 'ProBeat Wireless Earbuds ANC', 'Active noise-cancelling Bluetooth 5.3 earbuds with 30-hour charging case and crisp call clarity.', 2450.00, 32, 'assets/images/products/product-01.svg', 'active', '2026-06-15 10:00:00'),
(2, 1, 'SmartFit Pulse Watch Series 4', 'AMOLED fitness smartwatch with heart-rate tracking, SpO2 monitor, and 7-day battery life.', 3850.00, 18, 'assets/images/products/product-02.svg', 'active', '2026-06-16 10:00:00'),
(3, 1, 'VoltMax 20000mAh Fast Power Bank', 'Dual USB-C 22.5W fast charging portable power bank with digital LED battery indicator.', 1890.00, 8, 'assets/images/products/product-03.svg', 'active', '2026-06-17 10:00:00'),
(4, 1, 'KeyCraft RGB Mechanical Keyboard', 'Compact 75% mechanical keyboard with tactile brown switches and detachable braided cable.', 3200.00, 0, 'assets/images/products/product-04.svg', 'active', '2026-06-18 10:00:00'),

(5, 2, 'Dhaka Loom Premium Cotton Panjabi', 'Hand-finished 100% combed cotton panjabi tailored for comfort in warm weather and festive occasions.', 1650.00, 25, 'assets/images/products/product-05.svg', 'active', '2026-06-19 10:00:00'),
(6, 2, 'UrbanClassic Navy Polo T-Shirt', 'Breathable pique knit polo shirt in signature navy with reinforced collar and soft finish.', 850.00, 40, 'assets/images/products/product-06.svg', 'active', '2026-06-20 10:00:00'),
(7, 2, 'Heritage Leather Crossbody Bag', 'Compact everyday satchel crafted from full-grain leather with padded tablet sleeve.', 2750.00, 6, 'assets/images/products/product-07.svg', 'active', '2026-06-21 10:00:00'),
(8, 2, 'BreezeWalk Lightweight Sneakers', 'Cushioned EVA sole walking sneakers with breathable knit upper for all-day city comfort.', 2190.00, 14, 'assets/images/products/product-08.svg', 'active', '2026-06-22 10:00:00'),

(9, 3, 'Nordic Warm LED Study Desk Lamp', 'Eye-care dimmable LED desk lamp with 3 color temperatures and flexible aluminum arm.', 1450.00, 22, 'assets/images/products/product-09.svg', 'active', '2026-06-23 10:00:00'),
(10, 3, 'Artisan Ceramic Coffee Mug Set (2pcs)', 'Matte-glazed stoneware 350ml mug pair suitable for microwave and daily espresso or tea.', 680.00, 35, 'assets/images/products/product-10.svg', 'active', '2026-06-24 10:00:00'),
(11, 3, 'Bamboo Multi-Tier Desk Organizer', 'Eco-friendly natural bamboo tabletop organizer with drawers for accessories and chargers.', 1120.00, 5, 'assets/images/products/product-11.svg', 'active', '2026-06-25 10:00:00'),
(12, 3, 'Velvet Soft Cushion Cover Set (4pcs)', 'Set of four 16x16 inch textured velvet cushion covers with concealed zippers.', 950.00, 19, 'assets/images/products/product-12.svg', 'active', '2026-06-26 10:00:00'),

(13, 4, 'GlowPure Vitamin C Facial Serum', 'Lightweight 15% Vitamin C + Hyaluronic Acid brightening serum for daily morning routine.', 980.00, 28, 'assets/images/products/product-13.svg', 'active', '2026-06-27 10:00:00'),
(14, 4, 'Gentleman Beard & Grooming Kit', 'Complete grooming set featuring beard oil, sandalwood balm, boar brush, and travel pouch.', 1350.00, 9, 'assets/images/products/product-14.svg', 'active', '2026-06-28 10:00:00'),
(15, 4, 'Botanical Aloe Vera Soothing Gel', '99% pure cooling aloe vera hydrating gel for skin and hair nourishment.', 450.00, 45, 'assets/images/products/product-15.svg', 'active', '2026-06-29 10:00:00'),

(16, 5, 'Pure Sundarbans Natural Honey (500g)', 'Raw, unfiltered wildflower honey harvested ethically from the Sundarbans mangrove forest.', 650.00, 30, 'assets/images/products/product-16.svg', 'active', '2026-07-01 10:00:00'),
(17, 5, 'Sylhet Reserve Green Tea (200g)', 'Single-origin aromatic whole-leaf green tea sourced directly from Sylhet tea gardens.', 380.00, 50, 'assets/images/products/product-17.svg', 'active', '2026-07-02 10:00:00'),
(18, 5, 'Aromatic Chinigura Polao Rice (5kg)', 'Aged extra-fragrant Bangladeshi Chinigura rice sealed fresh for family meals.', 790.00, 4, 'assets/images/products/product-18.svg', 'active', '2026-07-03 10:00:00'),

(19, 6, 'FlexGrip Anti-Slip Yoga Mat (6mm)', 'High-density TPE exercise and yoga mat with alignment markings and carry strap.', 1250.00, 20, 'assets/images/products/product-19.svg', 'active', '2026-07-04 10:00:00'),
(20, 6, 'HydroSteel Insulated Bottle (1L)', 'Double-wall vacuum stainless steel flask that keeps water cold for 24 hours.', 720.00, 3, 'assets/images/products/product-20.svg', 'active', '2026-07-05 10:00:00'),
(21, 6, 'PowerCore Adjustable Dumbbell Pair', 'Compact rubber-coated home gym dumbbell set adjustable from 2kg to 10kg per hand.', 2950.00, 0, 'assets/images/products/product-21.svg', 'active', '2026-07-06 10:00:00'),

(22, 7, 'Executive Hardcover Dotted Journal', '120gsm cream paper A5 hardcover notebook with lay-flat binding and ribbon bookmark.', 420.00, 60, 'assets/images/products/product-22.svg', 'active', '2026-07-07 10:00:00'),
(23, 7, 'Matte Black Classic Fountain Pen', 'Weighted brass barrel fountain pen with smooth medium nib and refillable ink converter.', 590.00, 24, 'assets/images/products/product-23.svg', 'active', '2026-07-08 10:00:00'),
(24, 7, 'Mesh Steel Desktop Stationery Caddy', 'Powder-coated 6-compartment steel desk organizer for pens, sticky notes, and clips.', 540.00, 7, 'assets/images/products/product-24.svg', 'active', '2026-07-09 10:00:00');

-- ----------------------------------------------------------------------------
-- SAMPLE WISHLIST (For Demo Customer user_id = 2)
-- ----------------------------------------------------------------------------
INSERT INTO `wishlist` (`wishlist_id`, `user_id`, `product_id`, `created_at`) VALUES
(1, 2, 2, '2026-11-28 12:00:00'),
(2, 2, 9, '2026-11-30 15:20:00');

-- ----------------------------------------------------------------------------
-- SAMPLE CART (Empty ready cart for Demo Customer user_id = 2)
-- ----------------------------------------------------------------------------
INSERT INTO `cart` (`cart_id`, `user_id`, `created_at`) VALUES
(1, 2, '2026-11-28 12:00:00');

-- ----------------------------------------------------------------------------
-- SAMPLE ORDERS (8 Demo Orders: 5 Completed, 1 Processing, 1 Pending, 1 Cancelled)
-- Only Completed orders contribute to Total Sales (৳19,990.00 total across 5 months).
-- ----------------------------------------------------------------------------
INSERT INTO `orders` (`order_id`, `user_id`, `customer_name`, `total_amount`, `delivery_address`, `phone`, `payment_method`, `payment_status`, `order_status`, `stock_deducted`, `order_date`) VALUES
(1, 2, 'Arafat Hossain [Demo]', 4150.00, 'Flat 4B, Block C, Bashundhara R/A, Dhaka 1229', '01712-345678', 'Cash on Delivery', 'Paid', 'Completed', 1, '2026-07-14 11:20:00'),
(2, 3, 'Nusrat Jahan [Demo]', 3610.00, 'House 28, Sector 7, Uttara, Dhaka 1230', '01819-223344', 'Cash on Delivery', 'Paid', 'Completed', 1, '2026-08-19 15:40:00'),
(3, 4, 'Tanvir Ahmed [Demo]', 4690.00, '142 Agrabad C/A, Chattogram 4100', '01911-556677', 'Cash on Delivery', 'Paid', 'Completed', 1, '2026-09-22 10:15:00'),
(4, 5, 'Farhana Rahman [Demo]', 3510.00, 'Zindabazar Main Road, Sylhet 3100', '01611-889900', 'Cash on Delivery', 'Paid', 'Completed', 1, '2026-10-12 18:05:00'),
(5, 2, 'Arafat Hossain [Demo]', 4030.00, 'Flat 4B, Block C, Bashundhara R/A, Dhaka 1229', '01712-345678', 'Cash on Delivery', 'Paid', 'Completed', 1, '2026-11-18 14:30:00'),
(6, 3, 'Nusrat Jahan [Demo]', 3430.00, 'House 28, Sector 7, Uttara, Dhaka 1230', '01819-223344', 'Cash on Delivery', 'Pending', 'Processing', 1, '2026-11-29 09:50:00'),
(7, 4, 'Tanvir Ahmed [Demo]', 3240.00, '142 Agrabad C/A, Chattogram 4100', '01911-556677', 'Cash on Delivery', 'Pending', 'Pending', 1, '2026-12-01 16:45:00'),
(8, 5, 'Farhana Rahman [Demo]', 1900.00, 'Zindabazar Main Road, Sylhet 3100', '01611-889900', 'Cash on Delivery', 'Cancelled', 'Cancelled', 0, '2026-11-25 13:10:00');

-- ----------------------------------------------------------------------------
-- SAMPLE ORDER ITEMS (Snapshots of product name & unit price at order time)
-- ----------------------------------------------------------------------------
INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `product_name`, `unit_price`, `quantity`, `subtotal`) VALUES
-- Order #1 (2450 + 1700 = 4150)
(1, 1, 1, 'ProBeat Wireless Earbuds ANC', 2450.00, 1, 2450.00),
(2, 1, 6, 'UrbanClassic Navy Polo T-Shirt', 850.00, 2, 1700.00),
-- Order #2 (1650 + 1960 = 3610)
(3, 2, 5, 'Dhaka Loom Premium Cotton Panjabi', 1650.00, 1, 1650.00),
(4, 2, 13, 'GlowPure Vitamin C Facial Serum', 980.00, 2, 1960.00),
-- Order #3 (3850 + 840 = 4690)
(5, 3, 2, 'SmartFit Pulse Watch Series 4', 3850.00, 1, 3850.00),
(6, 3, 22, 'Executive Hardcover Dotted Journal', 420.00, 2, 840.00),
-- Order #4 (1450 + 1300 + 760 = 3510)
(7, 4, 9, 'Nordic Warm LED Study Desk Lamp', 1450.00, 1, 1450.00),
(8, 4, 16, 'Pure Sundarbans Natural Honey (500g)', 650.00, 2, 1300.00),
(9, 4, 17, 'Sylhet Reserve Green Tea (200g)', 380.00, 2, 760.00),
-- Order #5 (2190 + 1250 + 590 = 4030)
(10, 5, 8, 'BreezeWalk Lightweight Sneakers', 2190.00, 1, 2190.00),
(11, 5, 19, 'FlexGrip Anti-Slip Yoga Mat (6mm)', 1250.00, 1, 1250.00),
(12, 5, 23, 'Matte Black Classic Fountain Pen', 590.00, 1, 590.00),
-- Order #6 (2750 + 680 = 3430)
(13, 6, 7, 'Heritage Leather Crossbody Bag', 2750.00, 1, 2750.00),
(14, 6, 10, 'Artisan Ceramic Coffee Mug Set (2pcs)', 680.00, 1, 680.00),
-- Order #7 (1890 + 1350 = 3240)
(15, 7, 3, 'VoltMax 20000mAh Fast Power Bank', 1890.00, 1, 1890.00),
(16, 7, 14, 'Gentleman Beard & Grooming Kit', 1350.00, 1, 1350.00),
-- Order #8 (950 * 2 = 1900)
(17, 8, 12, 'Velvet Soft Cushion Cover Set (4pcs)', 950.00, 2, 1900.00);

COMMIT;
