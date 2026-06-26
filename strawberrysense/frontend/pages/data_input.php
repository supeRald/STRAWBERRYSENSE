<?php
require_once __DIR__ . '/../../php_backend/includes/auth.php';
require_login();
$page_title = 'Data Input - Smart StrawberrySense';
$active_page = 'data_input';
include __DIR__ . '/_header.php';
?>

<h3 class="section-title">Data Input</h3>
<p class="text-muted">Manually log weather/yield data, or bulk-upload historical farm records via CSV.</p>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card p-4 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-cloud-sun me-2"></i>Log Weather Reading</h6>
            <form id="weather-form">
                <input type="hidden" name="data_type" value="weather">
                <div class="mb-3">
                    <label class="form-label">Date</label>
                    <input type="date" class="form-control" name="record_date" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Temperature (°C)</label>
                    <input type="number" step="0.1" class="form-control" name="temperature_c" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Humidity (%)</label>
                    <input type="number" step="0.1" class="form-control" name="humidity_percent" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Rainfall (mm)</label>
                    <input type="number" step="0.1" class="form-control" name="rainfall_mm" value="0">
                </div>
                <button type="submit" class="btn btn-primary w-100">Save Weather Data</button>
            </form>
            <div id="weather-status" class="mt-2"></div>
        </div>

        <div class="card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-basket me-2"></i>Log Harvest Yield</h6>
            <form id="yield-form">
                <input type="hidden" name="data_type" value="yield">
                <div class="mb-3">
                    <label class="form-label">Harvest Date</label>
                    <input type="date" class="form-control" name="harvest_date" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Yield (kg)</label>
                    <input type="number" step="0.01" class="form-control" name="yield_kg" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Fruit Quality Grade</label>
                    <select class="form-select" name="fruit_quality_grade">
                        <option value="A">Grade A</option>
                        <option value="B">Grade B</option>
                        <option value="C">Grade C</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-success w-100">Save Yield Data</button>
            </form>
            <div id="yield-status" class="mt-2"></div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-file-earmark-arrow-up me-2"></i>Bulk CSV Upload</h6>
            <p class="small text-muted">Expected columns: <code>record_date, crop_stage, temperature_c, humidity_percent, rainfall_mm, water_volume_liters, duration_minutes, yield_kg, fruit_quality_grade</code></p>
            <form id="csv-form" enctype="multipart/form-data">
                <div class="mb-3">
                    <input type="file" class="form-control" name="csv_file" accept=".csv" required>
                </div>
                <button type="submit" class="btn btn-outline-primary w-100">Upload CSV</button>
            </form>
            <div id="csv-status" class="mt-3"></div>
            <hr>
            <p class="small text-muted mb-0">
                💡 You can use the system's own synthetic dataset
                (<code>ai_engine/data/strawberry_farm_dataset.csv</code>) as a sample file to test this upload.
            </p>
        </div>
    </div>
</div>

<script>
async function submitForm(formId, statusId, url, isFile = false) {
    const form = document.getElementById(formId);
    const status = document.getElementById(statusId);
    status.innerHTML = '<div class="spinner-border spinner-border-sm text-primary"></div>';

    try {
        let res;
        if (isFile) {
            const formData = new FormData(form);
            res = await fetch(url, { method: 'POST', body: formData });
        } else {
            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());
            res = await fetch(url, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            });
        }
        const json = await res.json();
        if (json.success) {
            let msg = json.message || 'Saved successfully.';
            if (json.summary) {
                msg += ` (Weather: ${json.summary.weather_rows_inserted}, Irrigation: ${json.summary.irrigation_rows_inserted}, Yield: ${json.summary.yield_rows_inserted})`;
            }
            status.innerHTML = `<div class="alert alert-success py-2">${msg}</div>`;
            form.reset();
        } else {
            status.innerHTML = `<div class="alert alert-danger py-2">${json.error}</div>`;
        }
    } catch (err) {
        status.innerHTML = `<div class="alert alert-danger py-2">Could not reach server: ${err.message}</div>`;
    }
}

document.getElementById('weather-form').addEventListener('submit', (e) => {
    e.preventDefault();
    submitForm('weather-form', 'weather-status', '/strawberrysense/php_backend/api/manual_input.php');
});

document.getElementById('yield-form').addEventListener('submit', (e) => {
    e.preventDefault();
    submitForm('yield-form', 'yield-status', '/strawberrysense/php_backend/api/manual_input.php');
});

document.getElementById('csv-form').addEventListener('submit', (e) => {
    e.preventDefault();
    submitForm('csv-form', 'csv-status', '/strawberrysense/php_backend/api/csv_upload.php', true);
});
</script>

<?php include __DIR__ . '/_footer.php'; ?>
