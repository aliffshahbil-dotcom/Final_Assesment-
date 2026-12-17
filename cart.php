<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart_functions.php';

cartStartSession();

$pageTitle = 'Shopping Cart — Nadi Sarawak';
$activePage = 'cart';

$loadError = null;
try {
    $cart = getCartSummary($pdo);
} catch (Throwable $e) {
    error_log('Cart load error: ' . $e->getMessage());
    $loadError = 'Unable to load your shopping cart right now. Please try again.';
    $cart = [
        'is_logged_in' => (getCurrentUserId() !== null),
        'items' => [],
        'item_lines' => 0,
        'total_units' => 0,
        'subtotal' => 0.00,
        'subtotal_formatted' => '0.00',
        'delivery_fee' => 0.00,
        'delivery_fee_formatted' => '0.00',
        'free_delivery_threshold' => CART_FREE_DELIVERY_MIN,
        'free_delivery_qualified' => false,
        'amount_to_free_delivery' => CART_FREE_DELIVERY_MIN,
        'amount_to_free_delivery_formatted' => number_format(CART_FREE_DELIVERY_MIN, 2),
        'grand_total' => 0.00,
        'grand_total_formatted' => '0.00',
        'has_issues' => false,
        'can_checkout' => false,
    ];
}

$flash = $_SESSION['cart_flash'] ?? null;
unset($_SESSION['cart_flash']);

require_once __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="assets/css/cart.css">

<div class="container" id="cartApp">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Your Shopping Cart</h1>
            <p class="text-muted small mb-0" id="cartHeaderSummary">
                <?php if ($cart['total_units'] === 0): ?>
                    Your cart is currently empty
                <?php else: ?>
                    <?= (int)$cart['total_units'] ?> item(s) across <?= (int)$cart['item_lines'] ?> product(s)
                <?php endif; ?>
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="catalogue.php" class="btn btn-outline-secondary btn-sm">&larr; Continue Shopping</a>
            <form action="cart_action.php" method="post" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="clear">
                <button type="submit" id="clearCartBtn"
                        class="btn btn-outline-danger btn-sm <?= empty($cart['items']) ? 'd-none' : '' ?>">
                    Clear Cart
                </button>
            </form>
        </div>
    </div>

    <?php if ($loadError !== null): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (is_array($flash) && !empty($flash['text'])): ?>
        <?php
        $flashType = in_array($flash['type'] ?? '', ['success', 'danger', 'warning', 'info'], true)
            ? $flash['type']
            : 'info';
        ?>
        <div id="cartAlert" class="alert alert-<?= htmlspecialchars($flashType, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show">
            <span><?= htmlspecialchars((string)$flash['text'], ENT_QUOTES, 'UTF-8') ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php else: ?>
        <div id="cartAlert" class="alert d-none"></div>
    <?php endif; ?>

    <div id="cartEmptyState" class="card border-0 shadow-sm text-center p-4 p-md-5 cart-empty-card <?= !empty($cart['items']) ? 'd-none' : '' ?>">
        <div class="mb-3">
            <span class="cart-empty-icon">&#128722;</span>
        </div>
        <h2 class="h5 fw-bold mb-2">Your shopping cart is empty</h2>
        <p class="text-muted small mb-4">
            Browse authentic Sarawakian Pua Kumbu, beadwork, rattan products, wood carvings, and pottery.
        </p>
        <div>
            <a href="catalogue.php" class="btn btn-sarawak px-4">Browse Catalogue</a>
        </div>
    </div>

    <div id="cartContent" class="row g-4 align-items-start <?= empty($cart['items']) ? 'd-none' : '' ?>">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Cart Items</span>
                    <span class="small text-muted">Max 10 units per product</span>
                </div>

                <div class="card-body p-0" id="cartItemsList">
                    <?php foreach ($cart['items'] as $item): ?>
                        <?php
                        $pid = (int)$item['product_id'];
                        $qty = (int)$item['quantity'];
                        $stock = (int)$item['stock'];
                        $maxOrd = (int)$item['max_orderable'];
                        $isAvail = (bool)$item['is_available'];
                        $hasIssue = !empty($item['issue']);
                        ?>
                        <div class="cart-item-row p-3 p-md-4 <?= $hasIssue ? 'has-issue' : '' ?>"
                             data-product-id="<?= $pid ?>"
                             data-stock="<?= $stock ?>"
                             data-max-orderable="<?= $maxOrd ?>">
                            <div class="d-flex flex-column flex-sm-row gap-3">
                                <a href="product.php?id=<?= $pid ?>" class="flex-shrink-0">
                                    <img src="<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>"
                                         class="cart-thumb"
                                         onerror="this.onerror=null;this.src='assets/images/logo.jpg';">
                                </a>

                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                        <div>
                                            <span class="badge text-bg-light border text-muted mb-1">
                                                <?= htmlspecialchars($item['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <h2 class="h6 fw-bold mb-1">
                                                <a href="product.php?id=<?= $pid ?>" class="text-decoration-none text-dark">
                                                    <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                            </h2>
                                        </div>

                                        <div class="text-sm-end">
                                            <div class="small text-muted">Subtotal</div>
                                            <div class="fw-bold fs-6 item-line-subtotal">
                                                RM <?= htmlspecialchars($item['line_subtotal_formatted'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                        <span class="small text-secondary">
                                            Unit Price: <strong class="item-unit-price">RM <?= htmlspecialchars($item['unit_price_formatted'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        </span>
                                        <span class="text-muted">&bull;</span>
                                        <?php if ($isAvail): ?>
                                            <span class="badge text-bg-light border text-dark item-stock-badge">
                                                In stock: <?= $stock ?> (Max <?= $maxOrd ?>)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge text-bg-danger item-stock-badge">Unavailable</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="alert alert-danger py-1 px-2 small mb-3 item-issue-msg <?= $hasIssue ? '' : 'd-none' ?>">
                                        <?= $hasIssue ? htmlspecialchars((string)$item['issue'], ENT_QUOTES, 'UTF-8') : '' ?>
                                    </div>

                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <form action="cart_action.php" method="post" class="cart-update-form d-flex flex-wrap align-items-center gap-2" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?= $pid ?>">

                                            <label for="qty-<?= $pid ?>" class="visually-hidden">Quantity</label>
                                            <div class="input-group input-group-sm cart-qty-control">
                                                <button type="button" class="btn btn-outline-secondary btn-qty-dec"
                                                        <?= (!$isAvail || $qty <= 1) ? 'disabled' : '' ?>>&minus;</button>
                                                <input type="text" inputmode="numeric" id="qty-<?= $pid ?>" name="quantity"
                                                       value="<?= $qty ?>" data-current-qty="<?= $qty ?>"
                                                       class="form-control cart-qty-input">
                                                <button type="button" class="btn btn-outline-secondary btn-qty-inc"
                                                        <?= (!$isAvail || $qty >= $maxOrd) ? 'disabled' : '' ?>>+</button>
                                            </div>
                                            <button type="submit" class="btn btn-outline-dark btn-sm">Update</button>
                                        </form>

                                        <form action="cart_action.php" method="post" class="cart-remove-form">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?= $pid ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm cart-summary-card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Order Summary</h2>

                    <?php $progressPct = min(100, max(0, ($cart['subtotal'] / CART_FREE_DELIVERY_MIN) * 100)); ?>
                    <div id="freeShippingBox" class="cart-free-shipping-box mb-3 <?= $cart['free_delivery_qualified'] ? 'is-free' : '' ?>">
                        <div id="freeShippingText" class="small mb-2">
                            <?php if ($cart['free_delivery_qualified']): ?>
                                <strong>Free Delivery Unlocked!</strong> Your order qualifies for free shipping.
                            <?php else: ?>
                                Add <strong>RM <?= htmlspecialchars($cart['amount_to_free_delivery_formatted'], ENT_QUOTES, 'UTF-8') ?></strong>
                                more for <strong>FREE delivery</strong> (RM 200.00 min).
                            <?php endif; ?>
                        </div>
                        <div class="cart-progress">
                            <div id="freeShippingProgress" class="cart-progress-bar h-100"
                                 style="width: <?= number_format($progressPct, 1, '.', '') ?>%;"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Items (<span id="summaryTotalUnits"><?= (int)$cart['total_units'] ?></span> units)</span>
                        <span class="fw-semibold" id="summarySubtotal">RM <?= htmlspecialchars($cart['subtotal_formatted'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="d-flex justify-content-between align-items-start mb-2 small">
                        <div>
                            <div class="text-muted">Delivery Fee</div>
                            <div class="text-secondary" style="font-size: 0.78rem;" id="summaryDeliveryNote">
                                <?= $cart['free_delivery_qualified'] ? 'Free delivery applied (Orders RM 200+)' : 'Standard RM 10.00 delivery fee' ?>
                            </div>
                        </div>
                        <span class="fw-semibold" id="summaryDelivery">
                            <?= $cart['free_delivery_qualified'] ? 'FREE (RM 0.00)' : ('RM ' . htmlspecialchars($cart['delivery_fee_formatted'], ENT_QUOTES, 'UTF-8')) ?>
                        </span>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold fs-6">Total Amount</span>
                        <span class="fw-bold fs-4" style="color: var(--sr-primary);" id="summaryTotal">
                            RM <?= htmlspecialchars($cart['grand_total_formatted'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div id="checkoutIssueNotice" class="alert alert-warning py-2 px-3 small mb-3 <?= $cart['has_issues'] ? '' : 'd-none' ?>">
                        Please resolve the stock or availability issues above before checking out.
                    </div>

                    <?php if (!$cart['is_logged_in']): ?>
                        <div class="cart-guest-note mb-3">
                            <strong>Guest Cart:</strong> Your items are saved in this session. Proceeding to checkout will take you to login and transfer your cart to your account.
                        </div>
                    <?php endif; ?>

                    <a href="<?= $cart['can_checkout'] ? 'cart_action.php?action=checkout' : '#' ?>"
                       id="proceedCheckoutBtn"
                       class="btn btn-sarawak btn-lg w-100 <?= $cart['can_checkout'] ? '' : 'disabled' ?>"
                       <?= $cart['can_checkout'] ? '' : 'aria-disabled="true"' ?>>
                        <?= $cart['is_logged_in'] ? 'Proceed to Checkout' : 'Login &amp; Proceed to Checkout' ?>
                    </a>

                    <p class="text-muted text-center mt-3 mb-0" style="font-size: 0.78rem;">
                        All prices and totals are calculated on the server.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/cart.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
