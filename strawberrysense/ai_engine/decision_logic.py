"""
STRAWBERRYSENSE
Rule-Based Decision Logic Engine
----------------------------------------------------------------
Handles:
  1. Irrigation recommendation        (rule-based, transparent thresholds)
  2. Fertigation recommendation       (rule-based, crop-stage driven)
  3. Anomaly TYPE classification      (post-hoc explanation for ML flags)
  4. Water-use efficiency scoring

Design rationale:
    Irrigation/fertigation use RULE-BASED logic (not ML regression) because:
      (a) it is fully transparent and explainable to a non-technical farmer,
      (b) it does not require large amounts of historical yield-irrigation
          training data, which a single demo farm cannot realistically supply,
      (c) it provides a safe, auditable fallback
    Anomaly DETECTION is the system's ML novelty and uses Isolation Forest
    (see train_anomaly_model.py / ml_engine.py), because anomalies are
    rare, varied, and not easily captured by fixed thresholds alone.
"""

from datetime import datetime

# Baseline irrigation liters per sqm per day, by crop stage (drip irrigation)
BASE_IRRIGATION_PER_SQM = {
    "seedling": 0.8,
    "vegetative": 1.4,
    "flowering": 1.8,
    "fruiting": 2.2,
    "harvest": 1.6,
}

FERTILIZER_BY_STAGE = {
    "seedling": {"type": "Balanced Starter (14-14-14)", "npk": "14-14-14", "base_grams_per_100sqm": 32},
    "vegetative": {"type": "High Nitrogen Grower (20-10-10)", "npk": "20-10-10", "base_grams_per_100sqm": 60},
    "flowering": {"type": "Bloom Booster (10-30-20)", "npk": "10-30-20", "base_grams_per_100sqm": 72},
    "fruiting": {"type": "Fruit Development (15-5-30)", "npk": "15-5-30", "base_grams_per_100sqm": 88},
    "harvest": {"type": "Maintenance Feed (12-12-17)", "npk": "12-12-17", "base_grams_per_100sqm": 40},
}

VALID_STAGES = list(BASE_IRRIGATION_PER_SQM.keys())


def recommend_irrigation(crop_stage: str, temperature_c: float, humidity_percent: float,
                          rainfall_mm: float, area_sqm: float) -> dict:
    """
    Rule-based irrigation recommendation.
    Mirrors the logic used to generate the synthetic training data so that
    the Isolation Forest's notion of "normal" matches what this engine
    actually recommends.
    """
    if crop_stage not in BASE_IRRIGATION_PER_SQM:
        crop_stage = "vegetative"  # safe fallback

    base = BASE_IRRIGATION_PER_SQM[crop_stage] * area_sqm

    temp_factor = 1.0 + max(0, (temperature_c - 20) * 0.035)
    humidity_factor = 1.0 + max(0, (70 - humidity_percent) * 0.01)
    rainfall_offset = min(rainfall_mm * 1.8, base * 0.85)

    water_volume = base * temp_factor * humidity_factor - rainfall_offset
    water_volume = max(water_volume, base * 0.15)

    duration_minutes = water_volume / 8.0  # assumed drip flow rate: 8 L/min for whole farm

    # Human-readable rationale -- important for thesis defense ("explainability")
    reasons = []
    if temperature_c > 24:
        reasons.append(f"elevated temperature ({temperature_c}°C) increases evapotranspiration")
    if humidity_percent < 65:
        reasons.append(f"low humidity ({humidity_percent}%) increases plant water demand")
    if rainfall_mm > 5:
        reasons.append(f"recent rainfall ({rainfall_mm}mm) reduces supplemental irrigation need")
    if not reasons:
        reasons.append("conditions are within normal range for this crop stage")

    return {
        "crop_stage": crop_stage,
        "recommended_liters": round(water_volume, 2),
        "recommended_duration_minutes": round(duration_minutes, 1),
        "method": "drip",
        "rationale": "; ".join(reasons).capitalize(),
    }


def recommend_fertigation(crop_stage: str, area_sqm: float) -> dict:
    """Rule-based fertigation recommendation driven by crop growth stage."""
    if crop_stage not in FERTILIZER_BY_STAGE:
        crop_stage = "vegetative"

    info = FERTILIZER_BY_STAGE[crop_stage]
    amount_grams = info["base_grams_per_100sqm"] * (area_sqm / 100.0)

    return {
        "crop_stage": crop_stage,
        "fertilizer_type": info["type"],
        "npk_ratio": info["npk"],
        "recommended_grams": round(amount_grams, 1),
        "application_method": "fertigation",
        "frequency": "Every 7 days during this stage",
    }


def classify_anomaly_type(record: dict, anomaly_score: float, stage_baseline_liters: float) -> tuple:
    """
    Given a record already flagged anomalous by Isolation Forest, determine
    the MOST LIKELY explanation/type using interpretable post-hoc rules.
    This keeps the ML model itself simple (binary anomaly/normal) while
    still satisfying the thesis requirement for typed, explained alerts.

    Returns: (anomaly_type, explanation)
    """
    water = record.get("water_volume_liters", 0)
    duration = record.get("duration_minutes", 0.01) or 0.01
    rainfall = record.get("rainfall_mm", 0)
    temperature = record.get("temperature_c", 20)
    humidity = record.get("humidity_percent", 75)

    ratio = water / duration

    # Pump failure: both volume and duration collapse near zero
    if water < stage_baseline_liters * 0.25 and duration < (stage_baseline_liters / 8.0) * 0.25:
        return ("possible_pump_failure",
                f"Recorded irrigation volume ({water}L) and duration ({duration} min) are far below "
                f"the expected minimum for this crop stage, consistent with a pump or system failure.")

    # Water leakage: high volume relative to a short duration (abnormal flow rate)
    if ratio > 12 and water > stage_baseline_liters * 1.2:
        return ("possible_water_leakage",
                f"Water volume ({water}L) is high relative to the irrigation duration ({duration} min), "
                f"implying a flow rate inconsistent with normal drip operation. This may indicate a leak.")

    # Climate-irrigation mismatch: heavy rain but irrigation stayed high
    if rainfall > 25 and water > stage_baseline_liters * 0.9:
        return ("climate_irrigation_mismatch",
                f"Significant rainfall ({rainfall}mm) was recorded, yet irrigation volume ({water}L) remained "
                f"high, indicating inefficient or unnecessary water use.")

    # Sensor inconsistency: temperature/humidity combination atypical for the region
    if temperature > 30 and humidity < 35:
        return ("sensor_inconsistency",
                f"Temperature ({temperature}°C) and humidity ({humidity}%) readings are inconsistent with "
                f"typical highland conditions, suggesting a possible sensor or data-entry error.")

    # Abnormal irrigation volume (general catch-all: volume far from baseline)
    if water > stage_baseline_liters * 1.8:
        return ("abnormal_irrigation_volume",
                f"Irrigation volume ({water}L) substantially exceeds the expected range "
                f"({round(stage_baseline_liters,1)}L baseline) for this crop stage and weather condition.")

    # Fallback: yield deviation risk (flagged by the model but no clear water/weather cause —
    # may indicate a downstream risk to crop yield worth monitoring)
    return ("yield_deviation_risk",
            f"This record was statistically flagged as unusual (anomaly score: {round(anomaly_score, 4)}) "
            f"without a clear irrigation or weather cause. Recommend manual inspection; "
            f"may indicate a developing risk to crop yield.")


def calculate_efficiency_score(total_irrigation_liters: float, total_yield_kg: float) -> dict:
    """
    Water Use Efficiency (WUE) = yield (kg) per 1000 liters of water applied.
    A simple, explainable metric appropriate for SDG 6 framing in the thesis.
    """
    if total_irrigation_liters <= 0:
        return {"efficiency_score": 0, "wue_kg_per_kiloliter": 0, "rating": "Insufficient data"}

    wue = (total_yield_kg / total_irrigation_liters) * 1000  # kg per 1000L

    if wue >= 8:
        rating = "Excellent"
    elif wue >= 5:
        rating = "Good"
    elif wue >= 2.5:
        rating = "Fair"
    else:
        rating = "Needs Improvement"

    return {
        "wue_kg_per_kiloliter": round(wue, 3),
        "total_irrigation_liters": round(total_irrigation_liters, 2),
        "total_yield_kg": round(total_yield_kg, 2),
        "rating": rating,
    }
