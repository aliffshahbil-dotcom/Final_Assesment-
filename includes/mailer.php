
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/Exception.php';
require_once __DIR__ . '/PHPMailer.php';
require_once __DIR__ . '/SMTP.php';
require_once __DIR__ . '/../config/mail_config.php';

/**
 * Create and configure a reusable PHPMailer instance.
 */
function createMailer(): PHPMailer
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;

    $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->SMTPDebug = 0;

    return $mail;
}

/**
 * Send an order confirmation email.
 */
function sendOrderConfirmationEmail(
    PDO $pdo,
    int $orderId,
    string $toEmail,
    string $toName,
    string $txnRef
): bool {

    // Skip email if SMTP credentials are not configured.
    if (empty(SMTP_USER) || empty(SMTP_PASS)) {
        error_log('Email skipped - SMTP not configured.');
        return false;
    }

    $stmt = $pdo->prepare("
        SELECT Subtotal, Delivery_Fee, Total_Amount,
               Delivery_Address, Order_Date
        FROM orders
        WHERE Order_ID = ?
    ");

    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        return false;
    }

    try {
        $mail = createMailer();

        $mail->addAddress($toEmail, $toName);

        $mail->Subject = "Order Confirmation #{$orderId} - Nadi Sarawak";

        $mail->Body = "
            <h3>Thank you for your order, "
            . htmlspecialchars($toName, ENT_QUOTES, 'UTF-8') . "!</h3>

            <p>Your payment has been confirmed.</p>

            <ul>
                <li><strong>Order ID:</strong> #{$orderId}</li>
                <li><strong>Transaction Ref:</strong> "
                . htmlspecialchars($txnRef, ENT_QUOTES, 'UTF-8') . "</li>

                <li><strong>Subtotal:</strong> RM "
                . number_format((float) $order['Subtotal'], 2) . "</li>

                <li><strong>Delivery Fee:</strong> RM "
                . number_format((float) $order['Delivery_Fee'], 2) . "</li>

                <li><strong>Total Paid:</strong> RM "
                . number_format((float) $order['Total_Amount'], 2) . "</li>

                <li><strong>Delivery Address:</strong> "
                . htmlspecialchars($order['Delivery_Address'], ENT_QUOTES, 'UTF-8') . "</li>
            </ul>

            <p>You can view or print your receipt anytime from your order history.</p>
        ";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("PHPMailer Error for Order #{$orderId}: " . $e->getMessage());
        return false;
    }
}
