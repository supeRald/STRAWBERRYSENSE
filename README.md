# StrawberrySense

**AI-Based Agricultural Decision Support System with Machine
Learning-Based Anomaly Detection for Irrigation and Fertigation
Optimization in Strawberry Production**

A web-based decision support system (PHP + MySQL + Python/Flask AI
engine) for strawberry farmers. No IoT hardware or mobile app — fully web-based,
runnable on a single laptop via XAMPP/WAMP.

---

## What's Included

| Folder | Contents |
|---|---|
| `database/` | MySQL schema (`schema.sql`) + password hash utility |
| `ai_engine/` | Flask API, rule-based decision logic, Isolation Forest training script, synthetic dataset generator, trained model artifacts |
| `php_backend/` | PHP config, auth, AI-engine bridge, and 8 REST API endpoints |
| `frontend/` | Bootstrap 5 web pages: Login, Dashboard, Irrigation, Fertigation, Anomaly Detection, Analytics, Data Input |
| `docs/` | `architecture.md`, `chapter3_methodology.md` (thesis-ready), `deployment_guide.md` |

## Quick Start

**Read `docs/deployment_guide.md` first** — it has full step-by-step
XAMPP + Flask setup instructions. Short version:

```bash
# 1. Copy this whole folder into XAMPP's htdocs/, start Apache + MySQL
# 2. Import database/schema.sql via phpMyAdmin
# 3. Set up and run the AI engine:
cd ai_engine
pip install -r requirements.txt
python generate_dataset.py        # creates synthetic data (already included, but regenerate if needed)
python train_anomaly_model.py     # trains Isolation Forest (already included, but regenerate if needed)
python app.py                     # starts Flask on localhost:5000

# 4. Visit http://localhost/strawberrysense/ — log in with:
#    admin@strawberrysense.local / admin123
# 5. On the Data Input page, upload ai_engine/data/strawberry_farm_dataset.csv
#    to populate the dashboard with ~2 years of demo data.
```

## Core AI Novelty

**Isolation Forest** (unsupervised ML, scikit-learn) detects 5 types of
farm anomalies — abnormal irrigation volume, water leakage, pump
failure, sensor inconsistency, and climate-irrigation mismatch — from
engineered features. Evaluated against synthetic ground truth at
**91% precision / 93% recall** on anomaly detection (see
`ai_engine/models/training_metrics.json` after training).

Irrigation and fertigation recommendations use transparent, explainable
**rule-based logic** rather than ML regression — a deliberate scope
decision documented and justified in `docs/chapter3_methodology.md`,
section 3.4.1.

