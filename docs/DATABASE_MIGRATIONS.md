# Database Migrations

## Overview

This document describes all database migrations for the Daraja Farm Management System, including their purpose, order, and dependencies.

## Migration Order

Migrations must be applied in numerical order to ensure schema integrity.

| Order | File | Purpose |
|-------|------|---------|
| 001 | `001_stock_movements_table.sql` | Create stock tracking table |
| 002 | `002_add_mpesa_columns_to_orders.sql` | Add M-Pesa tracking columns |
| 003 | `003_seed_products_table.sql` | Seed initial product data |
| 004 | `004_add_missing_columns.sql` | Add missing columns and indexes |

---

## Migration 001: stock_movements_table.sql

### Purpose
Create the `stock_movements` table to track all inventory changes with audit trail.

### Schema
```sql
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
```

### Indexes
- PRIMARY KEY on `id`
- KEY on `product_id`
- KEY on `product_table`
- KEY on `movement_type`
- KEY on `related_order_id`
- KEY on `transaction_id`
- KEY on `mpesa_checkout_id`

---

## Migration 002: add_mpesa_columns_to_orders.sql

### Purpose
Add M-Pesa transaction tracking columns to orders tables for payment reconciliation.

### Tables Modified
- `grocery_orders`
- `orders`

### Columns Added
| Column | Type | Purpose |
|--------|------|---------|
| `merchant_request_id` | varchar(100) | Daraja MerchantRequestID |
| `checkout_request_id` | varchar(100) | Daraja CheckoutRequestID |
| `mpesa_receipt_number` | varchar(100) | M-Pesa transaction ID |
| `mpesa_amount` | decimal(10,2) | Amount paid via M-Pesa |
| `mpesa_phone` | varchar(20) | Customer phone number |
| `mpesa_status` | enum | Payment status |
| `mpesa_response_code` | varchar(10) | Daraja response code |
| `mpesa_response_description` | text | Daraja response message |
| `mpesa_callback_timestamp` | datetime | When callback was received |
| `callback_processed` | tinyint(1) | Idempotency flag |

### Indexes Added
- `idx_checkout_request_id`
- `idx_callback_processed`
- `idx_mpesa_status`

---

## Migration 003: seed_products_table.sql

### Purpose
Populate the products table with initial fruit and vegetable inventory.

### Products Seeded
| ID | Name | Category | Price | Stock | Organic |
|----|------|----------|-------|-------|---------|
| 1 | Fresh Tomatoes | Vegetables | 50.00 | 150 | Yes |
| 2 | Onions | Vegetables | 30.00 | 200 | No |
| 3 | Carrots | Vegetables | 35.00 | 120 | Yes |
| 4 | Bananas | Fruits | 40.00 | 180 | Yes |
| 5 | Apples | Fruits | 65.00 | 80 | No |
| 6 | Oranges | Fruits | 45.00 | 95 | Yes |
| 7 | Sweet Potatoes | Vegetables | 40.00 | 110 | Yes |
| 8 | Spinach | Vegetables | 55.00 | 75 | Yes |
| 9 | Beans | Vegetables | 60.00 | 90 | No |
| 10 | Cabbage | Vegetables | 45.00 | 85 | Yes |
| 11 | Potatoes | Vegetables | 30.00 | 200 | No |
| 12 | Mangoes | Fruits | 70.00 | 65 | No |

### Indexes
- PRIMARY KEY on `id`
- KEY on `category`

---

## Migration 004: add_missing_columns.sql

### Purpose
Add missing columns and indexes for complete M-Pesa integration support.

### Tables Modified
- `orders`
- `grocery_orders`

### Columns Added
| Column | Type | Purpose |
|--------|------|---------|
| `total_amount` | decimal(10,2) | Order total amount |
| `products` | text | Product details |
| `callback_processed` | tinyint(1) | Idempotency flag |

### Indexes Added
- `idx_checkout_request_id`
- `idx_callback_processed`
- `idx_mpesa_status`

### Unique Constraints
- UNIQUE INDEX on `checkout_request_id` (prevents duplicate orders)

---

## Database Relationships

### Key Relationships
```
products.id → stock_movements.product_id (via product_id + product_table)
orders.id → stock_movements.related_order_id
grocery_orders.id → stock_movements.related_order_id
order_items.order_id → orders.id
grocery_order_items.order_id → grocery_orders.id
```

### Foreign Key Considerations
- MySQL relationships are NOT enforced at database level
- All referential integrity handled in application code
- Use transactions for consistency

---

## Running Migrations

### Via MySQL CLI
```bash
mysql -u root -p fms < migrations/001_stock_movements_table.sql
mysql -u root -p fms < migrations/002_add_mpesa_columns_to_orders.sql
mysql -u root -p fms < migrations/003_seed_products_table.sql
mysql -u root -p fms < migrations/004_add_missing_columns.sql
```

### Via SQL File
```bash
# If combined into single file
mysql -u root -p fms < database_setup.sql
```

---

## Verification Queries

### Check stock movements table
```sql
SELECT COUNT(*) as movement_count FROM stock_movements;
SELECT movement_type, COUNT(*) FROM stock_movements GROUP BY movement_type;
```

### Check orders table
```sql
SELECT COUNT(*) as order_count FROM orders;
SELECT COUNT(*) as grocery_order_count FROM grocery_orders;
```

### Check products table
```sql
SELECT category, COUNT(*), AVG(price), SUM(stock_quantity) 
FROM products 
GROUP BY category;
```

### Verify M-Pesa columns exist
```sql
SHOW COLUMNS FROM orders LIKE '%mpesa%';
SHOW COLUMNS FROM grocery_orders LIKE '%mpesa%';
```