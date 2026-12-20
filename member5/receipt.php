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
$role    = $_SESSION['role'] ?? 'member';
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId) {
    die('Invalid order ID.');
}

$orderStmt = $pdo->prepare("
    SELECT o.*, u.Full_name, u.Email, u.Contact_Number,
           p.Transaction_Ref, p.Payment_Method, p.Payment_Status, p.Payment_Date
    FROM orders o
    JOIN user u ON o.User_ID = u.User_ID
    LEFT JOIN payments p ON o.Order_ID = p.Order_ID
    WHERE o.Order_ID = ?
    ORDER BY p.Payment_ID DESC
    LIMIT 1
");
$orderStmt->execute([$orderId]);
$order = $orderStmt->fetch();

if (!$order || ($role !== 'admin' && (int) $order['User_ID'] !== $userId)) {
    http_response_code(403);
    die('Unauthorized access to receipt.');
}

$itemsStmt = $pdo->prepare("
    SELECT oi.Quantity, oi.Unit_Price, oi.Subtotal, pr.Product_Name
    FROM orders_item oi
    JOIN products pr ON oi.Product_ID = pr.Product_ID
    WHERE oi.Order_ID = ?
");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt #<?= (int) $order['Order_ID'] ?> - Nadi Sarawak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 760px;">
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">Nadi Sarawak — Official Receipt</span>
            <span class="badge <?= $order['Order_Status'] === 'Confirmed' ? 'bg-success' : 'bg-danger' ?>">
                <?= htmlspecialchars($order['Order_Status']) ?>
            </span>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-sm-6">
                    <p class="mb-1"><strong>Order ID:</strong> #<?= (int) $order['Order_ID'] ?></p>
                    <p class="mb-1"><strong>Order Date:</strong> <?= htmlspecialchars($order['Order_Date']) ?></p>
                    <p class="mb-0"><strong>Transaction Ref:</strong> <?= htmlspecialchars($order['Transaction_Ref'] ?? 'N/A') ?></p>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <p class="mb-1"><strong>Customer:</strong> <?= htmlspecialchars($order['Full_name']) ?></p>
                    <p class="mb-1"><strong>Payment Method:</strong> <?= htmlspecialchars($order['Payment_Method'] ?? 'N/A') ?></p>
                    <p class="mb-0"><strong>Payment Status:</strong> <?= htmlspecialchars($order['Payment_Status'] ?? 'Pending') ?></p>
                </div>
            </div>

            <p class="mb-4"><strong>Delivery Address:</strong> <?= htmlspecialchars($order['Delivery_Address']) ?></p>

            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Unit Price (RM)</th>
                        <th class="text-end">Subtotal (RM)</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['Product_Name']) ?></td>
                        <td class="text-center"><?= (int) $item['Quantity'] ?></td>
                        <td class="text-end"><?= number_format((float) $item['Unit_Price'], 2) ?></td>
                        <td class="text-end"><?= number_format((float) $item['Subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Subtotal:</th>
                        <td class="text-end">RM <?= number_format((float) $order['Subtotal'], 2) ?></td>
                    </tr>
                    <tr>
                        <th colspan="3" class="text-end">Delivery Fee:</th>
                        <td class="text-end">RM <?= number_format((float) $order['Delivery_Fee'], 2) ?></td>
                    </tr>
                    <tr class="table-dark">
                        <th colspan="3" class="text-end">Total Paid:</th>
                        <th class="text-end">RM <?= number_format((float) $order['Total_Amount'], 2) ?></th>
                    </tr>
                </tfoot>
            </table>

            <div class="d-flex justify-content-between align-items-center mt-4 d-print-none">
                <a href="../member2/order_history.php" class="btn btn-outline-secondary">Back to Order History</a>
                <div class="d-flex gap-2">
                    <?php if (in_array($order['Order_Status'], ['Pending Payment', 'Confirmed'], true)): ?>
                        <form action="cancel_order.php" method="POST" onsubmit="return confirm('Cancel this order and restore stock?');" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                            <input type="hidden" name="order_id" value="<?= (int) $order['Order_ID'] ?>">
                            <button type="submit" class="btn btn-outline-danger">Cancel Order</button>
                        </form>
                    <?php endif; ?>
                    <button onclick="window.print()" class="btn btn-primary">Print Receipt</button>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>