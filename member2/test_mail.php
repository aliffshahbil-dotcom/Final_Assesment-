
<?php

require_once __DIR__ . '/../includes/mailer.php';

try {

    $mail = createMailer();

    // Replace with another email inbox you can access
    $mail->addAddress('jaydenaaric@gmail.com');

    $mail->Subject = 'Nadi Sarawak SMTP Test';

    $mail->Body = '
        <h2>Nadi Sarawak</h2>
        <p>Your Gmail SMTP configuration is working!</p>
        <p>This is a test email from your Nadi Sarawak website.</p>
    ';

    $mail->AltBody = 'Your Nadi Sarawak Gmail SMTP configuration is working!';

    $mail->send();

    echo 'Email sent successfully!';

} catch (Exception $e) {

    error_log('SMTP test failed: ' . $e->getMessage());

    echo 'Email could not be sent. Check your PHP error log.';
}

