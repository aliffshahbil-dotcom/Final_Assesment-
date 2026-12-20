<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/order_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['User_ID'])) {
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

$userId  = (int) $_SESSION['User_ID'];
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId) {
    die('Invalid order ID.');
}

try {
    $stmt = $pdo->prepare("SELECT User_ID, Order_Status FROM orders WHERE Order_ID = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order || (int) $order['User_ID'] !== $userId) {
        http_response_code(403);
        die('Unauthorized order access.');
    }

    if (!in_array($order['Order_Status'], ['Pending Payment', 'Confirmed'], true)) {
        throw new RuntimeException("Orders in '{$order['Order_Status']}' status can no longer be cancelled.");
    }

    updateOrderStatus($pdo, $orderId, 'Cancelled', $userId, 'member');

    header("Location: receipt.php?order_id=" . $orderId);
    exit;
} catch (Throwable $e) {
    error_log('Cancel order error: ' . $e->getMessage());
    $_SESSION['order_error'] = 'Unable to cancel the order. Please try again.';
    header('Location: ../member2/order_history.php');
    exit;
}
