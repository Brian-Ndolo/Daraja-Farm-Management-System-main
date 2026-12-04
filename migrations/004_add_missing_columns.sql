-- Migration: Add missing columns to orders tables for M-Pesa integration
-- Purpose: Support complete M-Pesa order flow with proper tracking

-- Add missing columns to orders table
ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `total_amount` decimal(10,2) DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS `products` text DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `callback_processed` tinyint(1) DEFAULT 0 COMMENT 'Whether callback was processed';

-- Add missing columns to grocery_orders table
ALTER TABLE `grocery_orders`
  ADD COLUMN IF NOT EXISTS `total_amount` decimal(10,2) DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS `products` text DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `callback_processed` tinyint(1) DEFAULT 0 COMMENT 'Whether callback was processed';

-- Add indexes for common lookups
ALTER TABLE `orders`
  ADD INDEX `idx_checkout_request_id` (`checkout_request_id`),
  ADD INDEX `idx_callback_processed` (`callback_processed`),
  ADD INDEX `idx_mpesa_status` (`mpesa_status`);

ALTER TABLE `grocery_orders`
  ADD INDEX `idx_checkout_request_id` (`checkout_request_id`),
  ADD INDEX `idx_callback_processed` (`callback_processed`),
  ADD INDEX `idx_mpesa_status` (`mpesa_status`);

-- Create unique constraint on checkout_request_id for idempotency
ALTER TABLE `orders`
  ADD UNIQUE INDEX `unique_checkout_request_id` (`checkout_request_id`);

ALTER TABLE `grocery_orders`
  ADD UNIQUE INDEX `unique_checkout_request_id` (`checkout_request_id`);