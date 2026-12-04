# M-Pesa Configuration Guide

## Overview

This document explains the M-Pesa STK Push integration for the Daraja Farm Management System, including setup, configuration, and callback handling.

## Architecture

### Components
- **Daraja API**: Safaricom's payment gateway
- **STK Push**: Push notification to customer's M-Pesa menu
- **Callback URL**: Endpoint receiving payment confirmation
- **Stock Management**: Inventory adjustment based on payment status

### Flow Diagram
```
Customer Checkout
       ↓
Server → Daraja API (STK Push request)
       ↓
Safaricom → Customer (STK Push notification)
       ↓
Customer Action (Pay/Cancel)
       ↓
Safaricom → Server (Callback to api/mpesa/callback.php)
       ↓
Server → Database (Update order + stock status)
```

---

## Environment Configuration

### Required Variables
Set these environment variables on your server:

```bash
# Daraja API Credentials
export MPESA_CONSUMER_KEY="your_consumer_key"
export MPESA_CONSUMER_SECRET="your_consumer_secret"
export MPESA_SHORTCODE="your_business_shortcode"
export MPESA_PASSKEY="your_passkey"

# Callback Configuration
export MPESA_CALLBACK_URL="https://your-domain.com/api/mpesa/callback.php"

# Environment (sandbox or production)
export MPESA_ENV="sandbox"
```

### Local Development (.env file)
Create a `.env` file (not committed to Git):
```
MPESA_CONSUMER_KEY=your_consumer_key
MPESA_CONSUMER_SECRET=your_consumer_secret
MPESA_SHORTCODE=174379
MPESA_PASSKEY=bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919
MPESA_CALLBACK_URL=https://your-ngrok-url.ngrok.io/api/mpesa/callback.php
MPESA_ENV=sandbox
```

---

## Daraja API Setup

### 1. Register for Developer Account
1. Visit [Safaricom Developer Portal](https://developer.safaricom.co.ke/)
2. Create an account and log in
3. Create a new application

### 2. Create Application
1. Select "M-Pesa" as the product
2. Choose STK Push as the integration type
3. Note down:
   - Consumer Key
   - Consumer Secret
   - Business ShortCode
   - Passkey

### 3. Configure Callback URL
1. Navigate to your app settings
2. Set Callback URL to your endpoint:
   - Development: `https://<ngrok-url>/api/mpesa/callback.php`
   - Production: `https://yourdomain.com/api/mpesa/callback.php`
3. Enable SSL (HTTPS is required)

### 4. OAuth Authentication
The system uses OAuth2 to obtain access tokens:

```php
// Token endpoint differs by environment
Sandbox:     https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials
Production:  https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials
```

---

## Payment Flow

### Phase 1: Order Creation
1. Customer adds items to cart
2. System creates order record with `mpesa_status='pending'`
3. Stock movement record created with `mpesa_status='pending'`
4. System retrieves M-Pesa access token
5. STK Push request sent to Daraja API

### Phase 2: STK Push
Customer receives M-Pesa prompt on their phone:
```
Business is requesting to send you KSH 100.00
Continue with STK Push?
[Y] [N]
```

### Phase 3: Callback Processing
When customer pays or cancels, Safaricom sends callback:

#### Success Response (ResultCode = 0)
```json
{
  "Body": {
    "stkCallback": {
      "CheckoutRequestID": "LMRxxxxxxxx",
      "ResultCode": 0,
      "ResultDesc": "Success",
      "MerchantData": "xxxx",
      "CallbackMetadata": {
        "Item": [
          {"Name": "Amount", "Value": 100.00},
          {"Name": "MpesaReceiptNumber", "Value": "LMMxxxxxxxx"}
        ]
      }
    }
  }
}
```

#### Failure Response (ResultCode ≠ 0)
```json
{
  "Body": {
    "stkCallback": {
      "CheckoutRequestID": "LMRxxxxxxxx",
      "ResultCode": 1063,
      "ResultDesc": "Insufficient balance"
    }
  }
}
```

---

## Callback Handler Implementation

### Files
- `api/mpesa/callback.php` (or `mpesa-callback.php` in this system)

### Idempotency
The callback handler implements idempotency protection:
```php
// Check if callback already processed
$stmt = $conn->prepare("SELECT callback_processed FROM orders WHERE id = ?");
// If processed, return early with success
```

### Stock Management on Callback

#### Success Path
- Update `mpesa_status` to 'completed' on order
- Update `mpesa_status` to 'completed' on stock_movements
- Stock already deducted, no further action

#### Failure Path
- Update `mpesa_status` to 'failed' on order
- Retrieve pending stock movements
- Calculate `quantity_before` from current stock
- Restore stock quantity
- Calculate `quantity_after`
- Update movement with negative quantity
- Set `mpesa_status` to 'failed' on movements

### Amount Validation
```php
// Validate against order_items (authoritative source)
$amountDifference = abs($amount - $orderTotal);
if ($amountDifference > 1.00) {
    // Reject - potential fraud or rounding error
}
```

---

## Sandbox Testing

### Test Phone Numbers
Use your own registered phone number for testing:
- Format: `2547XXXXXXXX` or `07XXXXXXXX`

### Sandbox Credentials
Default sandbox shortcode: `174379`
Sandbox passkey: `bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919`

### Testing Flow
1. Configure ngrok: `ngrok http 80`
2. Set callback URL to ngrok URL
3. Get sandbox credentials from Daraja portal
4. Test order creation
5. Receive STK Push on test phone
6. Cancel or pay
7. Verify callback processing

---

## Production Checklist

Before going live:

- [ ] Generate production API credentials
- [ ] Update `MPESA_ENV` to 'production'
- [ ] Change callback URL to production HTTPS endpoint
- [ ] Request Go-Live approval from Daraja portal
- [ ] Test with small amounts first
- [ ] Monitor callback logs
- [ ] Verify stock restoration on simulated failures

---

## Common Issues

### Callback Not Received
1. Verify HTTPS is used
2. Check callback URL in Daraja dashboard
3. Verify server firewall allows incoming requests

### Invalid Phone Number
- Customer phone must be in format `2547XXXXXXXX`
- M-Pesa requires active Safaricom line

### Amount Mismatch
- Callback validates against `order_items` subtotal
- Ensure cart total calculation is correct
- Tolerance: ±1.00 KSH for rounding

### Duplicate Orders
- Use unique order references
- Idempotency check uses `callback_processed` flag
- Monitor for race conditions

---

## Security Considerations

1. **Never store credentials in code**
2. **Use environment variables**
3. **Validate callback signatures** (future enhancement)
4. **Implement rate limiting on callback endpoint**
5. **Log all callback requests for audit**
6. **Use transactions for stock operations**

---

## Monitoring

### Log Locations
- `php://stdout` for callback logs
- Database `orders.mpesa_status` field
- `stock_movements.mpesa_status` field

### Key Metrics
- Successful callbacks
- Failed callbacks
- Amount variance
- Processing time per callback

### Alert Conditions
- Callback fails idempotency check
- Amount variance exceeds 1.00 KSH
- Stock restoration fails
- Database errors during callback