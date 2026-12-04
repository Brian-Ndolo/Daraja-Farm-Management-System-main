-- Migration: Add M-Pesa tracking columns to orders tables
-- Purpose: Track M-Pesa transaction details for payment reconciliation

-- Add columns to grocery_orders for M-Pesa tracking
ALTER TABLE `grocery_orders`
  ADD COLUMN `merchant_request_id` varchar(100) DEFAULT NULL COMMENT 'M-Pesa MerchantRequestID',
  ADD COLUMN `checkout_request_id` varchar(100) DEFAULT NULL COMMENT 'M-Pesa CheckoutRequestID',
  ADD COLUMN `mpesa_receipt_number` varchar(100) DEFAULT NULL COMMENT 'M-Pesa ResultCode and Receipt',
  ADD COLUMN `mpesa_amount` decimal(10,2) DEFAULT NULL,
  ADD COLUMN `mpesa_phone` varchar(20) DEFAULT NULL,
  ADD COLUMN `mpesa_status` enum('pending','completed','failed','cancelled','timeout') DEFAULT 'pending',
  ADD COLUMN `mpesa_response_code` varchar(10) DEFAULT NULL,
  ADD COLUMN `mpesa_response_description` text DEFAULT NULL,
  ADD COLUMN `mpesa_callback_timestamp` datetime DEFAULT NULL COMMENT 'When callback was received',
  ADD COLUMN `callback_processed` tinyint(1) DEFAULT 0 COMMENT 'Whether callback was processed';

-- Add indexes for common lookups
ALTER TABLE `grocery_orders`
  ADD KEY `checkout_request_id` (`checkout_request_id`),
  ADD KEY `merchant_request_id` (`merchant_request_id`),
  ADD KEY `mpesa_status` (`mpesa_status`),
  ADD KEY `callback_processed` (`callback_processed`);

-- Add columns to orders (fruit/vegetable orders) for M-Pesa tracking
ALTER TABLE `orders`
  ADD COLUMN `merchant_request_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `checkout_request_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `mpesa_receipt_number` varchar(100) DEFAULT NULL,
  ADD COLUMN `mpesa_amount` decimal(10,2) DEFAULT NULL,
  ADD COLUMN `mpesa_phone` varchar(20) DEFAULT NULL,
  ADD COLUMN `mpesa_status` enum('pending','completed','failed','cancelled','timeout') DEFAULT 'pending',
  ADD COLUMN `mpesa_response_code` varchar(10) DEFAULT NULL,
  ADD COLUMN `mpesa_response_description` text DEFAULT NULL,
  ADD COLUMN `mpesa_callback_timestamp` datetime DEFAULT NULL,
  ADD COLUMN `callback_processed` tinyint(1) DEFAULT 0;

-- Add indexes for common lookups
ALTER TABLE `orders`
  ADD KEY `checkout_request_id` (`checkout_request_id`),
  ADD KEY `merchant_request_id` (`merchant_request_id`),
  ADD KEY `mpesa_status` (`mpesa_status`),
  ADD KEY `callback_processed` (`callback_processed`);