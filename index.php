<?php
session_start();
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Nadi Sarawak — Sarawak Handicraft Store';
$activePage = 'home';

// Featured products — 4 produk terkini
$featured = [];
try {
    $stmt = $pdo->query("
        SELECT p.Product_ID, p.Product_Name, p.Price, p.Image, p.Stock, p.Availability,
               c.Category_Name
        FROM products p
        LEFT JOIN categories c ON p.Category_ID = c.Category_ID
        WHERE p.Availability = 'Available' AND p.Stock > 0
        ORDER BY p.Product_ID DESC
        LIMIT 4
    ");
    $featured = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Homepage featured load error: ' . $e->getMessage());
}

// Categories
$categories = [];
try {
    $stmt = $pdo->query("SELECT Category_ID, Category_Name FROM categories ORDER BY Category_Name ASC");
    $categories = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Homepage categories load error: ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO SECTION -->
<section class="py-5 mb-0" style="background: linear-gradient(135deg, #4A1E12 0%, #2E120A 100%); color: #fff; margin-top: -1.5rem;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h1 class="display-5 fw-bold mb-3">Discover the Heritage of Sarawak</h1>
                <p class="lead mb-4">
    In the longhouses of Sarawak, every thread tells a story. Pua Kumbu woven in shadow, glass beadwork strung by hand, rattan and timber carved through generations.Each piece carries the memory of the hands that made it. We bring these stories straight to your door.
  </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/catalogue.php" class="btn btn-light btn-lg fw-semibold">Begin your explore</a>
                    <a href="/member2/register.php" class="btn btn-outline-light btn-lg">Join the story</a>
                </div>
            </div>
            <div class="col-lg-5 text-center mt-4 mt-lg-0">
                <img src="/assets/images/logo.jpg"
                     alt="Nadi Sarawak"
                     class="img-fluid rounded"
                     style="max-height: 280px; border: 4px solid rgba(255,255,255,0.2);"
                     onerror="this.onerror=null;this.src='/assets/images/logo.jpg';">
            </div>
        </div>
    </div>
</section>

<!-- CATEGORIES SECTION -->
<?php if (!empty($categories)): ?>
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold">Shop by Category</h2>
            <p class="text-muted">Explore our traditional Sarawakian handicrafts</p>
        </div>
        <div class="row g-3 justify-content-center">
            <?php foreach ($categories as $cat): ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="/catalogue.php?category=<?= (int)$cat['Category_ID'] ?>"
                       class="btn btn-outline-secondary w-100 py-3 fw-semibold text-decoration-none">
                        <?= htmlspecialchars($cat['Category_Name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- FEATURED PRODUCTS SECTION -->
<?php if (!empty($featured)): ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">Featured Products</h2>
                <p class="text-muted mb-0">Latest additions to our collection</p>
            </div>
            <a href="/catalogue.php" class="btn btn-outline-secondary btn-sm">View All &rarr;</a>
        </div>
        <div class="row g-3">
            <?php foreach ($featured as $p): ?>
                <?php
                $imgFile = !empty($p['Image']) ? $p['Image'] : 'logo.jpg';
                $imgPath = '/assets/images/' . rawurlencode($imgFile);
                $pid = (int)$p['Product_ID'];
                ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card product-card h-100 border-0 shadow-sm">
                        <a href="/product.php?id=<?= $pid ?>">
                            <img src="<?= htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($p['Product_Name'], ENT_QUOTES, 'UTF-8') ?>"
                                 class="card-img-top product-img-box"
                                 onerror="this.onerror=null;this.src='/assets/images/logo.jpg';">
                        </a>
                        <div class="card-body d-flex flex-column">
                            <span class="badge text-bg-light border text-muted mb-2 align-self-start">
                                <?= htmlspecialchars($p['Category_Name'] ?? 'Handicraft', ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <h6 class="fw-bold"><?= htmlspecialchars($p['Product_Name'], ENT_QUOTES, 'UTF-8') ?></h6>
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <span class="fw-bold">RM <?= number_format((float)$p['Price'], 2) ?></span>
                                <a href="/product.php?id=<?= $pid ?>" class="btn btn-sarawak btn-sm">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- WHY SHOP WITH US SECTION -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold">Why Shop With Nadi Sarawak?</h2>
        </div>
        <div class="row g-4 text-center">
            <div class="col-md-3">
                <div class="p-3">
                    <h5 class="fw-bold">Authentic</h5>
                    <p class="text-muted small">Handcrafted by Sarawakian artisans using traditional techniques.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <h5 class="fw-bold">Secure Checkout</h5>
                    <p class="text-muted small">Safe payment with CSRF protection and encrypted sessions.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <h5 class="fw-bold">Fast Delivery</h5>
                    <p class="text-muted small">RM10 delivery, FREE for orders RM200 and above.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <h5 class="fw-bold">Email Confirmation</h5>
                    <p class="text-muted small">Order receipt and confirmation sent directly to your inbox.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
