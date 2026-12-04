<?php
/**
 * M-Pesa Callback Handler for Daraja Farm Management System
 * Handles payment confirmation from Safaricom M-Pesa API
 * Includes idempotency check using CheckoutRequestID
 */

// Log callback for debugging (disable in production)
file_put_contents('php://stdout', date('Y-m-d H:i:s') . " - M-Pesa Callback received\n", FILE_APPEND);

// Parse raw JSON input from M-Pesa
$input = file_get_contents('php://input');
file_put_contents('php://stdout', "Raw input: $input\n", FILE_APPEND);

$callbackData = json_decode($input, true);

if (!$callbackData) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Database connection
$conn = new mysqli("localhost", "root", "", "fms");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Extract M-Pesa callback data
$body = $callbackData['Body'] ?? null;
if (!$body) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid callback structure']);
    exit;
}

$stkCallback = $body['stkCallback'] ?? null;
if (!$stkCallback) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid stkCallback structure']);
    exit;
}

$checkoutRequestId = $stkCallback['CheckoutRequestID'] ?? '';
$resultCode = $stkCallback['ResultCode'] ?? -1;
$resultDesc = $stkCallback['ResultDesc'] ?? 'Unknown result';

$mpesaReceiptNumber = $stkCallback['MerchantData'] ?? '';
$amount = 0;

$items = $stkCallback['CallbackMetadata']['Item'] ?? [];
foreach ($items as $item) {
    if ($item['Name'] == 'Amount') {
        $amount = $item['Value'] ?? 0;
    }
    if ($item['Name'] == 'MpesaReceiptNumber') {
        $mpesaReceiptNumber = $item['Value'] ?? '';
    }
}

$mpesaStatus = ($resultCode == 0) ? 'completed' : 'failed';
$mpesaResponseCode = $resultCode;
$mpesaResponseDescription = $resultDesc;
$callbackTimestamp = date('Y-m-d H:i:s');

// Find order by CheckoutRequestID and calculate total from order_items
// This is the authoritative source for order total
$stmt = $conn->prepare("SELECT o.id, o.checkout_request_id FROM orders o WHERE o.checkout_request_id = ?");
$stmt->bind_param("s", $checkoutRequestId);
$stmt->execute();
$result = $stmt->get_result();

$orderId = null;
$isGroceryOrder = false;

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $orderId = $row['id'];
    $isGroceryOrder = false;
}
$stmt->close();

// Check for grocery_orders
if ($orderId === null) {
    $stmt = $conn->prepare("SELECT o.id, o.checkout_request_id FROM grocery_orders o WHERE o.checkout_request_id = ?");
    $stmt->bind_param("s", $checkoutRequestId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $orderId = $row['id'];
        $isGroceryOrder = true;
    }
    $stmt->close();
}

// If no order found with this CheckoutRequestID, return 404
if ($orderId === null) {
    http_response_code(404);
    echo json_encode([
        'ResultCode' => 1,
        'ResultDesc' => 'Order not found for CheckoutRequestID'
    ]);
    $conn->close();
    exit;
}

// Idempotency: check if callback already processed for this order
$table = $isGroceryOrder ? 'grocery_orders' : 'orders';
$stmt = $conn->prepare("SELECT callback_processed FROM " . $table . " WHERE id = ?");
$stmt->bind_param("i", $orderId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    if ($row['callback_processed'] == 1 || $row['callback_processed'] === true) {
        file_put_contents('php://stdout', "Callback already processed for CheckoutRequestID: $checkoutRequestId\n", FILE_APPEND);
        http_response_code(200);
        echo json_encode([
            'ResultCode' => 0,
            'ResultDesc' => 'Success. Callback already processed (idempotent).',
            'ThirdPartyReferenceID' => $checkoutRequestId
        ]);
        $conn->close();
        exit;
    }
}
$stmt->close();

// Calculate order total from order_items (authoritative source)
$itemsTable = $isGroceryOrder ? 'grocery_order_items' : 'order_items';
$stmt = $conn->prepare("SELECT SUM(subtotal) as calculated_total FROM " . $itemsTable . " WHERE order_id = ?");
$stmt->bind_param("i", $orderId);
$stmt->execute();
$result = $stmt->get_result();
$orderTotal = 0;
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $orderTotal = floatval($row['calculated_total']);
}
$stmt->close();

// SECURITY: Validate amount matches order total (with small tolerance for rounding)
$amountDifference = abs($amount - $orderTotal);
if ($amountDifference > 1.00) {
    file_put_contents('php://stdout', "SECURITY: Amount mismatch. Callback: $amount, Order: $orderTotal\n", FILE_APPEND);
    http_response_code(400);
    echo json_encode([
        'ResultCode' => 1,
        'ResultDesc' => 'Invalid: Amount mismatch'
    ]);
    $conn->close();
    exit;
}

if ($resultCode == 0) {
    // Payment successful - update order status and stock movements
    $conn->begin_transaction();

    try {
        // Update the order in the appropriate table
        if ($isGroceryOrder) {
            $stmt = $conn->prepare("UPDATE grocery_orders
                                    SET mpesa_status = ?, mpesa_response_code = ?, mpesa_response_description = ?,
                                        mpesa_callback_timestamp = ?, mpesa_receipt_number = ?, mpesa_amount = ?,
                                        payment_status = 'Completed', order_status = 'Processing',
                                        callback_processed = 1
                                    WHERE checkout_request_id = ?");
            $stmt->bind_param("sissdss", $mpesaStatus, $mpesaResponseCode, $mpesaResponseDescription,
                              $callbackTimestamp, $mpesaReceiptNumber, $amount, $checkoutRequestId);
        } else {
            $stmt = $conn->prepare("UPDATE orders
                                    SET mpesa_status = ?, mpesa_response_code = ?, mpesa_response_description = ?,
                                        mpesa_callback_timestamp = ?, mpesa_receipt_number = ?, mpesa_amount = ?,
                                        payment_status = 'Completed', order_status = 'Processing',
                                        callback_processed = 1
                                    WHERE checkout_request_id = ?");
            $stmt->bind_param("sissdss", $mpesaStatus, $mpesaResponseCode, $mpesaResponseDescription,
                              $callbackTimestamp, $mpesaReceiptNumber, $amount, $checkoutRequestId);
        }
        $stmt->execute();
        $stmt->close();

        // Update stock movements to mark as completed
        // Note: quantity_before/quantity_after were already set at order creation time
        $stmt = $conn->prepare("UPDATE stock_movements
                                SET mpesa_status = ?, mpesa_callback_timestamp = ?
                                WHERE related_order_id = ? AND mpesa_status = 'pending'");
        $stmt->bind_param("ssi", $mpesaStatus, $callbackTimestamp, $orderId);
        $stmt->execute();
        $stmt->close();

        $conn->commit();

        file_put_contents('php://stdout', "Order updated successfully. OrderID: $orderId, Status: $mpesaStatus\n", FILE_APPEND);

    } catch (Exception $e) {
        $conn->rollback();
        file_put_contents('php://stdout', "Error updating order: " . $e->getMessage() . "\n", FILE_APPEND);

        http_response_code(500);
        echo json_encode([
            'ResultCode' => 1,
            'ResultDesc' => 'Database error: ' . $e->getMessage()
        ]);
        $conn->close();
        exit;
    }
} else {
    // Payment failed - update order with failure status AND RESTORE STOCK
    $conn->begin_transaction();

    try {
        // Get stock movements for this order
        $stmt = $conn->prepare("SELECT id, product_id, quantity FROM stock_movements WHERE related_order_id = ? AND mpesa_status = 'pending'");
        $stmt->bind_param("i", $orderId);
        $stmt->execute();
        $movementResult = $stmt->get_result();

        $movements = [];
        while ($movement = $movementResult->fetch_assoc()) {
            $movements[] = $movement;
        }
        $stmt->close();

        // Restore stock quantity for each product and update movement audit trail
        $productTable = $isGroceryOrder ? 'grocery_products' : 'products';

        foreach ($movements as $movement) {
            $movementId = $movement['id'];
            $productId = $movement['product_id'];
            $qtyToRestore = $movement['quantity'];

            // Get current stock BEFORE restoring
            $stockStmt = $conn->prepare("SELECT stock_quantity FROM " . $productTable . " WHERE id = ?");
            $stockStmt->bind_param("i", $productId);
            $stockStmt->execute();
            $stockResult = $stockStmt->get_result();
            $quantityBefore = $stockResult->fetch_assoc()['stock_quantity'] ?? 0;
            $stockStmt->close();

            // Restore stock by adding back the quantity
            if ($isGroceryOrder) {
                $restoreStmt = $conn->prepare("UPDATE grocery_products SET stock_quantity = stock_quantity + ? WHERE id = ?");
            } else {
                $restoreStmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
            }
            $restoreStmt->bind_param("ii", $qtyToRestore, $productId);
            $restoreStmt->execute();
            $restoreStmt->close();

            $quantityAfter = $quantityBefore + $qtyToRestore;

            // Update stock movement to reflect restoration
            $movementStmt = $conn->prepare("UPDATE stock_movements
                                            SET quantity_before = ?, quantity_after = ?, quantity = ?, mpesa_status = ?,
                                                mpesa_response_description = ?, mpesa_callback_timestamp = ?,
                                                movement_type = 'adjustment'
                                            WHERE id = ?");
            $negQty = -$qtyToRestore;
            $movementStmt->bind_param("iiisssi", $quantityBefore, $quantityAfter, $negQty, $mpesaStatus,
                                       $mpesaResponseDescription, $callbackTimestamp, $movementId);
            $movementStmt->execute();
            $movementStmt->close();
        }

        // Now update the order status
        if ($isGroceryOrder) {
            $stmt = $conn->prepare("UPDATE grocery_orders
                                    SET mpesa_status = ?, mpesa_response_code = ?, mpesa_response_description = ?,
                                        mpesa_callback_timestamp = ?, mpesa_receipt_number = ?,
                                        mpesa_amount = ?, payment_status = 'Failed',
                                        order_status = 'Cancelled', callback_processed = 1
                                    WHERE checkout_request_id = ?");
            $stmt->bind_param("sissdss", $mpesaStatus, $mpesaResponseCode, $mpesaResponseDescription,
                              $callbackTimestamp, $mpesaReceiptNumber, $amount, $checkoutRequestId);
        } else {
            $stmt = $conn->prepare("UPDATE orders
                                    SET mpesa_status = ?, mpesa_response_code = ?, mpesa_response_description = ?,
                                        mpesa_callback_timestamp = ?, mpesa_receipt_number = ?, mpesa_amount = ?,
                                        payment_status = 'Failed', order_status = 'Cancelled',
                                        callback_processed = 1
                                    WHERE checkout_request_id = ?");
            $stmt->bind_param("sissdss", $mpesaStatus, $mpesaResponseCode, $mpesaResponseDescription,
                              $callbackTimestamp, $mpesaReceiptNumber, $amount, $checkoutRequestId);
        }
        $stmt->execute();
        $conn->commit();

        file_put_contents('php://stdout', "Order cancelled and stock restored. OrderID: $orderId\n", FILE_APPEND);

    } catch (Exception $e) {
        $conn->rollback();
        file_put_contents('php://stdout', "Error in failure handling: " . $e->getMessage() . "\n", FILE_APPEND);
        http_response_code(500);
        echo json_encode([
            'ResultCode' => 1,
            'ResultDesc' => 'Database error: ' . $e->getMessage()
        ]);
        $conn->close();
        exit;
    }
}

// Return success response to M-Pesa
http_response_code(200);
$response = [
    'ResultCode' => 0,
    'ResultDesc' => 'Success. Callback processed.',
    'CheckoutRequestID' => $checkoutRequestId,
    'ResultParams' => [
        'ResultCode' => $resultCode,
        'ResultDesc' => $resultDesc,
        'MpesaReceiptNumber' => $mpesaReceiptNumber,
        'Amount' => $amount
    ]
];

echo json_encode($response);
$conn->close();
?>