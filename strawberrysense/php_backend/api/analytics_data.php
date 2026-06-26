<?php
/**
 * STRAWBERRYSENSE - API: Analytics Data
 * ----------------------------------------------------------------
 * Returns time-series data for the Analytics page charts:
 * irrigation trends, yield trends, and anomaly frequency.
 *
 * Method: GET
 * Query params: days=90 (optional, default 90)
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$farm_id = current_farm_id();
$days = isset($_GET['days']) ? (int)$_GET['days'] : 90;

$conn = get_db_connection();

$stmt = $conn->prepare(
    "SELECT record_date, SUM(water_volume_liters) AS total_liters
     FROM irrigation_logs
     WHERE farm_id = ? AND record_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
     GROUP BY record_date ORDER BY record_date ASC"
);
$stmt->bind_param('ii', $farm_id, $days);
$stmt->execute();
$irrigation_trend = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare(
    "SELECT harvest_date, SUM(yield_kg) AS total_yield
     FROM yield_data
     WHERE farm_id = ? AND harvest_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
     GROUP BY harvest_date ORDER BY harvest_date ASC"
);
$stmt->bind_param('ii', $farm_id, $days);
$stmt->execute();
$yield_trend = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare(
    "SELECT anomaly_type, COUNT(*) AS count
     FROM anomaly_logs
     WHERE farm_id = ? AND is_anomaly = 1 AND detected_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
     GROUP BY anomaly_type ORDER BY count DESC"
);
$stmt->bind_param('ii', $farm_id, $days);
$stmt->execute();
$anomaly_breakdown = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();

echo json_encode([
    'success' => true,
    'data' => [
        'irrigation_trend' => $irrigation_trend,
        'yield_trend' => $yield_trend,
        'anomaly_breakdown' => $anomaly_breakdown,
    ]
]);
