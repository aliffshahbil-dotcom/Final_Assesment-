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
    <title>Sales Report - Nadi Sarawak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 fw-bold mb-0">Sales &amp; Transaction Report</h1>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">&larr; Dashboard</a>
    </div>

    <div class="card border-0 shadow-sm p-3 mb-3">
        <form id="filterForm" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label for="fromDate" class="form-label small fw-semibold">From</label>
                <input type="date" id="fromDate" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label for="toDate" class="form-label small fw-semibold">To</label>
                <input type="date" id="toDate" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3">
                <label for="statusSelect" class="form-label small fw-semibold">Status</label>
                <select id="statusSelect" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    <option>Pending Payment</option>
                    <option>Confirmed</option>
                    <option>Processing</option>
                    <option>Completed</option>
                    <option>Cancelled</option>
                    <option>Failed</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label for="searchInput" class="form-label small fw-semibold">Customer / Order ID</label>
                <input type="text" id="searchInput" maxlength="100" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-success btn-sm flex-fill">Apply</button>
                <button type="button" id="resetBtn" class="btn btn-outline-secondary btn-sm flex-fill">Reset</button>
            </div>
        </form>
        <div id="errorBox" class="alert alert-danger py-2 px-3 small mt-3 mb-0 d-none"></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-4"><div class="card border-0 shadow-sm p-3">
            <div class="small text-muted">Orders</div><div class="fs-5 fw-bold" id="sumCount">-</div></div></div>
        <div class="col-4"><div class="card border-0 shadow-sm p-3">
            <div class="small text-muted">Total Amount</div><div class="fs-5 fw-bold" id="sumTotal">-</div></div></div>
        <div class="col-4"><div class="card border-0 shadow-sm p-3">
            <div class="small text-muted">Average Order</div><div class="fs-5 fw-bold" id="sumAvg">-</div></div></div>
    </div>

    <div class="card border-0 shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th role="button" data-sort="order_id">Order #</th>
                        <th role="button" data-sort="date">Date</th>
                        <th role="button" data-sort="customer">Customer</th>
                        <th class="text-center">Items</th>
                        <th>Payment</th>
                        <th role="button" data-sort="status">Status</th>
                        <th role="button" class="text-end" data-sort="total">Total (RM)</th>
                    </tr>
                </thead>
                <tbody id="reportBody">
                    <tr><td colspan="7" class="text-center text-muted py-4">Loading...</td></tr>
                </tbody>
            </table>
        </div>
        <nav class="d-flex justify-content-between align-items-center mt-3">
            <span class="small text-muted" id="pageInfo"></span>
            <div class="btn-group btn-group-sm">
                <button type="button" id="prevBtn" class="btn btn-outline-secondary">Previous</button>
                <button type="button" id="nextBtn" class="btn btn-outline-secondary">Next</button>
            </div>
        </nav>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const fromInput = document.getElementById('fromDate');
    const toInput = document.getElementById('toDate');
    const statusSelect = document.getElementById('statusSelect');
    const searchInput = document.getElementById('searchInput');
    const errorBox = document.getElementById('errorBox');
    const body = document.getElementById('reportBody');
    const pageInfo = document.getElementById('pageInfo');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');

    let page = 1, totalPages = 1, sort = 'date', dir = 'desc';

    const money = n => Number(n).toLocaleString('en-MY', {
        minimumFractionDigits: 2, maximumFractionDigits: 2
    });

    function showError(msg) {
        errorBox.textContent = msg || '';
        errorBox.classList.toggle('d-none', !msg);
    }

    function addCell(tr, text, cls) {
        const td = document.createElement('td');
        td.textContent = text;
        if (cls) td.className = cls;
        tr.appendChild(td);
    }

    async function loadReport() {
        if (fromInput.value && toInput.value && fromInput.value > toInput.value) {
            showError('The start date cannot be after the end date.');
            return;
        }

        const params = new URLSearchParams({
            from: fromInput.value, to: toInput.value,
            status: statusSelect.value, q: searchInput.value.trim(),
            sort: sort, dir: dir, page: String(page)
        });

        try {
            const resp = await fetch('../api/report_data.php?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await resp.json();

            if (!resp.ok || !data.ok) {
                showError(data.error || 'Unable to load the report.');
                body.innerHTML = '';
                return;
            }
            showError(null);

            page = data.page;
            totalPages = data.total_pages;

            document.getElementById('sumCount').textContent = data.summary.total_rows;
            document.getElementById('sumTotal').textContent = 'RM ' + money(data.summary.total_amount);
            document.getElementById('sumAvg').textContent = 'RM ' + money(data.summary.avg_amount);

            body.innerHTML = '';
            if (data.rows.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 7;
                td.className = 'text-center text-muted py-4';
                td.textContent = 'No orders match these filters.';
                tr.appendChild(td);
                body.appendChild(tr);
            }
            data.rows.forEach(r => {
                const tr = document.createElement('tr');
                addCell(tr, '#' + r.Order_ID);
                addCell(tr, r.Order_Date);
                addCell(tr, r.Full_name);
                addCell(tr, r.items, 'text-center');
                addCell(tr, r.payment_method || '-');
                addCell(tr, r.Order_Status);
                addCell(tr, money(r.Total_Amount), 'text-end');
                body.appendChild(tr);
            });

            pageInfo.textContent = 'Page ' + page + ' of ' + totalPages;
            prevBtn.disabled = page <= 1;
            nextBtn.disabled = page >= totalPages;
        } catch (err) {
            showError('Could not reach the server. Please try again.');
        }
    }

    document.getElementById('filterForm').addEventListener('submit', e => {
        e.preventDefault(); page = 1; loadReport();
    });
    statusSelect.addEventListener('change', () => { page = 1; loadReport(); });

    document.getElementById('resetBtn').addEventListener('click', () => {
        fromInput.value = ''; toInput.value = '';
        statusSelect.value = ''; searchInput.value = '';
        sort = 'date'; dir = 'desc'; page = 1;
        loadReport();
    });

    document.querySelectorAll('th[data-sort]').forEach(th => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            dir = (sort === col && dir === 'asc') ? 'desc' : 'asc';
            sort = col; page = 1;
            loadReport();
        });
    });

    prevBtn.addEventListener('click', () => { if (page > 1) { page--; loadReport(); } });
    nextBtn.addEventListener('click', () => { if (page < totalPages) { page++; loadReport(); } });

    loadReport();
});
</script>
</body>
</html>
