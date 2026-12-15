<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';

$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}

$categoryRaw = $_GET['category'] ?? '';
$categoryId = ($categoryRaw !== '' && ctype_digit((string)$categoryRaw)) ? (int)$categoryRaw : 0;

$minPriceRaw = trim((string)($_GET['min_price'] ?? ''));
$maxPriceRaw = trim((string)($_GET['max_price'] ?? ''));

$minPrice = ($minPriceRaw !== '' && is_numeric($minPriceRaw) && (float)$minPriceRaw >= 0)
    ? (float)$minPriceRaw
    : null;
$maxPrice = ($maxPriceRaw !== '' && is_numeric($maxPriceRaw) && (float)$maxPriceRaw >= 0)
    ? (float)$maxPriceRaw
    : null;

$validationError = null;
if ($minPriceRaw !== '' && $minPrice === null) {
    $validationError = 'Minimum price must be a valid non-negative number.';
} elseif ($maxPriceRaw !== '' && $maxPrice === null) {
    $validationError = 'Maximum price must be a valid non-negative number.';
} elseif ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
    $validationError = 'Minimum price cannot be higher than maximum price.';
}

$sort = (string)($_GET['sort'] ?? 'newest');
$orderByMap = [
    'newest'     => 'p.Product_ID DESC',
    'price_asc'  => 'p.Price ASC, p.Product_ID ASC',
    'price_desc' => 'p.Price DESC, p.Product_ID ASC',
    'name_asc'   => 'p.Product_Name ASC, p.Product_ID ASC',
    'name_desc'  => 'p.Product_Name DESC, p.Product_ID ASC',
];
$orderBy = $orderByMap[$sort] ?? $orderByMap['newest'];

$page = (isset($_GET['page']) && ctype_digit((string)$_GET['page']) && (int)$_GET['page'] > 0)
    ? (int)$_GET['page']
    : 1;
$perPage = 8;

if ($validationError !== null) {
    echo json_encode([
        'ok' => false,
        'error' => $validationError,
        'html' => '<div class="alert alert-danger">' . htmlspecialchars($validationError, ENT_QUOTES, 'UTF-8') . '</div>',
        'pagination_html' => '',
        'total' => 0,
        'page' => 1,
        'total_pages' => 0,
    ]);
    exit;
}

try {
    $where = ['1=1'];
    $params = [];

    if ($q !== '') {
        $where[] = '(p.Product_Name LIKE :q_name OR p.Description LIKE :q_desc)';
        $likeVal = '%' . $q . '%';
        $params[':q_name'] = $likeVal;
        $params[':q_desc'] = $likeVal;
    }

    if ($categoryId > 0) {
        $where[] = 'p.Category_ID = :category_id';
        $params[':category_id'] = $categoryId;
    }

    if ($minPrice !== null) {
        $where[] = 'p.Price >= :min_price';
        $params[':min_price'] = $minPrice;
    }

    if ($maxPrice !== null) {
        $where[] = 'p.Price <= :max_price';
        $params[':max_price'] = $maxPrice;
    }

    $whereSql = implode(' AND ', $where);

    $countSql = "SELECT COUNT(*) FROM products p WHERE $whereSql";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT p.Product_ID, p.Product_Name, p.Description, p.Price, p.Stock, p.Image, p.Availability,
               c.Category_Name
        FROM products p
        LEFT JOIN categories c ON p.Category_ID = c.Category_ID
        WHERE $whereSql
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_start();
    if (empty($products)) {
        echo '<div class="alert alert-warning">No products matched your search or filter criteria.</div>';
    } else {
        echo '<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">';
        foreach ($products as $p) {
            $stock = (int)$p['Stock'];
            $availText = strtolower(trim((string)($p['Availability'] ?? '')));
            $available = ($stock > 0) && ($availText !== 'unavailable');
            $imgSrc = !empty($p['Image']) ? $p['Image'] : 'assets/images/placeholder.png';
            $descShort = mb_strimwidth(strip_tags((string)($p['Description'] ?? '')), 0, 85, '...');
            ?>
            <div class="col">
                <div class="card h-100 product-card border-0 shadow-sm">
                    <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($p['Product_Name'], ENT_QUOTES, 'UTF-8') ?>"
                         class="card-img-top product-img-box">
                    <div class="card-body d-flex flex-column">
                        <small class="text-muted mb-1">
                            <?= htmlspecialchars($p['Category_Name'] ?? 'Handicraft', ENT_QUOTES, 'UTF-8') ?>
                        </small>
                        <h3 class="h6 card-title fw-bold mb-1">
                            <?= htmlspecialchars($p['Product_Name'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <p class="small text-muted mb-3">
                            <?= htmlspecialchars($descShort, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold">RM <?= number_format((float)$p['Price'], 2) ?></span>
                                <?php if ($available): ?>
                                    <span class="badge text-bg-success">Stock: <?= $stock ?></span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Unavailable</span>
                                <?php endif; ?>
                            </div>
                            <a href="product.php?id=<?= (int)$p['Product_ID'] ?>"
                               class="btn <?= $available ? 'btn-sarawak' : 'btn-outline-secondary' ?> btn-sm w-100">
                                <?= $available ? 'View Details' : 'Unavailable (View Details)' ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        }
        echo '</div>';
    }
    $cardsHtml = ob_get_clean();

    ob_start();
    if ($total > 0 && $totalPages > 1) {
        echo '<nav aria-label="Catalogue pagination"><ul class="pagination justify-content-center mb-0">';
        $prevDisabled = $page <= 1 ? ' disabled' : '';
        echo '<li class="page-item' . $prevDisabled . '"><a class="page-link page-btn" href="#" data-page="' . max(1, $page - 1) . '">&laquo;</a></li>';
        for ($i = 1; $i <= $totalPages; $i++) {
            $active = $i === $page ? ' active' : '';
            echo '<li class="page-item' . $active . '"><a class="page-link page-btn" href="#" data-page="' . $i . '">' . $i . '</a></li>';
        }
        $nextDisabled = $page >= $totalPages ? ' disabled' : '';
        echo '<li class="page-item' . $nextDisabled . '"><a class="page-link page-btn" href="#" data-page="' . min($totalPages, $page + 1) . '">&raquo;</a></li>';
        echo '</ul></nav>';
    }
    $paginationHtml = ob_get_clean();

    echo json_encode([
        'ok' => true,
        'error' => null,
        'html' => $cardsHtml,
        'pagination_html' => $paginationHtml,
        'total' => $total,
        'page' => $page,
        'total_pages' => $totalPages,
    ]);
} catch (Throwable $e) {
    error_log('Catalogue API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Unable to load products.',
        'html' => '<div class="alert alert-danger">Failed to load products from the server.</div>',
        'pagination_html' => '',
        'total' => 0,
    ]);
}