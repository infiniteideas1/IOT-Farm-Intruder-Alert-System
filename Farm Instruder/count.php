<?php
// Polling Endpoint to Check for New Intruder Detections
require_once __DIR__ . '/config.php';

header("Content-Type: application/json");

// Database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit();
}

// Query total photos count
$countResult = $conn->query("SELECT COUNT(*) AS total FROM photos");
$total = 0;
if ($countResult) {
    $countData = $countResult->fetch_assoc();
    $total = (int)$countData['total'];
}

// Query details of the latest photo
$latestResult = $conn->query("SELECT filename, created_at AS latest_time FROM photos ORDER BY created_at DESC LIMIT 1");
$latestFilename = null;
$latestTime = null;

if ($latestResult && $latestResult->num_rows > 0) {
    $latestData = $latestResult->fetch_assoc();
    $latestFilename = $latestData['filename'];
    $latestTime = $latestData['latest_time'];
}

echo json_encode([
    "total" => $total,
    "latest_time" => $latestTime,
    "latest_filename" => $latestFilename
]);

$conn->close();
?>
