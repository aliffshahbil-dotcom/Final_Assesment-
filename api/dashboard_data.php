<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Server-side admin check (hiding a button is not access control)
if (empty($_SESSION['User_ID']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Forbidden']);
    exit;
}

function validDate(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

$allStatuses = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];
$from   = trim((string)($_GET['from'] ?? ''));
$to     = trim((string)($_GET['to'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

if ($from === '') $from = '2000-01-01';
if ($to === '')   $to = date('Y-m-d');

if (!validDate($from) || !validDate($to) || $from > $to) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Invalid date range.']);
    exit;
}
if ($status !== '' && !in_array($status, $allStatuses, true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Invalid order status.']);
    exit;
}

$toPlus1 = (new DateTime($to))->modify('+1 day')->format('Y-m-d');

// Sales statuses: the selected one, or the default "counted as sales" set
$salesStatuses = $status !== '' ? [$status] : ['Confirmed', 'Processing', 'Completed'];
$ph = [];
$params = [':from' => $from, ':to' => $toPlus1];
foreach ($salesStatuses as $i => $s) {
    $ph[] = ':s' . $i;
    $params[':s' . $i] = $s;
}
$inClause = implode(',', $ph);

try {
    // Summary cards
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(Total_Amount), 0) AS total_sales, COUNT(*) AS transactions
        FROM orders
        WHERE Order_Status IN ($inClause)
          AND Order_Date >= :from AND Order_Date < :to
    ");
    $stmt->execute($params);
    $cards = $stmt->fetch(PDO::FETCH_ASSOC);

    $cards['members']   = (int)$pdo->query("SELECT COUNT(*) FROM `user` WHERE Role = 'member'")->fetchColumn();
    $cards['products']  = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $cards['low_stock'] = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE Stock <= 5")->fetchColumn();

    // Chart 1: sales by category
    $stmt = $pdo->prepare("
        SELECT c.Category_Name AS label, SUM(oi.Subtotal) AS value
        FROM orders_item oi
        JOIN orders o     ON o.Order_ID = oi.Order_ID
        JOIN products p   ON p.Product_ID = oi.Product_ID
        JOIN categories c ON c.Category_ID = p.Category_ID
        WHERE o.Order_Status IN ($inClause)
          AND o.Order_Date >= :from AND o.Order_Date < :to
        GROUP BY c.Category_ID, c.Category_Name
        ORDER BY value DESC
    ");
    $stmt->execute($params);
    $byCategory = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Chart 2: sales over time
    $stmt = $pdo->prepare("
        SELECT DATE(Order_Date) AS label, SUM(Total_Amount) AS value
        FROM orders
        WHERE Order_Status IN ($inClause)
          AND Order_Date >= :from AND Order_Date < :to
        GROUP BY DATE(Order_Date)
        ORDER BY label
    ");
    $stmt->execute($params);
    $overTime = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Chart 3: orders by status (date filter only, so all statuses show)
    $stmt = $pdo->prepare("
        SELECT Order_Status AS label, COUNT(*) AS value
        FROM orders
        WHERE Order_Date >= :from AND Order_Date < :to
        GROUP BY Order_Status
    ");
    $stmt->execute([':from' => $from, ':to' => $toPlus1]);
    $byStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok'          => true,
        'cards'       => $cards,
        'by_category' => $byCategory,
        'over_time'   => $overTime,
        'by_status'   => $byStatus,
    ]);
} catch (Throwable $e) {
    error_log('Dashboard data error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to load dashboard data.']);
}
