
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Check whether the member is logged in
if (!isset($_SESSION["User_ID"])) {
    header("Location: login.php");
    exit;
}

$orders = [];

try {

    // Retrieve only orders belonging to the logged-in member
    $stmt = $pdo->prepare(
        "SELECT
            o.Order_ID,
            o.Order_Date,
            o.Total_Amount,
            o.Order_Status,
            o.Delivery_Address,
            COUNT(oi.Order_Item_ID) AS Total_Items
         FROM orders o
         LEFT JOIN orders_item oi
            ON o.Order_ID = oi.Order_ID
         WHERE o.User_ID = :user_id
         GROUP BY
            o.Order_ID,
            o.Order_Date,
            o.Total_Amount,
            o.Order_Status,
            o.Delivery_Address
         ORDER BY o.Order_Date DESC"
    );

    $stmt->execute([
        ":user_id" => $_SESSION["User_ID"]
    ]);

    $orders = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log($e->getMessage());
    die("Unable to retrieve your order history. Please try again later.");

}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order History | Nadi Sarawak</title>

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

            <h1>My Order History</h1>

            <p>
                View your previous purchases and check your order status.
            </p>

        </div>

        <?php if (empty($orders)): ?>

            <div class="empty-orders">

                <h2>No Orders Yet</h2>

                <p>
                    You have not placed any orders yet.
                    Your purchases will appear here.
                </p>

            </div>

        <?php else: ?>

            <div class="order-list">

                <?php foreach ($orders as $order): ?>

                    <div class="order-card">

                        <div class="order-header">

                            <div>

                                <p class="order-label">ORDER NUMBER</p>

                                <h2>
                                    #<?= htmlspecialchars($order["Order_ID"]) ?>
                                </h2>

                            </div>

                            <span class="order-status">

                                <?= htmlspecialchars(
                                    $order["Order_Status"] ?? "Pending"
                                ) ?>

                            </span>

                        </div>

                        <div class="order-information">

                            <div>

                                <label>Order Date</label>

                                <p>
                                    <?= htmlspecialchars(
                                        date(
                                            "d M Y, h:i A",
                                            strtotime($order["Order_Date"])
                                        )
                                    ) ?>
                                </p>

                            </div>

                            <div>

                                <label>Total Items</label>

                                <p>
                                    <?= htmlspecialchars($order["Total_Items"]) ?>
                                </p>

                            </div>

                            <div>

                                <label>Total Amount</label>

                                <p class="order-amount">
                                    RM <?= number_format(
                                        (float) $order["Total_Amount"],
                                        2
                                    ) ?>
                                </p>

                            </div>

                        </div>

                        <div class="order-address">

                            <label>Delivery Address</label>

                            <p>
                                <?= htmlspecialchars(
                                    $order["Delivery_Address"] ?? "Not provided"
                                ) ?>
                            </p>

                        </div>
   <!-- VIEW ORDER DETAILS -->

                        <a
                            href="order_details.php?id=<?= (int) $order['Order_ID'] ?>"
                            class="view-order-link"
                        >
                            VIEW ORDER DETAILS
                        </a>
                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <p class="login-link">
            <a href="profile.php">Back to My Profile</a>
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
