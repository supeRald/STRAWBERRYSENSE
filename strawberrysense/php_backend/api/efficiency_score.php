<?php
/**
 * STRAWBERRYSENSE - API: Water Use Efficiency Score
 * ----------------------------------------------------------------
 * Aggregates irrigation_logs and yield_data for the current farm
 * over a given date range, sends totals to the AI Engine for
 * scoring, and returns the result as JSON.
 *
 * Method: GET
 * Query params: start_date=YYYY-MM-DD, end_date=YYYY-MM-DD (optional, default = last 30 days)
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/ai_bridge.php';
require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$farm_id = current_farm_id();

$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$conn = get_db_connection();

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(water_volume_liters), 0) AS total_liters
     FROM irrigation_logs
     WHERE farm_id = ? AND record_date BETWEEN ? AND ?"
);
$stmt->bind_param('iss', $farm_id, $start_date, $end_date);
$stmt->execute();
$total_liters = $stmt->get_result()->fetch_assoc()['total_liters'];
$stmt->close();

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(yield_kg), 0) AS total_yield
     FROM yield_data
     WHERE farm_id = ? AND harvest_date BETWEEN ? AND ?"
);
$stmt->bind_param('iss', $farm_id, $start_date, $end_date);
$stmt->execute();
$total_yield = $stmt->get_result()->fetch_assoc()['total_yield'];
$stmt->close();

$payload = [
    'total_irrigation_liters' => (float)$total_liters,
    'total_yield_kg' => (float)$total_yield,
];

$result = call_ai_engine('/api/efficiency/score', $payload);

if (!empty($result['success'])) {
    log_ai_prediction($conn, $farm_id, 'efficiency_score', $payload, $result['data'], 'Rule-Based Engine', null);
}

$conn->close();

$result['date_range'] = ['start' => $start_date, 'end' => $end_date];
echo json_encode($result);
