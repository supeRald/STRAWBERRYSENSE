<?php
require_once __DIR__ . '/../../php_backend/includes/auth.php';
require_login();
$page_title = 'Irrigation - Smart StrawberrySense';
$active_page = 'irrigation';
include __DIR__ . '/_header.php';
?>

<h3 class="section-title">Irrigation Recommendation</h3>
<p class="text-muted">Enter current farm conditions to get an AI-generated irrigation recommendation.</p>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card p-4">
            <form id="irrigation-form">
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
                    <label class="form-label">Temperature (°C)</label>
                    <input type="number" step="0.1" class="form-control" name="temperature_c" value="24" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Humidity (%)</label>
                    <input type="number" step="0.1" class="form-control" name="humidity_percent" value="65" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Rainfall Today (mm)</label>
                    <input type="number" step="0.1" class="form-control" name="rainfall_mm" value="0">
                </div>
                <div class="mb-3">
                    <label class="form-label">Farm Area (sqm)</label>
                    <input type="number" step="0.1" class="form-control" name="area_sqm" value="250" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-cpu me-1"></i> Generate Recommendation
                </button>
            </form>
        </div>
    </div>

    <div class="col-md-7">
        <div id="result-area" class="card p-4 h-100 d-flex align-items-center justify-content-center">
            <p class="text-muted">Submit the form to see the AI irrigation recommendation here.</p>
        </div>
    </div>
</div>

<script>
document.getElementById('irrigation-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const resultArea = document.getElementById('result-area');
    resultArea.innerHTML = '<div class="spinner-border text-danger"></div>';

    const formData = new FormData(e.target);
    const payload = Object.fromEntries(formData.entries());

    try {
        const res = await fetch('/strawberrysense/php_backend/api/irrigation_recommend.php', {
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
        resultArea.innerHTML = `
            <div class="w-100">
                <div class="d-flex align-items-center mb-3">
                    <i class="bi bi-droplet-fill text-primary me-2" style="font-size:1.8rem;"></i>
                    <h5 class="mb-0">Recommended Irrigation</h5>
                </div>
                <div class="row text-center mb-3">
                    <div class="col-6">
                        <div class="fs-2 fw-bold" style="color:var(--strawberry-red)">${d.recommended_liters} L</div>
                        <div class="text-muted small">Water Volume</div>
                    </div>
                    <div class="col-6">
                        <div class="fs-2 fw-bold" style="color:var(--leaf-green)">${d.recommended_duration_minutes} min</div>
                        <div class="text-muted small">Duration (${d.method})</div>
                    </div>
                </div>
                <div class="alert alert-light border">
                    <strong>Rationale:</strong> ${d.rationale}.
                </div>
                <p class="small text-muted mb-0"><i class="bi bi-check-circle me-1"></i>This recommendation has been logged to irrigation_logs.</p>
            </div>
        `;
    } catch (err) {
        resultArea.innerHTML = `<div class="alert alert-danger w-100">Could not reach server: ${err.message}</div>`;
    }
});
</script>

<?php include __DIR__ . '/_footer.php'; ?>
