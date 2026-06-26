<?php
/**
 * STRAWBERRYSENSE - API: Manual Data Input
 * ----------------------------------------------------------------
 * Accepts manual entry of weather and/or yield data from the
 * Data Input page form.
 *
 * Method: POST
 * Body: data_type ('weather'|'yield'), plus relevant fields
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$farm_id = current_farm_id();
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if (!isset($input['data_type'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing field: data_type']);
    exit;
}

$conn = get_db_connection();

try {
    if ($input['data_type'] === 'weather') {
        $stmt = $conn->prepare(
            "INSERT INTO weather_data (farm_id, record_date, temperature_c, humidity_percent, rainfall_mm, solar_radiation, wind_speed_kph, source)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'manual')
             ON DUPLICATE KEY UPDATE temperature_c=VALUES(temperature_c), humidity_percent=VALUES(humidity_percent), rainfall_mm=VALUES(rainfall_mm)"
        );
        $record_date = $input['record_date'] ?? date('Y-m-d');
        $temp = (float)$input['temperature_c'];
        $humidity = (float)$input['humidity_percent'];
        $rainfall = (float)($input['rainfall_mm'] ?? 0);
        $solar = isset($input['solar_radiation']) ? (float)$input['solar_radiation'] : null;
        $wind = isset($input['wind_speed_kph']) ? (float)$input['wind_speed_kph'] : null;

        $stmt->bind_param('isddddd', $farm_id, $record_date, $temp, $humidity, $rainfall, $solar, $wind);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['success' => true, 'message' => 'Weather data saved.']);

    } elseif ($input['data_type'] === 'yield') {
        $stmt = $conn->prepare(
            "INSERT INTO yield_data (farm_id, harvest_date, yield_kg, fruit_quality_grade, notes)
             VALUES (?, ?, ?, ?, ?)"
        );
        $harvest_date = $input['harvest_date'] ?? date('Y-m-d');
        $yield_kg = (float)$input['yield_kg'];
        $grade = $input['fruit_quality_grade'] ?? 'A';
        $notes = $input['notes'] ?? '';

        $stmt->bind_param('isdss', $farm_id, $harvest_date, $yield_kg, $grade, $notes);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['success' => true, 'message' => 'Yield data saved.']);

    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid data_type. Use "weather" or "yield".']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
