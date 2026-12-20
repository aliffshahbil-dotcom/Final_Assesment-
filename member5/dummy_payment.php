<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['User_ID'])) {
    header('Location: ../member2/login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId  = (int) $_SESSION['User_ID'];
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId) {
    die('Invalid order ID.');
}

$stmt = $pdo->prepare("SELECT Order_ID, Total_Amount, Order_Status FROM orders WHERE Order_ID = ? AND User_ID = ?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    die('Order not found.');
}

if ($order['Order_Status'] !== 'Pending Payment') {
    header("Location: receipt.php?order_id=" . $orderId);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dummy Payment Gateway - Nadi Sarawak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 560px;">
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">Simulated Payment Gateway</div>
        <div class="card-body">
            <p class="mb-1"><strong>Order Reference:</strong> #<?= (int) $order['Order_ID'] ?></p>
            <p class="fs-4 fw-bold text-success mb-4">Amount Due: RM <?= number_format((float) $order['Total_Amount'], 2) ?></p>

            <form action="process_payment.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['Order_ID'] ?>">

                <div class="mb-4">
                    <label for="payment_method" class="form-label fw-semibold">Select Payment Method</label>
                    <select name="payment_method" id="payment_method" class="form-select" required>
                        <option value="FPX Online Banking">FPX Online Banking</option>
                        <option value="Credit / Debit Card">Credit / Debit Card</option>
                        <option value="S Pay Global / eWallet">S Pay Global / eWallet</option>
                    </select>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" name="outcome" value="success" class="btn btn-success btn-lg">
                        Simulate Successful Payment
                    </button>
                    <button type="submit" name="outcome" value="failed" class="btn btn-outline-danger">
                        Simulate Failed Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>