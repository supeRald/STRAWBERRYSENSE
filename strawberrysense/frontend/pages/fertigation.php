<?php
require_once __DIR__ . '/../../php_backend/includes/auth.php';
require_login();
$page_title = 'Fertigation - Smart StrawberrySense';
$active_page = 'fertigation';
include __DIR__ . '/_header.php';
?>

<h3 class="section-title">Fertigation Recommendation</h3>
<p class="text-muted">Get a fertilizer type and amount recommendation based on the current crop growth stage.</p>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card p-4">
            <form id="fertigation-form">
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
                    <label class="form-label">Farm Area (sqm)</label>
                    <input type="number" step="0.1" class="form-control" name="area_sqm" value="250" required>
                </div>
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-cpu me-1"></i> Generate Recommendation
                </button>
            </form>
        </div>
    </div>

    <div class="col-md-7">
        <div id="result-area" class="card p-4 h-100 d-flex align-items-center justify-content-center">
            <p class="text-muted">Submit the form to see the AI fertigation recommendation here.</p>
        </div>
    </div>
</div>

<script>
document.getElementById('fertigation-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const resultArea = document.getElementById('result-area');
    resultArea.innerHTML = '<div class="spinner-border text-success"></div>';

    const formData = new FormData(e.target);
    const payload = Object.fromEntries(formData.entries());

    try {
        const res = await fetch('/strawberrysense/php_backend/api/fertigation_recommend.php', {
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
                    <i class="bi bi-flower3 text-success me-2" style="font-size:1.8rem;"></i>
                    <h5 class="mb-0">Recommended Fertigation</h5>
                </div>
                <p class="mb-2"><strong>Fertilizer Type:</strong> ${d.fertilizer_type}</p>
                <p class="mb-2"><strong>NPK Ratio:</strong> ${d.npk_ratio}</p>
                <div class="row text-center my-3">
                    <div class="col-6">
                        <div class="fs-2 fw-bold" style="color:var(--leaf-green)">${d.recommended_grams} g</div>
                        <div class="text-muted small">Per Application</div>
                    </div>
                    <div class="col-6">
                        <div class="fs-5 fw-bold mt-2">${d.frequency}</div>
                        <div class="text-muted small">Schedule</div>
                    </div>
                </div>
                <p class="small text-muted mb-0"><i class="bi bi-check-circle me-1"></i>This recommendation has been logged to fertilizer_logs.</p>
            </div>
        `;
    } catch (err) {
        resultArea.innerHTML = `<div class="alert alert-danger w-100">Could not reach server: ${err.message}</div>`;
    }
});
</script>

<?php include __DIR__ . '/_footer.php'; ?>
