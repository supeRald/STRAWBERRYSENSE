<?php
/**
 * STRAWBERRYSENSE - API: Irrigation Recommendation
 * ----------------------------------------------------------------
 * Accepts farm conditions, forwards to Flask AI Engine, stores the
 * recommendation in irrigation_logs, and returns the result as JSON.
 *
 * Method: POST
 * Body (JSON or form-encoded):
 *   crop_stage, temperature_c, humidity_percent, rainfall_mm, area_sqm
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/ai_bridge.php';
require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$farm_id = current_farm_id();

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$required = ['crop_stage', 'temperature_c', 'humidity_percent', 'area_sqm'];
foreach ($required as $field) {
    if (!isset($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => "Missing field: $field"]);
        exit;
    }
}

$payload = [
    'crop_stage' => $input['crop_stage'],
    'temperature_c' => (float)$input['temperature_c'],
    'humidity_percent' => (float)$input['humidity_percent'],
    'rainfall_mm' => (float)($input['rainfall_mm'] ?? 0),
    'area_sqm' => (float)$input['area_sqm'],
];

$result = call_ai_engine('/api/irrigation/recommend', $payload);

if (!empty($result['success'])) {
    $conn = get_db_connection();
    $data = $result['data'];

    // Store as an AI-recommended irrigation log entry
    $stmt = $conn->prepare(
        "INSERT INTO irrigation_logs (farm_id, record_date, crop_stage, water_volume_liters, duration_minutes, recommended_liters, method, is_ai_recommended)
         VALUES (?, CURDATE(), ?, ?, ?, ?, ?, 1)"
    );
    $stmt->bind_param(
        'isddds',
        $farm_id,
        $data['crop_stage'],
        $data['recommended_liters'],
        $data['recommended_duration_minutes'],
        $data['recommended_liters'],
        $data['method']
    );
    $stmt->execute();
    $stmt->close();

    log_ai_prediction($conn, $farm_id, 'irrigation', $payload, $data, 'Rule-Based Engine', null);
    $conn->close();
}

echo json_encode($result);
