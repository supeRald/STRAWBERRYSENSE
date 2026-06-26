<?php
/**
 * STRAWBERRYSENSE - API: CSV Upload
 * ----------------------------------------------------------------
 * Accepts a CSV file of historical irrigation/weather/yield logs
 * and bulk-inserts it into the database. Expected CSV columns
 * match the synthetic dataset generator output:
 *
 * record_date,crop_stage,temperature_c,humidity_percent,rainfall_mm,
 * water_volume_liters,duration_minutes,yield_kg,fruit_quality_grade
 *
 * Method: POST (multipart/form-data with field name "csv_file")
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$farm_id = current_farm_id();

if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No valid CSV file uploaded.']);
    exit;
}

$file_path = $_FILES['csv_file']['tmp_name'];
$handle = fopen($file_path, 'r');
if ($handle === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not read uploaded file.']);
    exit;
}

$header = fgetcsv($handle);
$header = array_map('trim', $header);

$conn = get_db_connection();
$inserted_weather = 0;
$inserted_irrigation = 0;
$inserted_yield = 0;
$skipped = 0;

$stmt_weather = $conn->prepare(
    "INSERT IGNORE INTO weather_data (farm_id, record_date, temperature_c, humidity_percent, rainfall_mm, source)
     VALUES (?, ?, ?, ?, ?, 'manual')"
);
$stmt_irrigation = $conn->prepare(
    "INSERT INTO irrigation_logs (farm_id, record_date, crop_stage, water_volume_liters, duration_minutes, is_ai_recommended)
     VALUES (?, ?, ?, ?, ?, 0)"
);
$stmt_yield = $conn->prepare(
    "INSERT INTO yield_data (farm_id, harvest_date, yield_kg, fruit_quality_grade)
     VALUES (?, ?, ?, ?)"
);

while (($row = fgetcsv($handle)) !== false) {
    $record = array_combine($header, $row);
    if ($record === false) { $skipped++; continue; }

    $record_date = $record['record_date'] ?? null;
    if (!$record_date) { $skipped++; continue; }

    // Weather
    if (isset($record['temperature_c'], $record['humidity_percent'])) {
        $temp = (float)$record['temperature_c'];
        $humidity = (float)$record['humidity_percent'];
        $rainfall = (float)($record['rainfall_mm'] ?? 0);
        $stmt_weather->bind_param('isddd', $farm_id, $record_date, $temp, $humidity, $rainfall);
        if ($stmt_weather->execute()) $inserted_weather++;
    }

    // Irrigation
    if (isset($record['water_volume_liters'], $record['crop_stage']) && $record['water_volume_liters'] !== '') {
        $stage = $record['crop_stage'];
        $volume = (float)$record['water_volume_liters'];
        $duration = (float)($record['duration_minutes'] ?? ($volume / 8));
        $stmt_irrigation->bind_param('issdd', $farm_id, $record_date, $stage, $volume, $duration);
        if ($stmt_irrigation->execute()) $inserted_irrigation++;
    }

    // Yield (optional column, often blank in daily logs)
    if (isset($record['yield_kg']) && $record['yield_kg'] !== '') {
        $yield_kg = (float)$record['yield_kg'];
        $grade = $record['fruit_quality_grade'] ?? 'A';
        $stmt_yield->bind_param('isds', $farm_id, $record_date, $yield_kg, $grade);
        if ($stmt_yield->execute()) $inserted_yield++;
    }
}

fclose($handle);
$stmt_weather->close();
$stmt_irrigation->close();
$stmt_yield->close();
$conn->close();

echo json_encode([
    'success' => true,
    'message' => 'CSV import complete.',
    'summary' => [
        'weather_rows_inserted' => $inserted_weather,
        'irrigation_rows_inserted' => $inserted_irrigation,
        'yield_rows_inserted' => $inserted_yield,
        'rows_skipped' => $skipped,
    ]
]);
