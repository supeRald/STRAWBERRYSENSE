<?php
/**
 * STRAWBERRYSENSE - API: Anomaly Detection
 * ----------------------------------------------------------------
 * Forwards a farm record (irrigation + weather snapshot) to the
 * Flask Isolation Forest model, stores the result in anomaly_logs,
 * and returns the result as JSON.
 *
 * Method: POST
 * Body: crop_stage, water_volume_liters, duration_minutes,
 *       temperature_c, humidity_percent, rainfall_mm, area_sqm,
 *       (optional) irrigation_id
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/ai_bridge.php';
require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$farm_id = current_farm_id();

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$required = ['crop_stage', 'water_volume_liters', 'duration_minutes', 'temperature_c', 'humidity_percent'];
foreach ($required as $field) {
    if (!isset($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => "Missing field: $field"]);
        exit;
    }
}

$payload = [
    'crop_stage' => $input['crop_stage'],
    'water_volume_liters' => (float)$input['water_volume_liters'],
    'duration_minutes' => (float)$input['duration_minutes'],
    'temperature_c' => (float)$input['temperature_c'],
    'humidity_percent' => (float)$input['humidity_percent'],
    'rainfall_mm' => (float)($input['rainfall_mm'] ?? 0),
    'area_sqm' => (float)($input['area_sqm'] ?? 250),
];

$result = call_ai_engine('/api/anomaly/detect', $payload);

if (!empty($result['success'])) {
    $conn = get_db_connection();
    $data = $result['data'];
    $related_irrigation_id = isset($input['irrigation_id']) ? (int)$input['irrigation_id'] : null;
    $is_anomaly_int = $data['is_anomaly'] ? 1 : 0;

    $stmt = $conn->prepare(
        "INSERT INTO anomaly_logs (farm_id, detected_date, related_irrigation_id, anomaly_score, is_anomaly, anomaly_type, explanation)
         VALUES (?, CURDATE(), ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        'iidiss',
        $farm_id,
        $related_irrigation_id,
        $data['anomaly_score'],
        $is_anomaly_int,
        $data['anomaly_type'],
        $data['explanation']
    );
    $stmt->execute();
    $stmt->close();

    log_ai_prediction($conn, $farm_id, 'anomaly_detection', $payload, $data, $data['model_used'], $data['anomaly_score']);
    $conn->close();
}

echo json_encode($result);
