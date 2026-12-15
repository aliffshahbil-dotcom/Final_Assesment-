<?php
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Home — Nadi Sarawak';
$activePage = 'home';

$categories = [];
$featuredProducts = [];

try {
    $catStmt = $pdo->query("SELECT Category_ID, Category_Name, Description FROM categories ORDER BY Category_ID ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

    $prodStmt = $pdo->query("
        SELECT p.Product_ID, p.Product_Name, p.Price, p.Stock, p.Image, p.Availability,
               c.Category_Name
        FROM products p
        LEFT JOIN categories c ON p.Category_ID = c.Category_ID
        ORDER BY p.Product_ID DESC
        LIMIT 8
    ");
    $featuredProducts = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Homepage load error: ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <section class="p-4 p-md-5 mb-4 rounded-3 bg-white border shadow-sm">
        <div class="row align-items-center gy-3">
            <div class="col-lg-8">
                <span class="badge text-bg-warning mb-2">Authentic Sarawak Heritage</span>
                <h1 class="display-6 fw-bold mb-2">Discover Traditional Sarawakian Handicrafts</h1>
                <p class="text-muted mb-4">
                    Browse handwoven Pua Kumbu, beadwork, rattan products, wood carvings, and pottery crafted by local artisans.
                </p>
                <form action="catalogue.php" method="get" class="row g-2">
                    <div class="col-sm-8 col-md-9">
                        <input type="text" name="q" maxlength="100" class="form-control"
                               placeholder="Search products (e.g., Pua Kumbu, Rattan, Bead)...">
                    </div>
                    <div class="col-sm-4 col-md-3 d-grid">
                        <button type="submit" class="btn btn-sarawak">Search</button>
                    </div>
                </form>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="catalogue.php" class="btn btn-outline-dark">Browse Full Catalogue &rarr;</a>
            </div>
        </div>
    </section>

    <?php if (!empty($categories)): ?>
        <section class="mb-5">
            <h2 class="h5 fw-bold mb-3">Categories</h2>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($categories as $cat): ?>
                    <a href="catalogue.php?category=<?= (int)$cat['Category_ID'] ?>"
                       class="btn btn-outline-secondary rounded-pill px-3">
                        <?= htmlspecialchars($cat['Category_Name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">Newest Handicrafts</h2>
            <a href="catalogue.php?sort=newest" class="small text-decoration-none">View all &rarr;</a>
        </div>

        <?php if (empty($featuredProducts)): ?>
            <div class="alert alert-info">No products available right now.</div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
                <?php foreach ($featuredProducts as $p): ?>
                    <?php
                    $stock = (int)$p['Stock'];
                    $availText = strtolower(trim((string)($p['Availability'] ?? '')));
                    $isAvailable = ($stock > 0) && ($availText !== 'unavailable');
                    $imgSrc = !empty($p['Image']) ? $p['Image'] : 'assets/images/placeholder.png';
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
                                <h3 class="h6 card-title fw-bold">
                                    <?= htmlspecialchars($p['Product_Name'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <div class="mt-auto pt-2">
                                    <div class="fw-bold fs-6 mb-2">
                                        RM <?= number_format((float)$p['Price'], 2) ?>
                                    </div>
                                    <?php if ($isAvailable): ?>
                                        <span class="badge text-bg-success mb-2">Stock: <?= $stock ?></span>
                                        <a href="product.php?id=<?= (int)$p['Product_ID'] ?>"
                                           class="btn btn-sarawak btn-sm w-100">View Details</a>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary mb-2">Unavailable</span>
                                        <a href="product.php?id=<?= (int)$p['Product_ID'] ?>"
                                           class="btn btn-outline-secondary btn-sm w-100">Unavailable (Details)</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>