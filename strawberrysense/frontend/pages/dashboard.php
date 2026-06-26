<?php
require_once __DIR__ . '/../../php_backend/includes/auth.php';
require_login();
$page_title = 'Dashboard - Smart StrawberrySense';
$active_page = 'dashboard';
include __DIR__ . '/_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="section-title mb-0">Farm Dashboard</h3>
        <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?>. Here's today's farm overview.</p>
    </div>
</div>

<div id="dashboard-content">
    <div class="text-center text-muted py-5">
        <div class="spinner-border text-danger" role="status"></div>
        <p class="mt-2">Loading farm data...</p>
    </div>
</div>

<script>
async function loadDashboard() {
    try {
        const res = await fetch('/strawberrysense/php_backend/api/dashboard_summary.php');
        const json = await res.json();
        if (!json.success) {
            document.getElementById('dashboard-content').innerHTML =
                `<div class="alert alert-danger">Error loading dashboard: ${json.error}</div>`;
            return;
        }
        render(json.data);
    } catch (e) {
        document.getElementById('dashboard-content').innerHTML =
            `<div class="alert alert-danger">Could not reach the server: ${e.message}</div>`;
    }
}

function render(data) {
    const farm = data.farm || {};
    const stage = data.current_stage ? data.current_stage.stage_name : 'Not set';
    const weather = data.latest_weather;
    const irrigation = data.latest_irrigation;
    const fertigation = data.latest_fertigation;
    const anomalies = data.recent_anomalies || [];

    let html = `
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card card-stat p-3">
                <div class="text-muted small">Farm</div>
                <div class="fs-5 fw-bold">${farm.farm_name || '—'}</div>
                <div class="small text-muted">${farm.area_sqm || '—'} sqm &middot; ${farm.strawberry_variety || ''}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stat green p-3">
                <div class="text-muted small">Current Crop Stage</div>
                <div class="fs-5 fw-bold text-capitalize">${stage}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stat amber p-3">
                <div class="text-muted small">Anomalies (Last 30 Days)</div>
                <div class="fs-5 fw-bold">${data.anomaly_count_30d}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-stat p-3">
                <div class="text-muted small">Irrigation System</div>
                <div class="fs-5 fw-bold text-capitalize">${farm.irrigation_system || '—'}</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-cloud-sun me-2"></i>Latest Weather Reading</h6>
                ${weather ? `
                    <p class="mb-1">📅 ${weather.record_date}</p>
                    <p class="mb-1">🌡️ Temperature: <strong>${weather.temperature_c}°C</strong></p>
                    <p class="mb-1">💧 Humidity: <strong>${weather.humidity_percent}%</strong></p>
                    <p class="mb-1">🌧️ Rainfall: <strong>${weather.rainfall_mm} mm</strong></p>
                ` : '<p class="text-muted">No weather data logged yet. Visit Data Input to add a reading.</p>'}
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-droplet-fill me-2"></i>Latest Irrigation</h6>
                ${irrigation ? `
                    <p class="mb-1">📅 ${irrigation.record_date}</p>
                    <p class="mb-1">💧 Volume: <strong>${irrigation.water_volume_liters} L</strong></p>
                    <p class="mb-1">⏱️ Duration: <strong>${irrigation.duration_minutes} min</strong></p>
                    <p class="mb-1">${irrigation.is_ai_recommended == 1 ? '<span class="badge badge-normal">AI Recommended</span>' : '<span class="badge bg-secondary">Manual Entry</span>'}</p>
                ` : '<p class="text-muted">No irrigation logs yet.</p>'}
                <a href="/strawberrysense/frontend/pages/irrigation.php" class="btn btn-sm btn-primary mt-2">Get Irrigation Recommendation</a>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-flower3 me-2"></i>Latest Fertigation</h6>
                ${fertigation ? `
                    <p class="mb-1">📅 ${fertigation.record_date}</p>
                    <p class="mb-1">🧪 ${fertigation.fertilizer_type}</p>
                    <p class="mb-1">⚖️ Amount: <strong>${fertigation.amount_grams} g</strong></p>
                ` : '<p class="text-muted">No fertigation logs yet.</p>'}
                <a href="/strawberrysense/frontend/pages/fertigation.php" class="btn btn-sm btn-success mt-2">Get Fertigation Recommendation</a>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>Recent Anomaly Alerts</h6>
                ${anomalies.length > 0 ? anomalies.map(a => `
                    <div class="border-bottom py-2">
                        <span class="badge badge-anomaly">${a.anomaly_type.replace(/_/g,' ')}</span>
                        <span class="small text-muted ms-2">${a.detected_date}</span>
                        <p class="small mb-0 mt-1">${a.explanation}</p>
                    </div>
                `).join('') : '<p class="text-muted">No anomalies detected recently. ✅</p>'}
                <a href="/strawberrysense/frontend/pages/anomaly.php" class="btn btn-sm btn-outline-danger mt-2">Run Anomaly Check</a>
            </div>
        </div>
    </div>
    `;

    document.getElementById('dashboard-content').innerHTML = html;
}

loadDashboard();
</script>

<?php include __DIR__ . '/_footer.php'; ?>
