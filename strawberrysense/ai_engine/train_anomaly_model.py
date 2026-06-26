"""
STRAWBERRYSENSE
Machine Learning Training Script - Isolation Forest Anomaly Detection
----------------------------------------------------------------
This is the core ML novelty of the system. Isolation Forest is an
UNSUPERVISED algorithm: it is trained WITHOUT the ground-truth anomaly
labels in the synthetic dataset. Those labels are used only AFTER
training, to evaluate how well the model recovered the anomalies
(precision/recall).

Feature engineering rationale:
    - water_per_sqm           : normalizes irrigation volume by farm area
    - duration_volume_ratio   : flags leakage (high volume, short duration)
                                 and pump failure (near-zero volume+duration)
    - temp_humidity_gap       : flags sensor inconsistency
                                 (e.g. very high temp + very low humidity together
                                 is atypical for the Benguet highland climate)
    - rainfall_irrigation_gap : flags climate-irrigation mismatch
                                 (irrigating heavily right after heavy rainfall)
    - stage_volume_deviation  : how far today's volume is from the
                                 expected baseline for that crop stage

Run:
    python train_anomaly_model.py
"""

import json
import joblib
import numpy as np
import pandas as pd
from sklearn.ensemble import IsolationForest
from sklearn.preprocessing import StandardScaler
from sklearn.metrics import classification_report, confusion_matrix
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent
DATA_PATH = BASE_DIR / "data" / "strawberry_farm_dataset.csv"
MODEL_PATH = "models/isolation_forest_model.pkl"
SCALER_PATH = "models/feature_scaler.pkl"
METRICS_PATH = "models/training_metrics.json"

# Expected baseline irrigation (liters/day, whole 250 sqm farm) per stage.
# Must match the rule-based logic used elsewhere in the system so that
# anomaly detection and irrigation recommendation stay consistent.
STAGE_BASELINE_LITERS = {
    "seedling": 0.8 * 250,
    "vegetative": 1.4 * 250,
    "flowering": 1.8 * 250,
    "fruiting": 2.2 * 250,
    "harvest": 1.6 * 250,
}

FEATURE_COLUMNS = [
    "water_volume_liters",
    "duration_minutes",
    "temperature_c",
    "humidity_percent",
    "rainfall_mm",
    "duration_volume_ratio",
    "temp_humidity_gap",
    "rainfall_irrigation_gap",
    "stage_volume_deviation",
]


def engineer_features(df: pd.DataFrame) -> pd.DataFrame:
    df = df.copy()

    # Avoid div-by-zero for pump-failure rows where duration ~ 0
    df["duration_volume_ratio"] = df["water_volume_liters"] / df["duration_minutes"].replace(0, 0.01)

    # Atypical combinations of temp/humidity (sensor inconsistency signal)
    df["temp_humidity_gap"] = (df["temperature_c"] - 20) - (df["humidity_percent"] - 75) * -0.15

    # High rainfall but irrigation still applied (climate mismatch signal)
    df["rainfall_irrigation_gap"] = df["water_volume_liters"] - (df["rainfall_mm"] * 3)

    # Deviation of today's irrigation from the expected baseline for the crop stage
    df["stage_baseline"] = df["crop_stage"].map(STAGE_BASELINE_LITERS)
    df["stage_volume_deviation"] = (df["water_volume_liters"] - df["stage_baseline"]) / df["stage_baseline"]

    return df


def main():
    print("Loading dataset...")
    df = pd.read_csv(DATA_PATH)
    df = engineer_features(df)

    X = df[FEATURE_COLUMNS].fillna(0)

    print("Scaling features...")
    scaler = StandardScaler()
    X_scaled = scaler.fit_transform(X)

    # contamination=0.06 matches the ~6% injected anomaly rate used when
    # generating the synthetic dataset. In a real deployment this would be
    # tuned against a validation period of actual farm logs.
    print("Training Isolation Forest...")
    model = IsolationForest(
        n_estimators=200,
        contamination=0.06,
        max_samples="auto",
        random_state=42,
        n_jobs=-1,
    )
    model.fit(X_scaled)

    # -1 = anomaly, 1 = normal (sklearn convention) -> remap to 1/0 for clarity
    raw_predictions = model.predict(X_scaled)
    df["predicted_anomaly"] = np.where(raw_predictions == -1, 1, 0)
    df["anomaly_score"] = model.decision_function(X_scaled)  # lower = more anomalous

    # ----------------------------------------------------------------
    # Evaluation against ground truth (for thesis Chapter 4 reporting)
    # ----------------------------------------------------------------
    print("\n--- Evaluation against synthetic ground truth ---")
    report = classification_report(
        df["is_anomaly_ground_truth"], df["predicted_anomaly"],
        target_names=["Normal", "Anomaly"], output_dict=True
    )
    print(classification_report(
        df["is_anomaly_ground_truth"], df["predicted_anomaly"],
        target_names=["Normal", "Anomaly"]
    ))
    cm = confusion_matrix(df["is_anomaly_ground_truth"], df["predicted_anomaly"])
    print("Confusion Matrix [rows=actual, cols=predicted]:\n", cm)

    # Save model + scaler for the Flask AI engine to load at inference time
    joblib.dump(model, MODEL_PATH)
    joblib.dump(scaler, SCALER_PATH)

    metrics = {
        "trained_on_rows": len(df),
        "contamination_rate": 0.06,
        "feature_columns": FEATURE_COLUMNS,
        "classification_report": report,
        "confusion_matrix": cm.tolist(),
    }
    with open(METRICS_PATH, "w") as f:
        json.dump(metrics, f, indent=2)

    print(f"\nModel saved to {MODEL_PATH}")
    print(f"Scaler saved to {SCALER_PATH}")
    print(f"Metrics saved to {METRICS_PATH}")


if __name__ == "__main__":
    main()
