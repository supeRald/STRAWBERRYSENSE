"""
STRAWBERRYSENSE
Flask AI Engine - API Layer
----------------------------------------------------------------
This Flask app is the "AI Engine" in the system architecture:

    PHP Web System (frontend, MySQL CRUD)
            |
            | HTTP/JSON (POST requests)
            v
    Flask AI Engine  <-- THIS FILE
            |
            |-- decision_logic.py   (rule-based irrigation/fertigation)
            |-- isolation_forest_model.pkl  (ML anomaly detection)
            v
    JSON response back to PHP --> rendered on dashboard

Run (development server):
    python app.py
    (listens on http://localhost:5000)

Endpoints:
    GET  /health                      - health check
    POST /api/irrigation/recommend    - irrigation recommendation
    POST /api/fertigation/recommend   - fertigation recommendation
    POST /api/anomaly/detect          - anomaly detection (single record)
    POST /api/efficiency/score        - water use efficiency score
"""

import os
import joblib
import numpy as np
import pandas as pd
from flask import Flask, request, jsonify
from flask_cors import CORS

from decision_logic import (
    recommend_irrigation,
    recommend_fertigation,
    classify_anomaly_type,
    calculate_efficiency_score,
)

app = Flask(__name__)
CORS(app)  # allow requests from the PHP frontend (different port/origin on localhost)

# ----------------------------------------------------------------
# Load trained ML artifacts at startup
# ----------------------------------------------------------------
MODEL_DIR = os.path.join(os.path.dirname(__file__), "models")
MODEL_PATH = os.path.join(MODEL_DIR, "isolation_forest_model.pkl")
SCALER_PATH = os.path.join(MODEL_DIR, "feature_scaler.pkl")

model = None
scaler = None
MODEL_LOAD_ERROR = None

try:
    model = joblib.load(MODEL_PATH)
    scaler = joblib.load(SCALER_PATH)
except Exception as e:
    MODEL_LOAD_ERROR = str(e)

# Baseline irrigation (liters/day, scaled by area at request time)
STAGE_BASELINE_PER_SQM = {
    "seedling": 0.8,
    "vegetative": 1.4,
    "flowering": 1.8,
    "fruiting": 2.2,
    "harvest": 1.6,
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


def engineer_single_record_features(record: dict, stage_baseline_liters: float) -> pd.DataFrame:
    """Same feature engineering as train_anomaly_model.py, applied to one live record."""
    water = float(record["water_volume_liters"])
    duration = float(record.get("duration_minutes", 0.01)) or 0.01
    temperature = float(record["temperature_c"])
    humidity = float(record["humidity_percent"])
    rainfall = float(record.get("rainfall_mm", 0))

    duration_volume_ratio = water / duration
    temp_humidity_gap = (temperature - 20) - (humidity - 75) * -0.15
    rainfall_irrigation_gap = water - (rainfall * 3)
    stage_volume_deviation = (water - stage_baseline_liters) / stage_baseline_liters if stage_baseline_liters else 0

    row = {
        "water_volume_liters": water,
        "duration_minutes": duration,
        "temperature_c": temperature,
        "humidity_percent": humidity,
        "rainfall_mm": rainfall,
        "duration_volume_ratio": duration_volume_ratio,
        "temp_humidity_gap": temp_humidity_gap,
        "rainfall_irrigation_gap": rainfall_irrigation_gap,
        "stage_volume_deviation": stage_volume_deviation,
    }
    return pd.DataFrame([row])[FEATURE_COLUMNS]


@app.route("/health", methods=["GET"])
def health():
    return jsonify({
        "status": "ok" if model is not None else "degraded",
        "model_loaded": model is not None,
        "model_load_error": MODEL_LOAD_ERROR,
    })


@app.route("/api/irrigation/recommend", methods=["POST"])
def irrigation_recommend():
    """
    Expected JSON body:
    {
        "crop_stage": "fruiting",
        "temperature_c": 23.5,
        "humidity_percent": 68,
        "rainfall_mm": 2.0,
        "area_sqm": 250
    }
    """
    try:
        data = request.get_json(force=True)
        result = recommend_irrigation(
            crop_stage=data["crop_stage"],
            temperature_c=float(data["temperature_c"]),
            humidity_percent=float(data["humidity_percent"]),
            rainfall_mm=float(data.get("rainfall_mm", 0)),
            area_sqm=float(data.get("area_sqm", 250)),
        )
        return jsonify({"success": True, "data": result})
    except KeyError as e:
        return jsonify({"success": False, "error": f"Missing required field: {e}"}), 400
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500


@app.route("/api/fertigation/recommend", methods=["POST"])
def fertigation_recommend():
    """
    Expected JSON body:
    { "crop_stage": "flowering", "area_sqm": 250 }
    """
    try:
        data = request.get_json(force=True)
        result = recommend_fertigation(
            crop_stage=data["crop_stage"],
            area_sqm=float(data.get("area_sqm", 250)),
        )
        return jsonify({"success": True, "data": result})
    except KeyError as e:
        return jsonify({"success": False, "error": f"Missing required field: {e}"}), 400
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500


@app.route("/api/anomaly/detect", methods=["POST"])
def anomaly_detect():
    """
    Expected JSON body (one irrigation/weather record):
    {
        "crop_stage": "fruiting",
        "water_volume_liters": 410,
        "duration_minutes": 12,
        "temperature_c": 24,
        "humidity_percent": 60,
        "rainfall_mm": 1.5,
        "area_sqm": 250
    }
    """
    if model is None or scaler is None:
        return jsonify({
            "success": False,
            "error": "ML model not loaded on server. Run train_anomaly_model.py first.",
        }), 503

    try:
        data = request.get_json(force=True)
        crop_stage = data["crop_stage"]
        area_sqm = float(data.get("area_sqm", 250))
        stage_baseline_liters = STAGE_BASELINE_PER_SQM.get(crop_stage, 1.4) * area_sqm

        features_df = engineer_single_record_features(data, stage_baseline_liters)
        features_scaled = scaler.transform(features_df)

        raw_prediction = model.predict(features_scaled)[0]  # -1 = anomaly, 1 = normal
        anomaly_score = float(model.decision_function(features_scaled)[0])  # lower = more anomalous
        is_anomaly = bool(raw_prediction == -1)

        if is_anomaly:
            anomaly_type, explanation = classify_anomaly_type(data, anomaly_score, stage_baseline_liters)
        else:
            anomaly_type, explanation = "normal", "No anomaly detected. Farm behavior is within the expected range."

        return jsonify({
            "success": True,
            "data": {
                "is_anomaly": is_anomaly,
                "anomaly_score": round(anomaly_score, 4),
                "anomaly_type": anomaly_type,
                "explanation": explanation,
                "model_used": "Isolation Forest (scikit-learn)",
            }
        })
    except KeyError as e:
        return jsonify({"success": False, "error": f"Missing required field: {e}"}), 400
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500


@app.route("/api/efficiency/score", methods=["POST"])
def efficiency_score():
    """
    Expected JSON body:
    { "total_irrigation_liters": 15400, "total_yield_kg": 92.5 }
    """
    try:
        data = request.get_json(force=True)
        result = calculate_efficiency_score(
            total_irrigation_liters=float(data["total_irrigation_liters"]),
            total_yield_kg=float(data["total_yield_kg"]),
        )
        return jsonify({"success": True, "data": result})
    except KeyError as e:
        return jsonify({"success": False, "error": f"Missing required field: {e}"}), 400
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500


if __name__ == "__main__":
    # debug=True is fine for thesis/localhost demo; disable for any public deployment
    app.run(host="0.0.0.0", port=5000, debug=True)
