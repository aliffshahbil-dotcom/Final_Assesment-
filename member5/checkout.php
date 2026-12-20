<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['User_ID']) && empty($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'checkout.php';
    header('Location: ../member2/login.php?redirect=checkout.php');
    exit;
}

if (empty($_SESSION['User_ID']) && !empty($_SESSION['user_id'])) {
    $_SESSION['User_ID'] = (int) $_SESSION['user_id'];
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = (int) $_SESSION['User_ID'];

// Fetch member shipping details
$userStmt = $pdo->prepare("SELECT Full_name, Contact_Number, Delivery_Address, Postcode, City, State FROM user WHERE User_ID = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

if (!$user) {
    die("User account not found.");
}

// Fetch active cart items
$cartStmt = $pdo->prepare("
    SELECT ci.Product_ID, ci.Quantity, p.Product_Name, p.Price, p.Stock, p.Availability
    FROM carts c
    JOIN carts_item ci ON c.Carts_ID = ci.Carts_ID
    JOIN products p ON ci.Product_ID = p.Product_ID
    WHERE c.User_ID = ?
");
$cartStmt->execute([$userId]);
$items = $cartStmt->fetchAll();

if (empty($items)) {
    die("Your cart is empty. <a href='dev_session.php'>Reset test session</a>");
}

// Server-side calculation (Business Rule 5: RM10 delivery, free if subtotal >= RM200)
$subtotal = 0.00;
foreach ($items as $item) {
    $subtotal += round((float) $item['Price'] * (int) $item['Quantity'], 2);
}
$deliveryFee = ($subtotal >= 200.00) ? 0.00 : 10.00;
$grandTotal  = round($subtotal + $deliveryFee, 2);

$defaultAddress = trim($user['Delivery_Address'] ?? '');
if (!empty($user['Postcode']) && strpos($defaultAddress, $user['Postcode']) === false) {
    $parts = array_filter([
        $defaultAddress,
        $user['Postcode'] ?? '',
        $user['City'] ?? '',
        $user['State'] ?? '',
    ]);
    $defaultAddress = implode(', ', $parts);
}
$errorMsg = $_SESSION['checkout_error'] ?? null;
unset($_SESSION['checkout_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Nadi Sarawak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 760px;">
    <h2 class="mb-4">Order Checkout</h2>

    <?php if ($errorMsg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header fw-bold">Delivery Details</div>
        <div class="card-body">
            <p class="mb-1"><strong>Recipient:</strong> <?= htmlspecialchars($user['Full_name']) ?> (<?= htmlspecialchars($user['Contact_Number']) ?>)</p>
            <p class="mb-0"><strong>Address:</strong> <?= htmlspecialchars($defaultAddress) ?></p>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-bold">Order Summary</div>
        <div class="card-body">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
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
                        <td class="text-end"><?= number_format((float) $item['Price'], 2) ?></td>
                        <td class="text-end"><?= number_format((float) $item['Price'] * (int) $item['Quantity'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Merchandise Subtotal:</th>
                        <td class="text-end">RM <?= number_format($subtotal, 2) ?></td>
                    </tr>
                    <tr>
                        <th colspan="3" class="text-end">Delivery Fee <?= $deliveryFee == 0 ? '(Free >= RM 200)' : '' ?>:</th>
                        <td class="text-end">RM <?= number_format($deliveryFee, 2) ?></td>
                    </tr>
                    <tr class="table-dark">
                        <th colspan="3" class="text-end">Total Payable:</th>
                        <th class="text-end">RM <?= number_format($grandTotal, 2) ?></th>
                    </tr>
                </tfoot>
            </table>

            <form action="process_checkout.php" method="POST" class="text-end mt-3">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <button type="submit" class="btn btn-success btn-lg">Confirm Order & Proceed to Payment</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>