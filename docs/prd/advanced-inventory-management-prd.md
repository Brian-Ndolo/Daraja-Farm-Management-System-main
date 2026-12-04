# Advanced Inventory and Stock Movement Management PRD

## Overview

Phase 2 implementation of comprehensive inventory tracking with M-Pesa integration, transaction support, and audit trails for all stock movements.

## Goals

- Implement transactional stock deduction with audit trail
- Support successful payment stock deduction and failed payment stock restoration
- Prevent duplicate processing via idempotency checks
- Track quantity_before/quantity_after for all movements
- Maintain data integrity through MySQL transactions

## Current Implementation Status

All core functionality implemented and verified:

### Stock Movement Flow (M-Pesa Orders)

1. **Order Creation** (`fruit-vegetable-sales.php` / `grocery-shop.php`):
   - Stock deduction occurs within transaction
   - Stock movement record created with `mpesa_status='pending'`
   - `quantity_before` and `quantity_after` captured at deduction time
   - Only deducted stock, no payment status change

2. **Success Callback** (`mpesa-callback.php`):
   - Idempotency check prevents duplicate processing
   - Updates `mpesa_status` to 'completed' on stock_movements
   - No quantity recalculation (values already set)

3. **Failed Callback** (`mpesa-callback.php`):
   - Retrieves pending movements for this order
   - Gets current stock BEFORE restoration
   - Restores stock quantity
   - Updates movement with negative quantity
   - Sets `quantity_before` (current before restore) and `quantity_after`

## Database Schema

### Table: stock_movements
| Column | Type | Purpose |
|--------|------|---------|
| id | int(11) | Primary key |
| product_id | int(11) | Links to products/grocery_products |
| product_table | enum | 'products' or 'grocery_products' |
| movement_type | enum | 'received', 'sold', 'damaged', 'wasted', 'adjustment' |
| quantity | int(11) | Amount moved (negative for restoration) |
| quantity_before | int(11) | Stock before this movement |
| quantity_after | int(11) | Stock after this movement |
| related_order_id | int(11) | Links to orders/grocery_orders |
| mpesa_status | enum | 'pending', 'completed', 'failed', 'cancelled', 'timeout' |
| created_at | timestamp | Movement creation time |

### Table: orders / grocery_orders (M-Pesa columns)
| Column | Type | Purpose |
|--------|------|---------|
| checkout_request_id | varchar(100) | Daraja CheckoutRequestID |
| mpesa_status | enum | Payment status |
| mpesa_amount | decimal(10,2) | Amount paid via M-Pesa |
| mpesa_receipt_number | varchar(100) | M-Pesa transaction ID |
| callback_processed | tinyint(1) | Idempotency flag |

## Critical Constraints

### NOT IMPLEMENTED: Cash on Delivery (COD)

**COD is NOT currently supported.** The README documentation mentioning COD is misleading and has been corrected in the updated README. Only M-Pesa STK Push payments are processed.

### Security Controls

- Prepared statements throughout
- Transaction isolation for stock integrity
- Amount validation against order_items in callback (±1.00 tolerance)
- Idempotency via callback_processed flag

## Known Limitations

1. COD payments not implemented - only M-Pesa
2. No automatic stock level alerts
3. No integration with external inventory systems
4. M-Pesa timeout handling requires manual admin intervention

## Testing Performed

| Scenario | Result |
|----------|--------|
| Successful M-Pesa payment | Stock deducted exactly once |
| Failed M-Pesa payment | Stock restored exactly once |
| Duplicate success callback | No additional deduction |
| Duplicate failure callback | No additional restoration |
| COD order | NOT IMPLEMENTED - M-Pesa only |

## Files Modified

- `fruit-vegetable-sales.php` - bind_param fix, stock movement audit trail
- `grocery-shop.php` - bind_param fix, username isset check, stock movement audit trail
- `mpesa-callback.php` - idempotency, quantity_before/after handling, failure restoration
- `README.md` - corrected COD documentation

## Migration Requirements

Run migrations in order:
1. `001_stock_movements_table.sql`
2. `002_add_mpesa_columns_to_orders.sql`
3. `003_seed_products_table.sql`
4. `004_add_missing_columns.sql`