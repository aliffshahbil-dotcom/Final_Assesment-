<?php
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Product Catalogue — Nadi Sarawak';
$activePage = 'catalogue';

$categories = [];
try {
    $stmt = $pdo->query("SELECT Category_ID, Category_Name FROM categories ORDER BY Category_ID ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Category load error: ' . $e->getMessage());
}

$initQ = (string)($_GET['q'] ?? '');
$initCat = (string)($_GET['category'] ?? '');
$initMin = (string)($_GET['min_price'] ?? '');
$initMax = (string)($_GET['max_price'] ?? '');
$initSort = (string)($_GET['sort'] ?? 'newest');
$initPage = (isset($_GET['page']) && ctype_digit((string)$_GET['page']) && (int)$_GET['page'] > 0)
    ? (int)$_GET['page']
    : 1;

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Sarawakian Handicraft Catalogue</h1>
            <p class="text-muted small mb-0" id="resultSummary">Loading products...</p>
        </div>
    </div>

    <div class="row g-4">
        <aside class="col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <h2 class="h6 fw-bold mb-3">Search &amp; Filters</h2>
                <form id="filterForm" method="get" action="catalogue.php">
                    <div class="mb-3">
                        <label for="searchInput" class="form-label small fw-semibold">Keyword</label>
                        <input type="text" id="searchInput" name="q" maxlength="100"
                               class="form-control form-control-sm"
                               placeholder="Product name or description"
                               value="<?= htmlspecialchars($initQ, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="categorySelect" class="form-label small fw-semibold">Category</label>
                        <select id="categorySelect" name="category" class="form-select form-select-sm">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['Category_ID'] ?>"
                                    <?= $initCat === (string)$cat['Category_ID'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['Category_Name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Price Range (RM)</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" step="0.01" min="0" max="99999.99"
                                       id="minPrice" name="min_price"
                                       class="form-control form-control-sm" placeholder="Min"
                                       value="<?= htmlspecialchars($initMin, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-6">
                                <input type="number" step="0.01" min="0" max="99999.99"
                                       id="maxPrice" name="max_price"
                                       class="form-control form-control-sm" placeholder="Max"
                                       value="<?= htmlspecialchars($initMax, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="sortSelect" class="form-label small fw-semibold">Sort By</label>
                        <select id="sortSelect" name="sort" class="form-select form-select-sm">
                            <option value="newest" <?= $initSort === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="price_asc" <?= $initSort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= $initSort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="name_asc" <?= $initSort === 'name_asc' ? 'selected' : '' ?>>Name: A - Z</option>
                            <option value="name_desc" <?= $initSort === 'name_desc' ? 'selected' : '' ?>>Name: Z - A</option>
                        </select>
                    </div>

                    <div id="clientValidationMsg" class="alert alert-danger py-2 px-2 small d-none"></div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-sarawak btn-sm">Apply Filters</button>
                        <button type="button" id="resetFiltersBtn" class="btn btn-outline-secondary btn-sm">Reset</button>
                    </div>
                </form>
            </div>
        </aside>

        <div class="col-lg-9">
            <div id="catalogueContainer">
                <div class="text-center py-5 text-muted">Loading products...</div>
            </div>
            <div id="paginationContainer" class="mt-4"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('filterForm');
    const searchInput = document.getElementById('searchInput');
    const categorySelect = document.getElementById('categorySelect');
    const minPriceInput = document.getElementById('minPrice');
    const maxPriceInput = document.getElementById('maxPrice');
    const sortSelect = document.getElementById('sortSelect');
    const resetBtn = document.getElementById('resetFiltersBtn');
    const validationBox = document.getElementById('clientValidationMsg');
    const container = document.getElementById('catalogueContainer');
    const paginationContainer = document.getElementById('paginationContainer');
    const summary = document.getElementById('resultSummary');

    let currentPage = <?= (int)$initPage ?>;
    let debounceTimer = null;

    function validatePriceRange() {
        const minVal = minPriceInput.value.trim();
        const maxVal = maxPriceInput.value.trim();

        if (minVal !== '' && Number(minVal) < 0) {
            return 'Minimum price cannot be negative.';
        }
        if (maxVal !== '' && Number(maxVal) < 0) {
            return 'Maximum price cannot be negative.';
        }
        if (minVal !== '' && maxVal !== '' && Number(minVal) > Number(maxVal)) {
            return 'Minimum price cannot be higher than maximum price.';
        }
        return null;
    }

    function showValidationError(msg) {
        if (msg) {
            validationBox.textContent = msg;
            validationBox.classList.remove('d-none');
        } else {
            validationBox.textContent = '';
            validationBox.classList.add('d-none');
        }
    }

    async function loadProducts(page = 1, updateUrl = true) {
        currentPage = page;
        const err = validatePriceRange();
        showValidationError(err);

        const params = new URLSearchParams({
            q: searchInput.value.trim(),
            category: categorySelect.value,
            min_price: minPriceInput.value.trim(),
            max_price: maxPriceInput.value.trim(),
            sort: sortSelect.value,
            page: String(currentPage)
        });

        if (updateUrl) {
            const newUrl = `${window.location.pathname}?${params.toString()}`;
            window.history.replaceState({}, '', newUrl);
        }

        container.innerHTML = '<div class="text-center py-5 text-muted">Updating products...</div>';

        try {
            const resp = await fetch(`api/products.php?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await resp.json();

            container.innerHTML = data.html || '';
            paginationContainer.innerHTML = data.pagination_html || '';

            if (data.error) {
                showValidationError(data.error);
                summary.textContent = 'Filter validation error.';
            } else {
                showValidationError(null);
                summary.textContent = `Showing ${data.total} product(s) (Page ${data.page} of ${Math.max(1, data.total_pages || 1)})`;
            }
        } catch (error) {
            container.innerHTML = '<div class="alert alert-danger">Failed to contact server to load products.</div>';
            paginationContainer.innerHTML = '';
            summary.textContent = 'Connection error.';
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        loadProducts(1, true);
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => loadProducts(1, true), 250);
    });

    categorySelect.addEventListener('change', () => loadProducts(1, true));
    sortSelect.addEventListener('change', () => loadProducts(1, true));
    minPriceInput.addEventListener('change', () => loadProducts(1, true));
    maxPriceInput.addEventListener('change', () => loadProducts(1, true));

    paginationContainer.addEventListener('click', (e) => {
        const link = e.target.closest('.page-btn');
        if (!link) return;
        e.preventDefault();
        const targetPage = parseInt(link.dataset.page, 10) || 1;
        loadProducts(targetPage, true);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        categorySelect.value = '';
        minPriceInput.value = '';
        maxPriceInput.value = '';
        sortSelect.value = 'newest';
        showValidationError(null);
        loadProducts(1, true);
    });

    loadProducts(currentPage, false);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>