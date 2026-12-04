-- Migration: Create stock_movements table
-- Purpose: Track all inventory changes (received, sold, damaged, wasted, adjustment)

CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `product_table` enum('products','grocery_products') NOT NULL DEFAULT 'grocery_products',
  `movement_type` enum('received','sold','damaged','wasted','adjustment') NOT NULL,
  `quantity` int(11) NOT NULL,
  `quantity_before` int(11) NOT NULL DEFAULT 0,
  `quantity_after` int(11) NOT NULL DEFAULT 0,
  `reason` text DEFAULT NULL,
  `related_order_id` int(11) DEFAULT NULL,
  `related_order_items_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL COMMENT 'M-Pesa transaction identifier',
  `mpesa_checkout_id` varchar(100) DEFAULT NULL COMMENT 'M-Pesa CheckoutRequestID',
  `mpesa_receipt_id` varchar(100) DEFAULT NULL,
  `mpesa_status` enum('pending','completed','failed','cancelled','timeout') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Indexes for stock_movements
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `product_table` (`product_table`),
  ADD KEY `movement_type` (`movement_type`),
  ADD KEY `related_order_id` (`related_order_id`),
  ADD KEY `transaction_id` (`transaction_id`),
  ADD KEY `mpesa_checkout_id` (`mpesa_checkout_id`);

-- Auto increment
ALTER TABLE `stock_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;