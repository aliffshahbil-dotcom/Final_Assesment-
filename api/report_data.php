<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Server-side admin check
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

// Whitelist for sorting (never put user input directly into ORDER BY)
$sortColumns = [
    'order_id' => 'o.Order_ID',
    'date'     => 'o.Order_Date',
    'customer' => 'u.Full_name',
    'total'    => 'o.Total_Amount',
    'status'   => 'o.Order_Status',
];

$from   = trim((string)($_GET['from'] ?? ''));
$to     = trim((string)($_GET['to'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$q      = trim((string)($_GET['q'] ?? ''));
$sort   = (string)($_GET['sort'] ?? 'date');
$dir    = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
$page   = (isset($_GET['page']) && ctype_digit((string)$_GET['page']) && (int)$_GET['page'] > 0)
    ? (int)$_GET['page'] : 1;
$perPage = 10;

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
if (mb_strlen($q) > 100) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Search keyword is too long.']);
    exit;
}
if (!isset($sortColumns[$sort])) {
    $sort = 'date';
}
$orderBy = $sortColumns[$sort] . ' ' . $dir . ', o.Order_ID DESC';

$toPlus1 = (new DateTime($to))->modify('+1 day')->format('Y-m-d');

// Build WHERE clause with prepared-statement parameters
$where  = 'o.Order_Date >= :from AND o.Order_Date < :to';
$params = [':from' => $from, ':to' => $toPlus1];

if ($status !== '') {
    $where .= ' AND o.Order_Status = :status';
    $params[':status'] = $status;
}
if ($q !== '') {
    $where .= ' AND (u.Full_name LIKE :q1 OR CAST(o.Order_ID AS CHAR) = :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = $q;
}

try {
    // Totals and averages for the filtered rows
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS total_rows,
               COALESCE(SUM(o.Total_Amount), 0) AS total_amount,
               COALESCE(AVG(o.Total_Amount), 0) AS avg_amount
        FROM orders o
        JOIN `user` u ON u.User_ID = o.User_ID
        WHERE $where
    ");
    $stmt->execute($params);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalRows  = (int)$summary['total_rows'];
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;

    // One page of rows
    $stmt = $pdo->prepare("
        SELECT o.Order_ID, o.Order_Date, o.Order_Status, o.Total_Amount,
               u.Full_name,
               (SELECT COALESCE(SUM(oi.Quantity), 0)
                  FROM orders_item oi WHERE oi.Order_ID = o.Order_ID) AS items,
               (SELECT p.Payment_Method FROM payments p
                  WHERE p.Order_ID = o.Order_ID
                  ORDER BY p.Payment_ID DESC LIMIT 1) AS payment_method
        FROM orders o
        JOIN `user` u ON u.User_ID = o.User_ID
        WHERE $where
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok'          => true,
        'rows'        => $rows,
        'page'        => $page,
        'total_pages' => $totalPages,
        'summary'     => [
            'total_rows'   => $totalRows,
            'total_amount' => (float)$summary['total_amount'],
            'avg_amount'   => (float)$summary['avg_amount'],
        ],
    ]);
} catch (Throwable $e) {
    error_log('Report data error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to load the report. Please try again later.']);
}
