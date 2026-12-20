<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

if (empty($_SESSION['User_ID'])) {
    header('Location: ../member2/login.php');
    exit;
}

if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    die('Invalid CSRF token.');
}

$userId = (int) $_SESSION['User_ID'];

try {
    $pdo->beginTransaction();

    $userStmt = $pdo->prepare("SELECT Delivery_Address, Postcode, City, State FROM user WHERE User_ID = ?");
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();
    if (!$user) {
        throw new RuntimeException('User account not found.');
    }

    $shippingAddress = trim($user['Delivery_Address'] ?? '');
    if (!empty($user['Postcode']) && strpos($shippingAddress, $user['Postcode']) === false) {
        $parts = array_filter([
            $shippingAddress,
            $user['Postcode'] ?? '',
            $user['City'] ?? '',
            $user['State'] ?? '',
        ]);
        $shippingAddress = implode(', ', $parts);
    }

    $cartStmt = $pdo->prepare("SELECT Carts_ID FROM carts WHERE User_ID = ? FOR UPDATE");
    $cartStmt->execute([$userId]);
    $cart = $cartStmt->fetch();
    if (!$cart) {
        throw new RuntimeException('No active cart found.');
    }
    $cartId = (int) $cart['Carts_ID'];

    $itemsStmt = $pdo->prepare("SELECT Product_ID, Quantity FROM carts_item WHERE Carts_ID = ? ORDER BY Product_ID ASC");
    $itemsStmt->execute([$cartId]);
    $cartItems = $itemsStmt->fetchAll();

    if (empty($cartItems)) {
        throw new RuntimeException('Your cart is empty.');
    }

    $lockProductStmt = $pdo->prepare("SELECT Product_ID, Product_Name, Price, Stock, Availability FROM products WHERE Product_ID = ? FOR UPDATE");
    $subtotal = 0.00;
    $validatedLines = [];

    foreach ($cartItems as $ci) {
        $prodId = (int) $ci['Product_ID'];
        $qty    = (int) $ci['Quantity'];

        $lockProductStmt->execute([$prodId]);
        $product = $lockProductStmt->fetch();

        if (!$product || ($product['Availability'] ?? '') !== 'Available') {
            throw new RuntimeException("Product ID {$prodId} is no longer available.");
        }
        if ($qty < 1 || $qty > 10) {
            throw new RuntimeException("Quantity for {$product['Product_Name']} must be between 1 and 10.");
        }
        if ($qty > (int) $product['Stock']) {
            throw new RuntimeException("Insufficient stock for {$product['Product_Name']} (Available: {$product['Stock']}).");
        }

        $unitPrice = (float) $product['Price'];
        $lineTotal = round($unitPrice * $qty, 2);
        $subtotal += $lineTotal;

        $validatedLines[] = [
            'product_id' => $prodId,
            'quantity'   => $qty,
            'unit_price' => $unitPrice,
            'subtotal'   => $lineTotal,
        ];
    }

    $deliveryFee = ($subtotal >= 200.00) ? 0.00 : 10.00;
    $grandTotal  = round($subtotal + $deliveryFee, 2);

    $orderStmt = $pdo->prepare("
        INSERT INTO orders (User_ID, Subtotal, Delivery_Fee, Total_Amount, Order_Status, Delivery_Address)
        VALUES (?, ?, ?, ?, 'Pending Payment', ?)
    ");
    $orderStmt->execute([$userId, $subtotal, $deliveryFee, $grandTotal, $shippingAddress]);
    $orderId = (int) $pdo->lastInsertId();

    $insertItemStmt  = $pdo->prepare("INSERT INTO orders_item (Order_ID, Product_ID, Quantity, Unit_Price, Subtotal) VALUES (?, ?, ?, ?, ?)");
    $deductStockStmt = $pdo->prepare("
        UPDATE products
        SET Stock = Stock - ?,
            Availability = CASE WHEN (Stock - ?) <= 0 THEN 'Out of Stock' ELSE 'Available' END
        WHERE Product_ID = ?
    ");

    foreach ($validatedLines as $line) {
        $insertItemStmt->execute([$orderId, $line['product_id'], $line['quantity'], $line['unit_price'], $line['subtotal']]);
        $deductStockStmt->execute([$line['quantity'], $line['quantity'], $line['product_id']]);
    }

    $histStmt = $pdo->prepare("INSERT INTO order_status_history (Order_ID, Old_Status, New_Status, Changed_By) VALUES (?, NULL, 'Pending Payment', ?)");
    $histStmt->execute([$orderId, $userId]);

    $clearCartStmt = $pdo->prepare("DELETE FROM carts_item WHERE Carts_ID = ?");
    $clearCartStmt->execute([$cartId]);

    $pdo->commit();

    header("Location: dummy_payment.php?order_id=" . $orderId);
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Checkout error: ' . $e->getMessage());
    $_SESSION['checkout_error'] = 'Checkout failed. Please verify your cart and try again.';
    header('Location: checkout.php');
    exit;
}
