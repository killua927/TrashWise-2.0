let purokChartInstance = null;
let trendChartInstance = null;

function loadPaymentAnalytics() {
    const purokId = document.getElementById('payFilterPurok').value;
    const dateFrom = document.getElementById('payFilterFrom').value;
    const dateTo = document.getElementById('payFilterTo').value;
    const search = document.getElementById('payFilterSearch').value.trim();

    const params = new URLSearchParams({ purok_id: purokId, date_from: dateFrom, date_to: dateTo, search: search });

    fetch(`/TrashWise-2.0/api/get_payment_analytics.php?${params.toString()}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;
            
            // Update Summary
            document.getElementById('stat_total_payments').textContent = '₱' + data.summary.total_payments;
            document.getElementById('stat_total_txns').textContent = data.summary.total_transactions;
            document.getElementById('stat_today_payments').textContent = '₱' + data.summary.today_payments;
            document.getElementById('stat_month_payments').textContent = '₱' + data.summary.month_payments;

            // Update Charts & Table
            renderPurokChart(data.by_purok);
            renderTrendChart(data.trends);
            renderPaymentTable(data.records);
        })
        .catch(err => console.error('Failed to load analytics:', err));
}

function renderPurokChart(data) {
    const ctx = document.getElementById('purokBarChart').getContext('2d');
    const labels = data.map(d => d.purok_name);
    const values = data.map(d => parseFloat(d.total_amount));

    if (purokChartInstance) purokChartInstance.destroy();
    purokChartInstance = new Chart(ctx, {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Total Payments (₱)', data: values, backgroundColor: 'rgba(46, 125, 50, 0.7)', borderColor: 'rgba(46, 125, 50, 1)', borderWidth: 1, borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
}

function renderTrendChart(data) {
    const ctx = document.getElementById('trendLineChart').getContext('2d');
    const labels = data.map(d => d.pay_date);
    const values = data.map(d => parseFloat(d.total_amount));

    if (trendChartInstance) trendChartInstance.destroy();
    trendChartInstance = new Chart(ctx, {
        type: 'line',
        data: { labels, datasets: [{ label: 'Payment Trend (₱)', data: values, fill: true, backgroundColor: 'rgba(46, 125, 50, 0.1)', borderColor: 'rgba(46, 125, 50, 1)', borderWidth: 2, tension: 0.3, pointBackgroundColor: '#2e7d32' }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
}

function renderPaymentTable(records) {
    const tbody = document.getElementById('paymentRecordsBody');
    if (records.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:2rem; color:var(--gray-500);">No payment records found.</td></tr>';
        return;
    }
    tbody.innerHTML = records.map(r => `
        <tr>
            <td><code>${r.transaction_ref}</code></td>
            <td>${r.request_ref}</td>
            <td>${r.resident_name}</td>
            <td>${r.purok_name}</td>
            <td>${r.payment_method}</td>
            <td><strong>₱${parseFloat(r.amount).toFixed(2)}</strong></td>
            <td>${new Date(r.paid_at).toLocaleString('en-PH')}</td>
            <td><span class="badge badge-success">PAID</span></td>
        </tr>
    `).join('');
}

function resetPaymentFilters() {
    document.getElementById('payFilterPurok').value = '0';
    document.getElementById('payFilterFrom').value = '';
    document.getElementById('payFilterTo').value = '';
    document.getElementById('payFilterSearch').value = '';
    loadPaymentAnalytics();
}

document.addEventListener('DOMContentLoaded', () => {
    // Initial load of charts using AJAX so data is fresh
    loadPaymentAnalytics();
});