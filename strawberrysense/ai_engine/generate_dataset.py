"""
STRAWBERRYSENSE
Synthetic Dataset Generator
----------------------------------------------------------------
Generates a realistic ~2 years (730+ days) daily dataset simulating:
- Weather (temperature, humidity, rainfall) for a Benguet highland climate
- Crop growth stage progression (seedling -> vegetative -> flowering -> fruiting -> harvest, cycling)
- Irrigation logs correlated with weather + crop stage
- Fertilizer logs correlated with crop stage
- Yield data during harvest periods
- Injected anomalies (~6% of rows) covering all 5 anomaly types required by the thesis spec

Output: ai_engine/data/strawberry_farm_dataset.csv

Run:
    python generate_dataset.py
"""
import os
import numpy as np
import pandas as pd
from datetime import datetime, timedelta

np.random.seed(42)

# ----------------------------------------------------------------
# CONFIG
# ----------------------------------------------------------------
NUM_DAYS = 730  # ~2 years of daily logs
START_DATE = datetime(2024, 6, 1)
FARM_ID = 1

# Crop stage cycle (days per stage), strawberries replanted/cycled roughly every ~150 days
STAGE_CYCLE = [
    ("seedling", 15),
    ("vegetative", 30),
    ("flowering", 20),
    ("fruiting", 60),
    ("harvest", 25),
]

# Base irrigation liters per sqm per day, by crop stage (drip irrigation, 250 sqm demo farm)
BASE_IRRIGATION_PER_STAGE = {
    "seedling": 0.8,
    "vegetative": 1.4,
    "flowering": 1.8,
    "fruiting": 2.2,
    "harvest": 1.6,
}

# Base fertilizer grams per application by stage (NPK varies by stage)
FERTILIZER_BY_STAGE = {
    "seedling": {"type": "Balanced Starter (14-14-14)", "npk": "14-14-14", "base_grams": 80},
    "vegetative": {"type": "High Nitrogen Grower (20-10-10)", "npk": "20-10-10", "base_grams": 150},
    "flowering": {"type": "Bloom Booster (10-30-20)", "npk": "10-30-20", "base_grams": 180},
    "fruiting": {"type": "Fruit Development (15-5-30)", "npk": "15-5-30", "base_grams": 220},
    "harvest": {"type": "Maintenance Feed (12-12-17)", "npk": "12-12-17", "base_grams": 100},
}

FARM_AREA_SQM = 250.0


def build_stage_sequence(num_days):
    """Cycle through the stage list repeatedly to cover num_days."""
    sequence = []
    while len(sequence) < num_days:
        for stage_name, length in STAGE_CYCLE:
            sequence.extend([stage_name] * length)
    return sequence[:num_days]


def simulate_weather(day_index, date):
    """
    Simulate Benguet highland tropical climate with seasonal variation.
    Philippines: wet season ~June-Nov, dry season ~Dec-May.
    Benguet highlands are cooler than lowlands (15-24C typical range).
    """
    month = date.month
    is_wet_season = month in [6, 7, 8, 9, 10, 11]

    # Seasonal temperature base (Benguet highland, cooler than lowland PH)
    seasonal_temp = 19.5 + 2.5 * np.sin((day_index / 365.0) * 2 * np.pi)
    temperature = np.random.normal(seasonal_temp, 1.8)
    temperature = np.clip(temperature, 12.0, 28.0)

    # Humidity higher in wet season
    base_humidity = 82 if is_wet_season else 68
    humidity = np.random.normal(base_humidity, 6)
    humidity = np.clip(humidity, 40, 99)

    # Rainfall: frequent + heavier in wet season, sparse in dry season
    if is_wet_season:
        rainfall = max(0, np.random.exponential(8.0) - 1.5)
        if np.random.random() < 0.15:  # occasional heavy rain event
            rainfall += np.random.uniform(20, 60)
    else:
        rainfall = max(0, np.random.exponential(1.2) - 0.8)

    solar_radiation = np.clip(np.random.normal(18 if is_wet_season else 22, 4), 5, 30)
    wind_speed = np.clip(np.random.normal(8, 3), 1, 25)

    return round(temperature, 2), round(humidity, 2), round(rainfall, 2), round(solar_radiation, 2), round(wind_speed, 2)


def simulate_irrigation(stage, temperature, humidity, rainfall):
    """
    Irrigation logic: higher temp/lower humidity -> more water needed.
    Rainfall reduces irrigation need (rule-based logic mirrors what the
    PHP/Flask rule engine will also use at inference time).
    """
    base = BASE_IRRIGATION_PER_STAGE[stage] * FARM_AREA_SQM  # liters/day baseline

    temp_factor = 1.0 + max(0, (temperature - 20) * 0.035)
    humidity_factor = 1.0 + max(0, (70 - humidity) * 0.01)
    rainfall_offset = min(rainfall * 1.8, base * 0.85)  # rain substitutes for irrigation, capped

    water_volume = base * temp_factor * humidity_factor - rainfall_offset
    water_volume = max(water_volume, base * 0.15)  # minimum residual irrigation
    water_volume += np.random.normal(0, base * 0.05)  # small natural noise
    water_volume = max(water_volume, 5.0)

    # Convert liters to duration assuming drip system flow rate ~8 L/min for whole farm
    duration_minutes = water_volume / 8.0

    return round(water_volume, 2), round(duration_minutes, 1)


def simulate_fertilizer(stage, day_index):
    """Fertilizer applied roughly every 7 days, amount varies slightly with stage."""
    info = FERTILIZER_BY_STAGE[stage]
    applied_today = (day_index % 7 == 0)
    if not applied_today:
        return None
    amount = info["base_grams"] * np.random.uniform(0.9, 1.1)
    return info["type"], info["npk"], round(amount, 2)


def simulate_yield(stage, day_index):
    """Yield recorded only during harvest stage, roughly every 3 days."""
    if stage != "harvest":
        return None
    if day_index % 3 != 0:
        return None
    base_yield = np.random.normal(4.2, 1.0)  # kg per harvest pick, 250 sqm demo plot
    base_yield = max(base_yield, 0.3)
    grade = np.random.choice(["A", "B", "C"], p=[0.65, 0.27, 0.08])
    return round(base_yield, 2), grade


def inject_anomaly(row, anomaly_type):
    """
    Mutate a row to reflect a specific anomaly type, and return
    a label + explanation for ground-truth reference (used for
    evaluation only -- the unsupervised model does NOT see these labels).
    """
    if anomaly_type == "abnormal_irrigation_volume":
        row["water_volume_liters"] *= np.random.uniform(2.5, 4.0)
        row["duration_minutes"] = row["water_volume_liters"] / 8.0
        explanation = "Irrigation volume far exceeds the expected range for this crop stage and weather condition."

    elif anomaly_type == "possible_water_leakage":
        # Water used is high despite low duration -> implies leakage, not legitimate irrigation
        row["water_volume_liters"] *= np.random.uniform(1.8, 2.5)
        row["duration_minutes"] *= np.random.uniform(0.4, 0.6)
        explanation = "High water volume recorded against an unusually short irrigation duration, consistent with a possible leak in the drip line."

    elif anomaly_type == "possible_pump_failure":
        row["water_volume_liters"] *= np.random.uniform(0.05, 0.2)
        row["duration_minutes"] *= np.random.uniform(0.05, 0.2)
        explanation = "Irrigation volume and duration dropped sharply below the expected minimum, consistent with a pump or system failure."

    elif anomaly_type == "sensor_inconsistency":
        # Temperature/humidity reading wildly inconsistent with rainfall and season
        row["temperature_c"] = round(np.random.uniform(32, 40), 2)
        row["humidity_percent"] = round(np.random.uniform(15, 25), 2)
        explanation = "Recorded temperature and humidity values are inconsistent with seasonal norms and rainfall, suggesting sensor or data-entry error."

    elif anomaly_type == "climate_irrigation_mismatch":
        # Heavy rainfall but irrigation still applied at near-normal/high volume
        row["rainfall_mm"] = round(np.random.uniform(35, 70), 2)
        row["water_volume_liters"] *= np.random.uniform(1.3, 1.8)
        row["duration_minutes"] = row["water_volume_liters"] / 8.0
        explanation = "Significant rainfall was recorded on this date, yet irrigation volume remained high, indicating inefficient or unnecessary water use."

    else:
        explanation = "Normal"

    return row, explanation


def main():
    stage_sequence = build_stage_sequence(NUM_DAYS)
    rows = []

    # Decide anomaly placement up front: ~6% of rows, evenly spread across 5 types
    anomaly_types = [
        "abnormal_irrigation_volume",
        "possible_water_leakage",
        "possible_pump_failure",
        "sensor_inconsistency",
        "climate_irrigation_mismatch",
    ]
    num_anomalies = int(NUM_DAYS * 0.06)
    anomaly_indices = sorted(np.random.choice(range(30, NUM_DAYS), size=num_anomalies, replace=False))
    anomaly_map = {idx: anomaly_types[i % len(anomaly_types)] for i, idx in enumerate(anomaly_indices)}

    for day_index in range(NUM_DAYS):
        date = START_DATE + timedelta(days=day_index)
        stage = stage_sequence[day_index]

        temperature, humidity, rainfall, solar, wind = simulate_weather(day_index, date)
        water_volume, duration = simulate_irrigation(stage, temperature, humidity, rainfall)
        fert = simulate_fertilizer(stage, day_index)
        yld = simulate_yield(stage, day_index)

        row = {
            "farm_id": FARM_ID,
            "record_date": date.strftime("%Y-%m-%d"),
            "crop_stage": stage,
            "temperature_c": temperature,
            "humidity_percent": humidity,
            "rainfall_mm": rainfall,
            "solar_radiation": solar,
            "wind_speed_kph": wind,
            "water_volume_liters": water_volume,
            "duration_minutes": duration,
            "fertilizer_type": fert[0] if fert else None,
            "npk_ratio": fert[1] if fert else None,
            "fertilizer_grams": fert[2] if fert else None,
            "yield_kg": yld[0] if yld else None,
            "fruit_quality_grade": yld[1] if yld else None,
            "is_anomaly_ground_truth": 0,
            "anomaly_type_ground_truth": "normal",
        }

        if day_index in anomaly_map:
            row, explanation = inject_anomaly(row, anomaly_map[day_index])
            row["is_anomaly_ground_truth"] = 1
            row["anomaly_type_ground_truth"] = anomaly_map[day_index]
            row["anomaly_explanation_ground_truth"] = explanation
        else:
            row["anomaly_explanation_ground_truth"] = "Normal"

        rows.append(row)

    df = pd.DataFrame(rows)
    output_path = os.path.join("data", "strawberry_farm_dataset.csv")
    df.to_csv(output_path, index=False)
    print(f"Generated {len(df)} rows -> {output_path}")
    print(f"Injected anomalies: {num_anomalies} ({num_anomalies/NUM_DAYS*100:.1f}% of rows)")
    print(df["anomaly_type_ground_truth"].value_counts())


if __name__ == "__main__":
    main()
