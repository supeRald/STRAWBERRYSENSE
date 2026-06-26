<?php
/**
 * STRAWBERRYSENSE - API: Dashboard Summary
 * ----------------------------------------------------------------
 * Returns the data needed to populate the main dashboard:
 * latest weather, latest irrigation, latest fertigation,
 * recent anomalies, and current crop stage.
 *
 * Method: GET
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
$farm_id = current_farm_id();
$conn = get_db_connection();

function fetch_one(mysqli $conn, string $sql, int $farm_id): ?array {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $farm_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function fetch_all(mysqli $conn, string $sql, int $farm_id): array {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $farm_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

$farm = fetch_one($conn, "SELECT * FROM farm_data WHERE farm_id = ?", $farm_id);

$current_stage = fetch_one(
    $conn,
    "SELECT * FROM crop_stages WHERE farm_id = ? AND end_date IS NULL ORDER BY start_date DESC LIMIT 1",
    $farm_id
);

$latest_weather = fetch_one(
    $conn,
    "SELECT * FROM weather_data WHERE farm_id = ? ORDER BY record_date DESC LIMIT 1",
    $farm_id
);

$latest_irrigation = fetch_one(
    $conn,
    "SELECT * FROM irrigation_logs WHERE farm_id = ? ORDER BY record_date DESC, irrigation_id DESC LIMIT 1",
    $farm_id
);

$latest_fertigation = fetch_one(
    $conn,
    "SELECT * FROM fertilizer_logs WHERE farm_id = ? ORDER BY record_date DESC, fertilizer_id DESC LIMIT 1",
    $farm_id
);

$recent_anomalies = fetch_all(
    $conn,
    "SELECT * FROM anomaly_logs WHERE farm_id = ? AND is_anomaly = 1 ORDER BY detected_date DESC, anomaly_id DESC LIMIT 5",
    $farm_id
);

$anomaly_count_30d = fetch_one(
    $conn,
    "SELECT COUNT(*) AS cnt FROM anomaly_logs WHERE farm_id = ? AND is_anomaly = 1 AND detected_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
    $farm_id
);

$conn->close();

echo json_encode([
    'success' => true,
    'data' => [
        'farm' => $farm,
        'current_stage' => $current_stage,
        'latest_weather' => $latest_weather,
        'latest_irrigation' => $latest_irrigation,
        'latest_fertigation' => $latest_fertigation,
        'recent_anomalies' => $recent_anomalies,
        'anomaly_count_30d' => $anomaly_count_30d['cnt'] ?? 0,
    ]
]);
