-- ============================================================
-- SMART STRAWBERRYSENSE
-- AI-Based Agricultural Decision Support System
-- Database Schema (MySQL / MariaDB - compatible with XAMPP)
-- ============================================================

DROP DATABASE IF EXISTS strawberrysense_db;
CREATE DATABASE strawberrysense_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE strawberrysense_db;

-- ------------------------------------------------------------
-- 1. USERS
-- Farm managers / agronomists / admin who use the web system
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'farm_manager', 'agronomist') NOT NULL DEFAULT 'farm_manager',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. FARM_DATA
-- Master record of each farm plot / strawberry bed being monitored
-- ------------------------------------------------------------
CREATE TABLE farm_data (
    farm_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    farm_name VARCHAR(100) NOT NULL,
    location VARCHAR(150) DEFAULT 'Benguet, Philippines',
    area_sqm DECIMAL(10,2) NOT NULL DEFAULT 100.00,
    strawberry_variety VARCHAR(100) DEFAULT 'Sweet Charlie',
    soil_type ENUM('loam', 'sandy_loam', 'clay_loam', 'silt_loam') DEFAULT 'sandy_loam',
    irrigation_system ENUM('drip', 'sprinkler', 'manual') DEFAULT 'drip',
    date_established DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. CROP_STAGES
-- Growth stage reference + the active stage log per farm over time
-- ------------------------------------------------------------
CREATE TABLE crop_stages (
    stage_id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT NOT NULL,
    stage_name ENUM('seedling', 'vegetative', 'flowering', 'fruiting', 'harvest') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    notes VARCHAR(255),
    FOREIGN KEY (farm_id) REFERENCES farm_data(farm_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. WEATHER_DATA
-- Daily weather logs (manual entry or mock/weather-API sourced)
-- ------------------------------------------------------------
CREATE TABLE weather_data (
    weather_id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT NOT NULL,
    record_date DATE NOT NULL,
    temperature_c DECIMAL(5,2) NOT NULL,
    humidity_percent DECIMAL(5,2) NOT NULL,
    rainfall_mm DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    solar_radiation DECIMAL(6,2) DEFAULT NULL,
    wind_speed_kph DECIMAL(5,2) DEFAULT NULL,
    source ENUM('manual', 'api', 'simulated') DEFAULT 'simulated',
    FOREIGN KEY (farm_id) REFERENCES farm_data(farm_id) ON DELETE CASCADE,
    UNIQUE KEY uq_farm_date (farm_id, record_date)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. IRRIGATION_LOGS
-- Actual / recommended irrigation events per day
-- ------------------------------------------------------------
CREATE TABLE irrigation_logs (
    irrigation_id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT NOT NULL,
    record_date DATE NOT NULL,
    crop_stage VARCHAR(30) NOT NULL,
    water_volume_liters DECIMAL(8,2) NOT NULL,
    duration_minutes INT NOT NULL,
    recommended_liters DECIMAL(8,2) DEFAULT NULL,
    method ENUM('drip', 'sprinkler', 'manual') DEFAULT 'drip',
    is_ai_recommended TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farm_id) REFERENCES farm_data(farm_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. FERTILIZER_LOGS
-- Fertigation application history
-- ------------------------------------------------------------
CREATE TABLE fertilizer_logs (
    fertilizer_id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT NOT NULL,
    record_date DATE NOT NULL,
    crop_stage VARCHAR(30) NOT NULL,
    fertilizer_type VARCHAR(100) NOT NULL,
    npk_ratio VARCHAR(20) DEFAULT NULL,
    amount_grams DECIMAL(8,2) NOT NULL,
    application_method ENUM('fertigation', 'foliar', 'soil_application') DEFAULT 'fertigation',
    is_ai_recommended TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farm_id) REFERENCES farm_data(farm_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. YIELD_DATA
-- Harvest output used for water-use-efficiency analysis
-- ------------------------------------------------------------
CREATE TABLE yield_data (
    yield_id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT NOT NULL,
    harvest_date DATE NOT NULL,
    yield_kg DECIMAL(8,2) NOT NULL,
    fruit_quality_grade ENUM('A', 'B', 'C') DEFAULT 'A',
    notes VARCHAR(255),
    FOREIGN KEY (farm_id) REFERENCES farm_data(farm_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. ANOMALY_LOGS
-- Output of the Isolation Forest anomaly detection module
-- ------------------------------------------------------------
CREATE TABLE anomaly_logs (
    anomaly_id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT NOT NULL,
    detected_date DATE NOT NULL,
    related_irrigation_id INT DEFAULT NULL,
    anomaly_score DECIMAL(6,4) NOT NULL,
    is_anomaly TINYINT(1) NOT NULL,
    anomaly_type ENUM(
        'abnormal_irrigation_volume',
        'possible_water_leakage',
        'possible_pump_failure',
        'sensor_inconsistency',
        'climate_irrigation_mismatch',
        'yield_deviation_risk',
        'normal'
    ) NOT NULL DEFAULT 'normal',
    explanation TEXT,
    reviewed_by_user TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farm_id) REFERENCES farm_data(farm_id) ON DELETE CASCADE,
    FOREIGN KEY (related_irrigation_id) REFERENCES irrigation_logs(irrigation_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. AI_PREDICTIONS
-- Generic log of every AI engine call (irrigation, fertigation, anomaly)
-- Useful for thesis evidence / audit trail of system performance
-- ------------------------------------------------------------
CREATE TABLE ai_predictions (
    prediction_id INT AUTO_INCREMENT PRIMARY KEY,
    farm_id INT NOT NULL,
    prediction_type ENUM('irrigation', 'fertigation', 'anomaly_detection', 'efficiency_score') NOT NULL,
    input_payload JSON DEFAULT NULL,
    output_payload JSON DEFAULT NULL,
    model_used VARCHAR(100) DEFAULT NULL,
    confidence_or_score DECIMAL(6,4) DEFAULT NULL,
    request_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farm_id) REFERENCES farm_data(farm_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Seed data: one demo admin account + one demo farm
-- Password for demo account is "admin123" (hashed below with bcrypt)
-- ------------------------------------------------------------
INSERT INTO users (full_name, email, password_hash, role) VALUES
('Demo Administrator', 'admin@strawberrysense.local', '$2y$10$sLIQM.ND4AFE7dnPXjKEyOLkvvYWMtBdpO4.ygGVldmmv96UtM1a6', 'admin');

INSERT INTO farm_data (user_id, farm_name, location, area_sqm, strawberry_variety, soil_type, irrigation_system, date_established) VALUES
(1, 'Sibuyao Demo Farm', 'Sibuyao, Torrijos, Marinduque, Philippines', 250.00, 'Sweet Charlie', 'sandy_loam', 'drip', '2024-01-15');

INSERT INTO crop_stages (farm_id, stage_name, start_date, end_date, notes) VALUES
(1, 'fruiting', '2026-05-01', NULL, 'Current active stage as of system demo');
