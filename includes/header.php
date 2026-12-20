<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");

require_once __DIR__ . '/cart_functions.php';
cartStartSession();

$pageTitle = $pageTitle ?? 'Nadi Sarawak — Sarawak Handicraft Store';
$activePage = $activePage ?? '';

$isLoggedIn = (getCurrentUserId() !== null);
$userName = (string)($_SESSION['Full_name'] ?? $_SESSION['user_name'] ?? 'Member');
$userRole = strtolower((string)($_SESSION['Role'] ?? $_SESSION['user_role'] ?? 'member'));

$cartCount = getCartBadgeCount(isset($pdo) && $pdo instanceof PDO ? $pdo : null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --sr-primary: #6b2d1c;
            --sr-accent: #c88a2b;
            --sr-bg: #faf7f2;
        }
        body {
            background-color: var(--sr-bg);
            color: #222;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar-brand {
            font-weight: 700;
            letter-spacing: 0.4px;
        }
        .bg-sarawak {
            background-color: var(--sr-primary) !important;
        }
        .btn-sarawak {
            background-color: var(--sr-primary);
            border-color: var(--sr-primary);
            color: #fff;
        }
        .btn-sarawak:hover {
            background-color: #522114;
            border-color: #522114;
            color: #fff;
        }
        .product-card {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .product-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08);
        }
        .product-img-box {
            height: 210px;
            object-fit: cover;
            width: 100%;
            background-color: #eee;
        }
        main {
            flex: 1 0 auto;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-sarawak sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="/index.php">Nadi Sarawak</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>" href="/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'catalogue' ? 'active' : '' ?>" href="/catalogue.php">Catalogue</a>
                </li>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="/cart.php" class="btn <?= $activePage === 'cart' ? 'btn-light text-dark fw-semibold' : 'btn-outline-light' ?> btn-sm">
                    Cart (<span id="navCartCount"><?= (int)$cartCount ?></span>)
                </a>

                <?php if ($isLoggedIn): ?>
                    <?php if ($userRole === 'admin'): ?>
                        <a href="/admin/dashboard.php" class="btn btn-warning btn-sm text-dark fw-semibold">Admin</a>
                    <?php else: ?>
                        <a href="/member2/profile.php" class="btn btn-outline-light btn-sm">
                            <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endif; ?>
                    <a href="/member2/logout.php" class="btn btn-light btn-sm text-dark">Logout</a>
                <?php else: ?>
                    <a href="/member2/login.php" class="btn btn-outline-light btn-sm">Login</a>
                    <a href="/member2/register.php" class="btn btn-warning btn-sm text-dark fw-semibold">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="py-4">
