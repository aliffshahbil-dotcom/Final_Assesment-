document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('filterForm');
    const fromInput = document.getElementById('fromDate');
    const toInput = document.getElementById('toDate');
    const statusSelect = document.getElementById('statusSelect');
    const resetBtn = document.getElementById('resetBtn');
    const errorBox = document.getElementById('errorBox');

    const charts = {};

    function showError(msg) {
        if (msg) {
            errorBox.textContent = msg;   // textContent, so no HTML injection
            errorBox.classList.remove('d-none');
        } else {
            errorBox.textContent = '';
            errorBox.classList.add('d-none');
        }
    }

    function money(n) {
        return 'RM ' + Number(n).toLocaleString('en-MY', {
            minimumFractionDigits: 2, maximumFractionDigits: 2
        });
    }

    function drawChart(key, canvasId, type, rows, label) {
        const labels = rows.map(r => r.label);
        const values = rows.map(r => Number(r.value));

        if (charts[key]) charts[key].destroy();

        charts[key] = new Chart(document.getElementById(canvasId), {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    borderWidth: 1,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: type === 'doughnut' } }
            }
        });
    }

    async function loadDashboard() {
        const params = new URLSearchParams({
            from: fromInput.value,
            to: toInput.value,
            status: statusSelect.value
        });

        // Client-side check (the server checks again)
        if (fromInput.value && toInput.value && fromInput.value > toInput.value) {
            showError('The start date cannot be after the end date.');
            return;
        }

        try {
            const resp = await fetch('../api/dashboard_data.php?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await resp.json();

            if (!resp.ok || !data.ok) {
                showError(data.error || 'Unable to load dashboard data.');
                return;
            }
            showError(null);

            document.getElementById('cardSales').textContent = money(data.cards.total_sales);
            document.getElementById('cardTransactions').textContent = data.cards.transactions;
            document.getElementById('cardMembers').textContent = data.cards.members;
            document.getElementById('cardProducts').textContent = data.cards.products;
            document.getElementById('cardLowStock').textContent = data.cards.low_stock;

            drawChart('category', 'categoryChart', 'bar', data.by_category, 'Sales (RM)');
            drawChart('status', 'statusChart', 'doughnut', data.by_status, 'Orders');
            drawChart('time', 'timeChart', 'line', data.over_time, 'Sales (RM)');
        } catch (err) {
            showError('Could not reach the server. Please try again.');
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        loadDashboard();
    });

    statusSelect.addEventListener('change', loadDashboard);

    resetBtn.addEventListener('click', () => {
        fromInput.value = '';
        toInput.value = '';
        statusSelect.value = '';
        loadDashboard();
    });

    loadDashboard();
});
