<?php
function updateOrderStatus(PDO $pdo, int $orderId, string $newStatus, int $actorId, string $actorRole): void
{
    $allowedTransitions = [
        'Pending Payment' => ['Confirmed', 'Failed', 'Cancelled'],
        'Confirmed'       => ['Processing', 'Cancelled'],
        'Processing'      => ['Completed'],
        'Completed'       => [],
        'Cancelled'       => [],
        'Failed'          => [],
    ];

    $startedTransaction = !$pdo->inTransaction();
    if ($startedTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare("SELECT Order_Status FROM orders WHERE Order_ID = ? FOR UPDATE");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new RuntimeException("Order #{$orderId} not found.");
        }

        $oldStatus = $order['Order_Status'];
        if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
            throw new RuntimeException("Invalid status transition from {$oldStatus} to {$newStatus}.");
        }

        // Restore stock if moving to Cancelled or Failed
        if (in_array($newStatus, ['Cancelled', 'Failed'], true)) {
            $itemsStmt = $pdo->prepare("SELECT Product_ID, Quantity FROM orders_item WHERE Order_ID = ?");
            $itemsStmt->execute([$orderId]);
            $restoreStmt = $pdo->prepare("UPDATE products SET Stock = Stock + ? WHERE Product_ID = ?");

            foreach ($itemsStmt->fetchAll() as $item) {
                $restoreStmt->execute([$item['Quantity'], $item['Product_ID']]);
            }
        }

        $updateStmt = $pdo->prepare("UPDATE orders SET Order_Status = ? WHERE Order_ID = ?");
        $updateStmt->execute([$newStatus, $orderId]);

        $histStmt = $pdo->prepare(
            "INSERT INTO order_status_history (Order_ID, Old_Status, New_Status, Changed_By) VALUES (?, ?, ?, ?)"
        );
        $histStmt->execute([$orderId, $oldStatus, $newStatus, $actorId]);

        if ($actorRole === 'admin') {
            $auditStmt = $pdo->prepare(
                "INSERT INTO audit_logs (User_ID, Action, Description) VALUES (?, 'ORDER_STATUS_UPDATE', ?)"
            );
            $auditStmt->execute([$actorId, "Order #{$orderId}: {$oldStatus} -> {$newStatus}"]);
        }

        if ($startedTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($startedTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}