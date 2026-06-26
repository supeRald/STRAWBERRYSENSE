<?php
require_once __DIR__ . '/../../php_backend/includes/auth.php';
require_login();
$page_title = 'Anomaly Detection - Smart StrawberrySense';
$active_page = 'anomaly';
include __DIR__ . '/_header.php';
?>

<h3 class="section-title">ML Anomaly Detection</h3>
<p class="text-muted">Powered by <strong>Isolation Forest</strong>. Enter a farm irrigation/weather record to check for abnormal patterns such as leaks, pump failure, or sensor inconsistency.</p>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card p-4">
            <form id="anomaly-form">
                <div class="mb-3">
                    <label class="form-label">Crop Growth Stage</label>
                    <select class="form-select" name="crop_stage" required>
                        <option value="seedling">Seedling</option>
                        <option value="vegetative">Vegetative</option>
                        <option value="flowering">Flowering</option>
                        <option value="fruiting" selected>Fruiting</option>
                        <option value="harvest">Harvest</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Water Volume (Liters)</label>
                    <input type="number" step="0.1" class="form-control" name="water_volume_liters" value="550" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Duration (Minutes)</label>
                    <input type="number" step="0.1" class="form-control" name="duration_minutes" value="68" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Temperature (°C)</label>
                    <input type="number" step="0.1" class="form-control" name="temperature_c" value="22" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Humidity (%)</label>
                    <input type="number" step="0.1" class="form-control" name="humidity_percent" value="70" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Rainfall (mm)</label>
                    <input type="number" step="0.1" class="form-control" name="rainfall_mm" value="2">
                </div>
                <div class="mb-3">
                    <label class="form-label">Farm Area (sqm)</label>
                    <input type="number" step="0.1" class="form-control" name="area_sqm" value="250" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-1"></i> Run Anomaly Check
                </button>
            </form>
            <div class="mt-3">
                <p class="small text-muted mb-1">Try a quick scenario:</p>
                <button class="btn btn-sm btn-outline-secondary me-1 mb-1" onclick="fillScenario('leak')">Possible Leak</button>
                <button class="btn btn-sm btn-outline-secondary me-1 mb-1" onclick="fillScenario('pump')">Pump Failure</button>
                <button class="btn btn-sm btn-outline-secondary me-1 mb-1" onclick="fillScenario('mismatch')">Rain Mismatch</button>
                <button class="btn btn-sm btn-outline-secondary mb-1" onclick="fillScenario('normal')">Normal</button>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div id="result-area" class="card p-4 h-100 d-flex align-items-center justify-content-center">
            <p class="text-muted">Submit the form to run anomaly detection.</p>
        </div>
    </div>
</div>

<script>
function fillScenario(type) {
    const form = document.getElementById('anomaly-form');
    if (type === 'leak') {
        form.water_volume_liters.value = 900; form.duration_minutes.value = 15;
        form.temperature_c.value = 22; form.humidity_percent.value = 70; form.rainfall_mm.value = 2;
    } else if (type === 'pump') {
        form.water_volume_liters.value = 20; form.duration_minutes.value = 2;
        form.temperature_c.value = 22; form.humidity_percent.value = 70; form.rainfall_mm.value = 1;
    } else if (type === 'mismatch') {
        form.water_volume_liters.value = 480; form.duration_minutes.value = 60;
        form.temperature_c.value = 21; form.humidity_percent.value = 85; form.rainfall_mm.value = 45;
    } else {
        form.water_volume_liters.value = 550; form.duration_minutes.value = 68;
        form.temperature_c.value = 22; form.humidity_percent.value = 70; form.rainfall_mm.value = 2;
    }
}

document.getElementById('anomaly-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const resultArea = document.getElementById('result-area');
    resultArea.innerHTML = '<div class="spinner-border text-danger"></div>';

    const formData = new FormData(e.target);
    const payload = Object.fromEntries(formData.entries());

    try {
        const res = await fetch('/strawberrysense/php_backend/api/anomaly_detect.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const json = await res.json();

        if (!json.success) {
            resultArea.innerHTML = `<div class="alert alert-danger w-100">Error: ${json.error}</div>`;
            return;
        }

        const d = json.data;
        const badgeClass = d.is_anomaly ? 'badge-anomaly' : 'badge-normal';
        const icon = d.is_anomaly ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill';

        resultArea.innerHTML = `
            <div class="w-100">
                <div class="d-flex align-items-center mb-3">
                    <i class="bi ${icon} me-2" style="font-size:1.8rem; color:${d.is_anomaly ? '#e67e22' : '#2e7d32'};"></i>
                    <h5 class="mb-0">${d.is_anomaly ? 'Anomaly Detected' : 'Normal Behavior'}</h5>
                </div>
                <span class="badge ${badgeClass} mb-3 text-capitalize">${d.anomaly_type.replace(/_/g,' ')}</span>
                <div class="alert alert-light border">${d.explanation}</div>
                <p class="small text-muted mb-1">Anomaly Score: <strong>${d.anomaly_score}</strong> (lower = more anomalous)</p>
                <p class="small text-muted mb-0">Model: ${d.model_used}</p>
            </div>
        `;
    } catch (err) {
        resultArea.innerHTML = `<div class="alert alert-danger w-100">Could not reach server: ${err.message}</div>`;
    }
});
</script>

<?php include __DIR__ . '/_footer.php'; ?>
