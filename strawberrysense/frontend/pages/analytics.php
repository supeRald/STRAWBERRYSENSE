<?php
require_once __DIR__ . '/../../php_backend/includes/auth.php';
require_login();
$page_title = 'Analytics - Smart StrawberrySense';
$active_page = 'analytics';
include __DIR__ . '/_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="section-title mb-0">Analytics &amp; Water Use Efficiency</h3>
    <select id="range-select" class="form-select w-auto" onchange="loadAll()">
        <option value="30">Last 30 Days</option>
        <option value="90" selected>Last 90 Days</option>
        <option value="365">Last 12 Months</option>
    </select>
</div>

<div class="row g-3 mb-4" id="efficiency-cards">
    <div class="col-12 text-center text-muted py-3"><div class="spinner-border text-danger"></div></div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card p-3">
            <h6 class="fw-bold">Irrigation Trend (Liters/Day)</h6>
            <canvas id="irrigationChart" height="220"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3">
            <h6 class="fw-bold">Yield Trend (kg)</h6>
            <canvas id="yieldChart" height="220"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3">
            <h6 class="fw-bold">Anomaly Type Breakdown</h6>
            <canvas id="anomalyChart" height="220"></canvas>
        </div>
    </div>
</div>

<script>
let irrigationChart, yieldChart, anomalyChart;

async function loadEfficiency(days) {
    const res = await fetch(`/strawberrysense/php_backend/api/efficiency_score.php?start_date=${rangeStart(days)}&end_date=${today()}`);
    const json = await res.json();
    const cards = document.getElementById('efficiency-cards');
    if (!json.success) {
        cards.innerHTML = `<div class="col-12"><div class="alert alert-danger">Error: ${json.error}</div></div>`;
        return;
    }
    const d = json.data;
    cards.innerHTML = `
        <div class="col-md-3">
            <div class="card card-stat p-3">
                <div class="text-muted small">Water Use Efficiency</div>
                <div class="fs-5 fw-bold">${d.wue_kg_per_kiloliter} kg/1000L</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stat green p-3">
                <div class="text-muted small">Efficiency Rating</div>
                <div class="fs-5 fw-bold">${d.rating}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stat p-3">
                <div class="text-muted small">Total Irrigation</div>
                <div class="fs-5 fw-bold">${d.total_irrigation_liters} L</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stat amber p-3">
                <div class="text-muted small">Total Yield</div>
                <div class="fs-5 fw-bold">${d.total_yield_kg} kg</div>
            </div>
        </div>
    `;
}

async function loadAnalytics(days) {
    const res = await fetch(`/php_backend/api/analytics_data.php?days=${days}`);
    const json = await res.json();
    if (!json.success) return;
    const d = json.data;

    const irrigationLabels = d.irrigation_trend.map(r => r.record_date);
    const irrigationValues = d.irrigation_trend.map(r => parseFloat(r.total_liters));

    const yieldLabels = d.yield_trend.map(r => r.harvest_date);
    const yieldValues = d.yield_trend.map(r => parseFloat(r.total_yield));

    const anomalyLabels = d.anomaly_breakdown.map(r => r.anomaly_type.replace(/_/g,' '));
    const anomalyValues = d.anomaly_breakdown.map(r => parseInt(r.count));

    if (irrigationChart) irrigationChart.destroy();
    irrigationChart = new Chart(document.getElementById('irrigationChart'), {
        type: 'line',
        data: { labels: irrigationLabels, datasets: [{ label: 'Liters', data: irrigationValues, borderColor: '#c0392b', backgroundColor: 'rgba(192,57,43,0.1)', fill: true, tension: 0.3 }] },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    if (yieldChart) yieldChart.destroy();
    yieldChart = new Chart(document.getElementById('yieldChart'), {
        type: 'bar',
        data: { labels: yieldLabels, datasets: [{ label: 'kg', data: yieldValues, backgroundColor: '#2e7d32' }] },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    if (anomalyChart) anomalyChart.destroy();
    anomalyChart = new Chart(document.getElementById('anomalyChart'), {
        type: 'doughnut',
        data: { labels: anomalyLabels, datasets: [{ data: anomalyValues, backgroundColor: ['#e67e22','#c0392b','#8e44ad','#2980b9','#16a085'] } ] },
        options: { responsive: true }
    });
}

function rangeStart(days) {
    const d = new Date();
    d.setDate(d.getDate() - days);
    return d.toISOString().split('T')[0];
}
function today() {
    return new Date().toISOString().split('T')[0];
}

function loadAll() {
    const days = parseInt(document.getElementById('range-select').value);
    loadEfficiency(days);
    loadAnalytics(days);
}

loadAll();
</script>

<?php include __DIR__ . '/_footer.php'; ?>
