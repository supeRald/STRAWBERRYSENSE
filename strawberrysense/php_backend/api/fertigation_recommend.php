<?php
/**
 * STRAWBERRYSENSE - API: Fertigation Recommendation
 * Method: POST   Body: crop_stage, area_sqm
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/ai_bridge.php';
require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$farm_id = current_farm_id();

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if (!isset($input['crop_stage'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing field: crop_stage']);
    exit;
}

$payload = [
    'crop_stage' => $input['crop_stage'],
    'area_sqm' => (float)($input['area_sqm'] ?? 250),
];

$result = call_ai_engine('/api/fertigation/recommend', $payload);

if (!empty($result['success'])) {
    $conn = get_db_connection();
    $data = $result['data'];

    $stmt = $conn->prepare(
        "INSERT INTO fertilizer_logs (farm_id, record_date, crop_stage, fertilizer_type, npk_ratio, amount_grams, application_method, is_ai_recommended)
         VALUES (?, CURDATE(), ?, ?, ?, ?, ?, 1)"
    );
    $stmt->bind_param(
        'isssds',
        $farm_id,
        $data['crop_stage'],
        $data['fertilizer_type'],
        $data['npk_ratio'],
        $data['recommended_grams'],
        $data['application_method']
    );
    $stmt->execute();
    $stmt->close();

    log_ai_prediction($conn, $farm_id, 'fertigation', $payload, $data, 'Rule-Based Engine', null);
    $conn->close();
}

echo json_encode($result);
