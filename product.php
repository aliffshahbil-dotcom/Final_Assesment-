<?php
require_once __DIR__ . '/config/database.php';

$idRaw = $_GET['id'] ?? '';
$productId = ctype_digit((string)$idRaw) ? (int)$idRaw : 0;

$product = null;
if ($productId > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.Product_ID, p.Product_Name, p.Description, p.Price, p.Stock, p.Image, p.Availability,
                   c.Category_ID, c.Category_Name
            FROM products p
            LEFT JOIN categories c ON p.Category_ID = c.Category_ID
            WHERE p.Product_ID = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        error_log('Product detail error: ' . $e->getMessage());
    }
}

$pageTitle = $product
    ? htmlspecialchars($product['Product_Name'], ENT_QUOTES, 'UTF-8') . ' — NadiSarawak'
    : 'Product Not Found — NadiSarawak';
$activePage = 'catalogue';

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="mb-3">
        <a href="catalogue.php" class="btn btn-outline-secondary btn-sm">&larr; Back to Catalogue</a>
    </div>

    <?php if (!$product): ?>
        <div class="alert alert-warning">
            Product not found.
        </div>
    <?php else: ?>
        <?php
        $stock = (int)$product['Stock'];
        $availText = strtolower(trim((string)($product['Availability'] ?? '')));
        $isAvailable = ($stock > 0) && ($availText !== 'unavailable');
        $maxOrderable = min($stock, 10);
        $imgSrc = !empty($product['Image']) ? $product['Image'] : 'assets/images/placeholder.png';
        ?>
        <div class="card border-0 shadow-sm p-3 p-md-4">
            <div class="row g-4 align-items-start">
                <div class="col-md-5">
                    <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($product['Product_Name'], ENT_QUOTES, 'UTF-8') ?>"
                         class="img-fluid rounded border w-100"
                         style="max-height: 380px; object-fit: cover;">
                </div>

                <div class="col-md-7">
                    <?php if (!empty($product['Category_Name'])): ?>
                        <a href="catalogue.php?category=<?= (int)$product['Category_ID'] ?>"
                           class="badge text-bg-light border text-dark text-decoration-none mb-2">
                            <?= htmlspecialchars($product['Category_Name'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endif; ?>

                    <h1 class="h3 fw-bold mb-2">
                        <?= htmlspecialchars($product['Product_Name'], ENT_QUOTES, 'UTF-8') ?>
                    </h1>

                    <div class="fs-4 fw-bold mb-3">
                        RM <?= number_format((float)$product['Price'], 2) ?>
                    </div>

                    <div class="mb-3">
                        <?php if ($isAvailable): ?>
                            <span class="badge text-bg-success fs-6">Available</span>
                            <span class="ms-2 text-muted small">Available stock: <strong><?= $stock ?></strong></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary fs-6">Unavailable</span>
                            <span class="ms-2 text-danger small fw-semibold">Out of stock or unavailable for purchase.</span>
                        <?php endif; ?>
                    </div>

                    <p class="text-secondary mb-4" style="white-space: pre-line;">
                        <?= htmlspecialchars((string)($product['Description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <?php if ($isAvailable): ?>
                        <?php
                        $productFlash = $_SESSION['cart_flash'] ?? null;
                        unset($_SESSION['cart_flash']);
                        ?>
                        <form id="addToCartForm"
                              action="cart_action.php"
                              method="post"
                              class="row g-2 align-items-end"
                              data-stock="<?= $stock ?>"
                              data-max-orderable="<?= $maxOrderable ?>"
                              novalidate>
                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int)$product['Product_ID'] ?>">

                            <div class="col-4 col-sm-3">
                                <label for="qtyInput" class="form-label small fw-semibold">Quantity</label>
                                <input type="number" id="qtyInput" name="quantity"
                                       class="form-control" min="1" max="<?= $maxOrderable ?>" step="1" value="1" required>
                            </div>
                            <div class="col-8 col-sm-5">
                                <button type="submit" class="btn btn-sarawak w-100">
                                    Add to Cart
                                </button>
                            </div>
                        </form>
                        <?php if (is_array($productFlash) && !empty($productFlash['text'])): ?>
                            <?php
                            $pfType = in_array($productFlash['type'] ?? '', ['success', 'danger', 'warning', 'info'], true)
                                ? $productFlash['type']
                                : 'info';
                            ?>
                            <div id="addToCartFeedback" class="alert alert-<?= htmlspecialchars($pfType, ENT_QUOTES, 'UTF-8') ?> mt-3 mb-0 py-2 px-3 small">
                                <?= htmlspecialchars((string)$productFlash['text'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php else: ?>
                            <div id="addToCartFeedback" class="d-none"></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary" disabled>
                            Unavailable
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="assets/js/cart.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>