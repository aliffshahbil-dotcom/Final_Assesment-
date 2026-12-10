
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Check login
if (!isset($_SESSION["User_ID"])) {
    header("Location: login.php");
    exit;
}

// Get order ID from URL
$order_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$order_id || $order_id < 1) {
    header("Location: order_history.php");
    exit;
}

try {

    // Retrieve order information
    $stmt = $pdo->prepare(
        "SELECT Order_ID, Order_Date, Total_Amount,
                Order_Status, Delivery_Address
         FROM orders
         WHERE Order_ID = :order_id
         AND User_ID = :user_id
         LIMIT 1"
    );

    $stmt->execute([
        ":order_id" => $order_id,
        ":user_id" => $_SESSION["User_ID"]
    ]);

    $order = $stmt->fetch();

    // Prevent access to another member's order
    if (!$order) {
        http_response_code(404);
        die("Order not found.");
    }

    // Retrieve purchased products
    $itemStmt = $pdo->prepare(
        "SELECT
            oi.Product_ID,
            p.Product_Name,
            oi.Quantity,
            oi.Unit_Price,
            oi.Subtotal
         FROM orders_item oi
         INNER JOIN products p
            ON oi.Product_ID = p.Product_ID
         WHERE oi.Order_ID = :order_id"
    );

    $itemStmt->execute([
        ":order_id" => $order_id
    ]);

    $items = $itemStmt->fetchAll();

    // Retrieve order status history
    $historyStmt = $pdo->prepare(
        "SELECT Old_Status, New_Status, Change_At
         FROM order_status_history
         WHERE Order_ID = :order_id
         ORDER BY Change_At ASC"
    );

    $historyStmt->execute([
        ":order_id" => $order_id
    ]);

    $history = $historyStmt->fetchAll();

} catch (PDOException $e) {

    error_log($e->getMessage());
    die("Unable to retrieve order details. Please try again later.");

}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Details | Nadi Sarawak</title>

    <link rel="stylesheet" href="assets/css/account.css">

</head>

<body>

<header class="site-header">

    <div class="logo-container">

        <p class="welcome-text">WELCOME TO:</p>

        <img
            src="assets/images/logo.png"
            alt="Nadi Sarawak Logo"
            class="site-logo"
        >

        <p class="site-tagline">
            Discover the Heritage of Sarawak
        </p>

    </div>

</header>

<main class="register-container">

    <section class="register-card">

        <div class="form-heading">

            <p class="small-heading">MEMBER ACCOUNT</p>

            <h1>Order Details</h1>

            <p>
                Order #<?= htmlspecialchars($order["Order_ID"]) ?>
            </p>

        </div>

        <!-- ORDER INFORMATION -->

        <div class="order-detail-section">

            <h2>Order Information</h2>

            <p>
                <strong>Order Date:</strong>
                <?= htmlspecialchars(date(
                    "d M Y, h:i A",
                    strtotime($order["Order_Date"])
                )) ?>
            </p>

            <p>
                <strong>Order Status:</strong>
                <?= htmlspecialchars($order["Order_Status"] ?? "Pending") ?>
            </p>

            <p>
                <strong>Delivery Address:</strong>
                <?= htmlspecialchars($order["Delivery_Address"] ?? "Not provided") ?>
            </p>

        </div>

        <!-- PURCHASED PRODUCTS -->

        <div class="order-detail-section">

            <h2>Purchased Products</h2>

            <?php if (empty($items)): ?>

                <p>No product information available.</p>

            <?php else: ?>

                <?php foreach ($items as $item): ?>

                    <div class="purchased-product">

                        <h3>
                            <?= htmlspecialchars($item["Product_Name"]) ?>
                        </h3>

                        <p>
                            Quantity:
                            <?= htmlspecialchars($item["Quantity"]) ?>
                        </p>

                        <p>
                            Unit Price:
                            RM <?= number_format(
                                (float) $item["Unit_Price"],
                                2
                            ) ?>
                        </p>

                        <p>
                            Subtotal:
                            RM <?= number_format(
                                (float) $item["Subtotal"],
                                2
                            ) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

            <div class="order-total">

                Total Amount:
                RM <?= number_format(
                    (float) $order["Total_Amount"],
                    2
                ) ?>

            </div>

        </div>

        <!-- ORDER STATUS HISTORY -->

        <div class="order-detail-section">

            <h2>Order Status History</h2>

            <?php if (empty($history)): ?>

                <p>
                    No status changes have been recorded yet.
                </p>

            <?php else: ?>

                <?php foreach ($history as $record): ?>

                    <div class="status-history-item">

                        <p>
                            <strong>
                                <?= htmlspecialchars(
                                    $record["New_Status"]
                                ) ?>
                            </strong>
                        </p>

                        <p>
                            Previous Status:
                            <?= htmlspecialchars(
                                $record["Old_Status"] ?? "Initial status"
                            ) ?>
                        </p>

                        <p>
                            Date:
                            <?= htmlspecialchars(date(
                                "d M Y, h:i A",
                                strtotime($record["Change_At"])
                            )) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <p class="login-link">

            <a href="order_history.php">
                Back to Order History
            </a>

        </p>

    </section>

</main>

<footer class="site-footer">

    <p>
        &copy; <?= date("Y") ?> Nadi Sarawak.
        Discover the Heritage of Sarawak.
    </p>

</footer>

</body>
</html>
