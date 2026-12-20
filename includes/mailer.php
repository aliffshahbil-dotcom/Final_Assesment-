<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/Exception.php';
require_once __DIR__ . '/PHPMailer.php';
require_once __DIR__ . '/SMTP.php';
require_once __DIR__ . '/../config/mail_config.php';

function sendOrderConfirmationEmail(PDO $pdo, int $orderId, string $toEmail, string $toName, string $txnRef): bool
{
    // Demo mode: skip email if SMTP credentials are not configured
    if (empty(SMTP_USER) || empty(SMTP_PASS)) {
        error_log('Email skipped — SMTP not configured (demo mode)');
        return false;
    }

    $stmt = $pdo->prepare("SELECT Subtotal, Delivery_Fee, Total_Amount, Delivery_Address, Order_Date FROM orders WHERE Order_ID = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = "Order Confirmation #{$orderId} - Nadi Sarawak";
        $mail->Body    = "
            <h3>Thank you for your order, " . htmlspecialchars($toName) . "!</h3>
            <p>Your payment has been confirmed.</p>
            <ul>
                <li><strong>Order ID:</strong> #{$orderId}</li>
                <li><strong>Transaction Ref:</strong> " . htmlspecialchars($txnRef) . "</li>
                <li><strong>Subtotal:</strong> RM " . number_format((float) $order['Subtotal'], 2) . "</li>
                <li><strong>Delivery Fee:</strong> RM " . number_format((float) $order['Delivery_Fee'], 2) . "</li>
                <li><strong>Total Paid:</strong> RM " . number_format((float) $order['Total_Amount'], 2) . "</li>
                <li><strong>Delivery Address:</strong> " . htmlspecialchars($order['Delivery_Address']) . "</li>
            </ul>
            <p>You can view or print your receipt anytime from your order history.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error for Order #{$orderId}: " . $mail->ErrorInfo);
        return false;
    }
}
