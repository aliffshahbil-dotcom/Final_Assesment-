<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionUserId = $_SESSION['User_ID'] ?? $_SESSION['user_id'] ?? null;
$sessionRole   = strtolower(trim((string) ($_SESSION['Role'] ?? $_SESSION['user_role'] ?? $_SESSION['role'] ?? '')));

if (empty($sessionUserId) || $sessionRole !== 'admin') {
    http_response_code(403);
    header('Location: ../member2/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Nadi Sarawak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h3 fw-bold mb-3">Admin Dashboard</h1>

    <!-- Filters -->
    <div class="card border-0 shadow-sm p-3 mb-4">
        <form id="filterForm" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label for="fromDate" class="form-label small fw-semibold">From</label>
                <input type="date" id="fromDate" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3">
                <label for="toDate" class="form-label small fw-semibold">To</label>
                <input type="date" id="toDate" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-md-3">
                <label for="statusSelect" class="form-label small fw-semibold">Order Status</label>
                <select id="statusSelect" class="form-select form-select-sm">
                    <option value="">Sales statuses (default)</option>
                    <option>Pending Payment</option>
                    <option>Confirmed</option>
                    <option>Processing</option>
                    <option>Completed</option>
                    <option>Cancelled</option>
                    <option>Failed</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success btn-sm flex-fill">Apply</button>
                <button type="button" id="resetBtn" class="btn btn-outline-secondary btn-sm flex-fill">Reset</button>
            </div>
        </form>
        <div id="errorBox" class="alert alert-danger py-2 px-3 small mt-3 mb-0 d-none"></div>
    </div>

    <!-- Summary cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Total Sales</div>
                <div class="fs-5 fw-bold" id="cardSales">-</div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Transactions</div>
                <div class="fs-5 fw-bold" id="cardTransactions">-</div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Members</div>
                <div class="fs-5 fw-bold" id="cardMembers">-</div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Products</div>
                <div class="fs-5 fw-bold" id="cardProducts">-</div>
            </div>
        </div>
        <div class="col-12 col-lg">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Low-Stock Products</div>
                <div class="fs-5 fw-bold text-danger" id="cardLowStock">-</div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-3">
                <h2 class="h6 fw-bold">Sales by Category (RM)</h2>
                <canvas id="categoryChart" height="220"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-3">
                <h2 class="h6 fw-bold">Orders by Status</h2>
                <canvas id="statusChart" height="220"></canvas>
            </div>
        </div>
        <div class="col-12">
            <div class="card border-0 shadow-sm p-3">
                <h2 class="h6 fw-bold">Sales Over Time (RM)</h2>
                <canvas id="timeChart" height="120"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="../assets/js/dashboard.js"></script>
</body>
</html>
