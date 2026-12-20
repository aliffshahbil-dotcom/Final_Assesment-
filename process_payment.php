<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/order_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

if (empty($_SESSION['User_ID'])) {
    header('Location: member2/login.php');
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

$userId        = (int) $_SESSION['User_ID'];
$orderId       = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$outcome       = $_POST['outcome'] ?? '';
$paymentMethod = trim($_POST['payment_method'] ?? 'FPX Online Banking');

$allowedMethods = ['FPX Online Banking', 'Credit / Debit Card', 'S Pay Global / eWallet'];
if (!$orderId || !in_array($outcome, ['success', 'failed'], true) || !in_array($paymentMethod, $allowedMethods, true)) {
    die('Invalid payment request.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT o.Order_ID, o.Total_Amount, o.Order_Status, u.Email, u.Full_name
        FROM orders o
        JOIN user u ON o.User_ID = u.User_ID
        WHERE o.Order_ID = ? AND o.User_ID = ?
        FOR UPDATE
    ");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();

    if (!$order || $order['Order_Status'] !== 'Pending Payment') {
        throw new RuntimeException('Order is not eligible for payment.');
    }

    $txnRef = 'TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    if ($outcome === 'success') {
        updateOrderStatus($pdo, $orderId, 'Confirmed', $userId, 'member');

        $payStmt = $pdo->prepare("
            INSERT INTO payments (Order_ID, Transaction_Ref, Payment_Method, Amount, Payment_Status)
            VALUES (?, ?, ?, ?, 'Success')
        ");
        $payStmt->execute([$orderId, $txnRef, $paymentMethod, $order['Total_Amount']]);
    } else {
        // Restores deducted product stock automatically via updateOrderStatus()
        updateOrderStatus($pdo, $orderId, 'Failed', $userId, 'member');

        $payStmt = $pdo->prepare("
            INSERT INTO payments (Order_ID, Transaction_Ref, Payment_Method, Amount, Payment_Status)
            VALUES (?, ?, ?, ?, 'Failed')
        ");
        $payStmt->execute([$orderId, $txnRef, $paymentMethod, $order['Total_Amount']]);
    }

    $pdo->commit();

    // Send email confirmation AFTER commit so SMTP issues never roll back a paid order
    if ($outcome === 'success' && file_exists(__DIR__ . '/includes/mailer.php')) {
        require_once __DIR__ . '/includes/mailer.php';
        sendOrderConfirmationEmail($pdo, $orderId, $order['Email'], $order['Full_name'], $txnRef);
    }

    header("Location: receipt.php?order_id=" . $orderId);
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Payment error: ' . $e->getMessage());
    $_SESSION['checkout_error'] = 'Payment processing failed. Please try again.';
    header('Location: checkout.php');
    exit;
}
