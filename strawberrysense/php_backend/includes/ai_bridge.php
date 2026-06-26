<?php
/**
 * STRAWBERRYSENSE
 * AI Engine Bridge
 * ----------------------------------------------------------------
 * Wraps cURL calls from the PHP web system to the Flask AI Engine.
 * This is the integration point described in the system architecture:
 *
 *   PHP (this file) --HTTP POST JSON--> Flask API --> ML/rule logic --> JSON response
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Sends a POST request with a JSON body to the Flask AI Engine.
 *
 * @param string $endpoint e.g. '/api/irrigation/recommend'
 * @param array  $payload  associative array to send as JSON
 * @return array decoded JSON response, or an error array on failure
 */
function call_ai_engine(string $endpoint, array $payload): array {
    $url = AI_ENGINE_URL . $endpoint;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return [
            'success' => false,
            'error' => "Could not reach AI Engine at $url. Is Flask running (python app.py)? Detail: $curl_error"
        ];
    }

    $decoded = json_decode($response, true);
    if ($decoded === null) {
        return [
            'success' => false,
            'error' => "AI Engine returned an invalid response (HTTP $http_code): $response"
        ];
    }

    return $decoded;
}

/**
 * Logs an AI prediction request/response pair into ai_predictions table
 * for thesis audit-trail / evidence purposes.
 */
function log_ai_prediction(mysqli $conn, int $farm_id, string $type, array $input, array $output, string $model_used = null, float $score = null): void {
    $stmt = $conn->prepare(
        "INSERT INTO ai_predictions (farm_id, prediction_type, input_payload, output_payload, model_used, confidence_or_score)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $input_json = json_encode($input);
    $output_json = json_encode($output);
    $stmt->bind_param('issssd', $farm_id, $type, $input_json, $output_json, $model_used, $score);
    $stmt->execute();
    $stmt->close();
}
