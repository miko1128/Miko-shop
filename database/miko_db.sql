-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 03, 2026 at 01:46 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `miko_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL,
  `user_id` varchar(64) NOT NULL,
  `product_id` varchar(64) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_price` decimal(10,2) DEFAULT 0.00,
  `quantity` int(11) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` varchar(64) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`, `image`) VALUES
('cat_0e2a1ca0dd24c0d7afaf4be6d36599c1', 'Crochet Plushies', 'Crochet', '', '2026-08-29 17:55:18', NULL),
('cat_44b0cbc608d9044c9d6f5c6fcbb65576', 'Glasses', 'Accessories-1', '', '2026-08-29 16:18:30', ''),
('cat_57d0fa39d7a73c545fce0dd1e789fb06', 'Handbags', 'Accessories and crochet', '', '2026-08-29 16:36:35', NULL),
('cat_807dcc2f0a91c64cb384e7f488013ec0', 'Crochet Bouquet', 'Handmade', '', '2026-08-29 16:18:30', 'images/1787993356_Bundle5_medium2.jpg'),
('cat_b839c5885be0f47c0f9687b2b930714d', 'Necklace', 'Accessories', '', '2026-08-29 16:18:30', NULL),
('cat_cbd3f0060ab3ba9b5d512a17729e1f85', 'Hairclips', 'Accessories-3', '', '2026-08-29 16:18:30', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `subject` varchar(150) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `subject`, `message`, `created_at`) VALUES
(1, 'Tester', 'tester@example.com', 'Inquiry', 'Hello Miko Team!', '2026-08-28 17:07:28'),
(2, 'Tester', 'tester@example.com', 'Inquiry', 'Hello Miko Team!', '2026-08-28 17:08:02'),
(3, 'Tester', 'tester@example.com', 'Inquiry', 'Hello Miko Team!', '2026-08-28 17:08:22'),
(4, 'Tester', 'tester@example.com', 'Inquiry', 'Hello Miko Team!', '2026-08-29 12:28:21'),
(5, 'Tester', 'tester@example.com', 'Inquiry', 'Hello Miko Team!', '2026-08-29 13:01:03'),
(6, 'Tester', 'tester@example.com', 'Inquiry', 'Hello Miko Team!', '2026-08-29 13:05:45');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` varchar(64) NOT NULL,
  `user_id` varchar(64) DEFAULT NULL,
  `shipping` text DEFAULT NULL,
  `payment_method` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `total` decimal(10,2) DEFAULT 0.00,
  `currency` varchar(10) DEFAULT NULL,
  `stripe_session_id` varchar(255) DEFAULT NULL,
  `khalti_pidx` varchar(255) DEFAULT NULL,
  `khalti_transaction_id` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `shipping`, `payment_method`, `status`, `total`, `currency`, `stripe_session_id`, `khalti_pidx`, `khalti_transaction_id`, `created_at`) VALUES
('order_6a92ebc8c9a98', 'user_6a365ce96871b', '{\"name\":\"bhumika Tamang\",\"email\":\"bhumikatmg1128@gmail.com\",\"phone\":\"9841595565\",\"address\":\"rsatoipul\",\"city\":\"Kathmandu\",\"state\":\"Bagmati\",\"postal\":\"44600\",\"country\":\"Nepal\"}', 'Khalti', 'Paid', 400.00, 'usd', NULL, 'Boe7Dd5ayeiFxS9JPcVwmw', 'NPf83PuSLFmawPUTB8w4XL', '2026-08-29 20:10:43');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` varchar(64) NOT NULL,
  `product_id` varchar(64) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `quantity` int(11) DEFAULT 1,
  `subtotal` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `name`, `price`, `quantity`, `subtotal`) VALUES
(165, 'order_6a92ebc8c9a98', 'prod_bq_2', 'Tulip Bouquet', 400.00, 1, 400.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` varchar(64) NOT NULL,
  `order_id` varchar(64) NOT NULL,
  `method` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `amount` decimal(10,2) DEFAULT 0.00,
  `currency` varchar(10) DEFAULT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` varchar(64) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `subcategory` varchar(100) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `rating` float DEFAULT NULL,
  `badge` varchar(100) DEFAULT NULL,
  `colors` text DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `availability` varchar(50) DEFAULT 'In Stock',
  `images` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category`, `subcategory`, `name`, `price`, `image`, `description`, `rating`, `badge`, `colors`, `stock`, `created_at`, `availability`, `images`) VALUES
('prod_69fdcb2848e0c', 'Crochet Bouquet', 'Crochet', 'Simple Rose Bouquet', 500.00, 'images/1778240296_IMG_5924.jpeg', 'Five pieces of roses, Handmade with love.', 5, '', '[]', 10, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_69fdccc904538', 'Crochet Bouquet', 'Crochet', 'Sunflower Bouquet', 750.00, 'images/1778240713_IMG_0537__1_.jpeg', 'Two sunflowers paired together, Lasts forever, Handmade with love.', 5, '', '[]', 10, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_69fdcfd87b45a', 'Handbags', 'Accessories', 'Miffy Tote bag', 1300.00, 'images/1778241496_IMG_2044__1_.jpeg', 'Unique tote bag with great quality ,big space, and pockets inside.', 5, '', '[]', 10, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_69fdd0da33bc3', 'Hairclips', 'Accessories', 'Spiderlily hairclip', 210.00, 'images/1778241754_IMG_1324.jpeg', 'realistic Spiderlily hairclip.', 5, '', '[{\"color\":\"White\",\"stock\":10},{\"color\":\"Blue\",\"stock\":10},{\"color\":\"Red\",\"stock\":10}]', 10, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_69fdd4b53df04', 'Necklace', 'Accessories', 'Vivienne westwood orb necklace', 650.00, 'images/1787996007_IMG_7723.jpeg', 'Stainless, Anime nana and vivian westwood collab necklace, Small sized.', 5, 'Trending', '[]', 10, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_6a92b4f330d90', 'Glasses', 'Accessories', 'Hellokitty Glasses', 350.00, 'images/1787999475_IMG_3780.jpeg', 'Glasses you have been looking for every where><\r\nFor hellokitty lovers', 5, '', '[]', 20, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_6a92b7be4bc0a', 'Necklace', 'Accessories', 'Vivienne westwood Black orb(Big sized)', 850.00, 'images/1788000190_IMG_7722.jpeg', 'Big sized Necklace, Nana anime inspired necklace', 5, '', '[]', 3, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_6a92b83ccbdf5', 'Glasses', 'Accessories', 'Chrome Hearts Glasses', 550.00, 'images/1788000316_IMG_5502.jpeg', 'Classic, Trending chrome hearts glasses, Black and silver color.', 5, '', '[]', 14, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_6a92b97276841', 'Glasses', 'Accessories', 'Cateye Glasses', 650.00, 'images/1788000626_IMG_7087.jpeg', 'Anti blue light glasses, Classic option.', 5, '', '[\"Cheery red\",\"Black\"]', 8, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_6a92c8a6cbf0d', 'Handbags', 'Accessories', 'Y2k Ruffle bag', 1850.00, 'images/1788004745_IMG_7422.jpeg', 'Vanwalk dupe bag, hight quality, large space.', 5, '', '[{\"color\":\"Pink\",\"stock\":3},{\"color\":\"Black\",\"stock\":6},{\"color\":\"white\",\"stock\":5}]', 14, '2026-08-29 18:03:36', 'In Stock', '[\"images\\/1788004745_IMG_7297__1_.jpeg\",\"images\\/1788005322_IMG_7418__1_.webp\"]'),
('prod_6a92cd1853f1d', 'Crochet Plushies', 'Crochet', 'Deer plushie', 1500.00, 'images/1788005656_IMG_7729.jpeg', 'Handmade, Detailed crochet plushie.', 5, '', '[]', 5, '2026-08-29 18:03:36', 'In Stock', '[\"images\\/1788005656_IMG_7730.jpeg\"]'),
('prod_6a92cdcced108', 'Crochet Plushies', 'Crochet', 'Snoopy Crochet', 1300.00, 'images/1788005836_IMG_7728.jpeg', 'Character crochet doll.', 5, '', '[]', 3, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_bag_1', 'Handbags', 'Crochet', 'Totoro Tote Bag', 1250.00, 'images/1778241852_IMG_6390.jpeg', 'Handmade crochet bag, Made with Anime character Totoro.Cute everyday tote bag with a soft pastel finish.', 5, '', '[]', 10, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_bq_1', 'Crochet Bouquet', 'Crochet', 'Thai Rose Bouquet', 800.00, 'images/1778240208_IMG_5041.jpeg', 'Handmade bouquet with porcelain rose details.', 5, '', '[]', 10, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_bq_2', 'Crochet Bouquet', 'Crochet', 'Tulip Bouquet', 400.00, 'images/1788000440_IMG_6764.webp', 'Bright tulip bouquet in soft pastel shades.', 5, '', '[]', 10, '2026-08-29 18:03:36', 'In Stock', '[]'),
('prod_hc_1', 'Hairclips', 'Accessories', 'Chrome Hearts Hairclip set', 400.00, 'images/1778241822_IMG_3394.jpeg', 'Swag hairclips, made out of metal.', 5, '', '[]', 10, '2026-08-29 18:03:36', 'In Stock', '[]');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` varchar(64) NOT NULL,
  `product_id` varchar(64) NOT NULL,
  `user_id` varchar(64) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `rating` int(11) NOT NULL DEFAULT 5,
  `comment` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `product_id`, `user_id`, `username`, `rating`, `comment`, `created_at`) VALUES
('review_6a916f747ee7a', 'prod_bq_1', 'user_6a916f7403805', 'TestCustomer', 5, 'Super soft and lovely quality!', '2026-08-29 13:05:45'),
('review_6a916f968e486', 'prod_bq_1', 'cust_1', 'TestCustomer', 5, 'Super soft and lovely quality!', '2026-08-29 13:05:45'),
('review_6a916faa4c762', 'prod_bq_1', 'user_6a916fa9c9a01', 'TestCustomer', 5, 'Super soft and lovely quality!', '2026-08-29 13:05:45'),
('review_6a927f898dc6c', 'prod_bq_1', 'user_6a927f8889e1b', 'TestCustomer', 5, 'Super soft and lovely quality!', '2026-08-29 13:05:45'),
('review_6a928733682cd', 'prod_bq_1', 'user_6a928732cd545', 'TestCustomer', 5, 'Super soft and lovely quality!', '2026-08-29 13:05:45'),
('review_6a92884d0d41a', 'prod_bq_1', 'user_6a92884c6e277', 'TestCustomer', 5, 'Super soft and lovely quality!', '2026-08-29 13:05:45');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` varchar(64) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `wishlist` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `full_name` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `is_admin`, `wishlist`, `created_at`, `full_name`, `phone`, `address`) VALUES
('user_6a365ce96871b', 'bhumika Tamang', 'bhumikatmg1128@gmail.com', '$2y$10$6trcOTXPf4pNPlUhnZSRMunC0z4IUQroTCokEbTnMG7TpaAqj9Bpa', 0, '[]', '2026-08-29 13:15:02', 'bhumika Tamang', '9841595565', 'rsatoipul'),
('user_6a916f7403805', 'TestCustomer', 'testcustomer_1787916148@miko.test', '$2y$10$KgsUicNPhKabCwlW22YybeFrbYqKilXyJOsOjrnqSOghkKLpR59n.', 0, '[]', '2026-08-29 13:15:02', 'Test Customer Name', '9800000000', 'Kathmandu, Nepal'),
('user_6a916fa9c9a01', 'TestCustomer_1787916201', 'testcustomer_1787916201@miko.test', '$2y$10$LvZO2X.YZDIq56/qVdBDfuGcLe0rVDg.MIHMX6QF5jqALmCMg1kIO', 0, '[]', '2026-08-29 13:15:02', 'Test Customer Name', '9800000000', 'Kathmandu, Nepal'),
('user_6a927f8889e1b', 'TestCustomer_1787985800', 'testcustomer_1787985800@miko.test', '$2y$10$fn07g3lFBhi901ig1oEM9uOmvyDy7dpAHNbD0Cgq4wWi11w6cKvx6', 0, '[]', '2026-08-29 13:15:02', 'Test Customer Name', '9800000000', 'Kathmandu, Nepal'),
('user_6a928732cd545', 'TestCustomer_1787987762', 'testcustomer_1787987762@miko.test', '$2y$10$xp7ohRXwFRiG7pexsF64BuCGXZNPxwFdU58drSA/CZJ59v4SPL1l6', 0, '[]', '2026-08-29 13:15:02', 'Test Customer Name', '9800000000', 'Kathmandu, Nepal'),
('user_6a92884c6e277', 'TestCustomer_1787988044', 'testcustomer_1787988044@miko.test', '$2y$10$1S/dfmoUetBa3JnmrrirGOCnGyQbuPdQK3pU4dME/6P0NcOdqXhn.', 0, '[]', '2026-08-29 13:15:02', 'Test Customer Name', '9800000000', 'Kathmandu, Nepal'),
('user_admin', 'admin', 'admin@mikoshop.test', '$2y$10$pFWpW96jHDNTXShMVTEGX.drTMzVrm3fSKh1hP02/w3vbwP80CZf6', 1, '[]', '2026-08-29 13:15:02', NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_product` (`user_id`,`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=166;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
