<?php
// Secure Photo Upload Endpoint
require_once __DIR__ . '/config.php';

// Check for X-API-Key header or api_key URL parameter
$providedKey = '';
if (isset($_GET['api_key'])) {
    $providedKey = $_GET['api_key'];
} elseif (isset($_SERVER['HTTP_X_API_KEY'])) {
    $providedKey = $_SERVER['HTTP_X_API_KEY'];
} elseif (function_exists('getallheaders')) {
    $headers = getallheaders();
    if (isset($headers['X-API-Key'])) {
        $providedKey = $headers['X-API-Key'];
    } elseif (isset($headers['x-api-key'])) {
        $providedKey = $headers['x-api-key'];
    }
}

// Enforce authentication
if (empty(API_KEY) || $providedKey !== API_KEY) {
    http_response_code(401);
    die("ERROR: Unauthorized access. Missing or invalid API key.");
}

// Database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    die("ERROR: Database connection failed: " . $conn->connect_error);
}

// Upload folder setup
$targetDir = __DIR__ . "/uploads/";
if (!is_dir($targetDir)) {
    if (!mkdir($targetDir, 0755, true)) {
        http_response_code(500);
        die("ERROR: Failed to create uploads folder.");
    }
}

// Retrieve raw image data
$imageData = file_get_contents("php://input");

if ($imageData) {
    // Generate unique filename with microsecond resolution to prevent collisions
    $filename = "img_" . time() . "_" . rand(1000, 9999) . ".jpg";
    $filePath = $targetDir . $filename;

    if (file_put_contents($filePath, $imageData)) {
        // Save filename & timestamp in DB
        $stmt = $conn->prepare("INSERT INTO photos (filename, created_at) VALUES (?, NOW())");
        if ($stmt) {
            $stmt->bind_param("s", $filename);
            if ($stmt->execute()) {
                echo "OK: " . $filename;
            } else {
                http_response_code(500);
                echo "ERROR: Failed to execute database query.";
            }
            $stmt->close();
        } else {
            http_response_code(500);
            echo "ERROR: Failed to prepare database query.";
        }
    } else {
        http_response_code(500);
        echo "ERROR: Failed to save image file on server.";
    }
} else {
    http_response_code(400);
    echo "ERROR: No image data received.";
}

$conn->close();
?>
