<?php
declare(strict_types=1);

function logAudit(PDO $pdo, int$adminUserId, string $action, string$description): void
{
    $stmt =$pdo->prepare(
        'INSERT INTO `audit_logs` (`User_ID`, `Action`, `Description`, `Created_At`)
         VALUES (:user_id, :action, :description, NOW())'
    );
    $stmt->execute([
        ':user_id'     => $adminUserId,
        ':action'      => $action,
        ':description' => $description,
    ]);
}

function resolveAvailability(int $stock, string$requestedAvailability): string
{
    // Products with zero stock must be shown as unavailable
    if ($stock <= 0) {
        return 'Unavailable';
    }
    return in_array($requestedAvailability, ['Available', 'Unavailable'], true)
        ? $requestedAvailability
        : 'Available';
}

function handleProductImageUpload(array $file): array
{
    // Optional upload when editing an existing product
    if (!isset($file['error']) \vert{}\vert{}$file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed.'];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] <= 0 || $file['size'] >$maxBytes) {
        return ['ok' => false, 'error' => 'Product image must be 2 MB or smaller.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);$mime  = $finfo->file($file['tmp_name']);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WebP images are allowed.'];
    }

    $uploadDir = __DIR__ . '/../assets/images/products';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Rename safely on the server
    $newName = 'craft_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];$dest    = $uploadDir . '/' .$newName;

    if (!move_uploaded_file($file['tmp_name'],$dest)) {
        return ['ok' => false, 'error' => 'Could not save uploaded image.'];
    }

    return ['ok' => true, 'filename' => $newName];
}