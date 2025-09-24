<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

include 'config.php';

// Handle OPTIONS request for CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Fetch all distinct cities where orphanages exist
$stmt = $conn->prepare("SELECT DISTINCT city FROM orphanages ORDER BY city ASC");
$stmt->execute();
$result = $stmt->get_result();

$cities = [];
while ($row = $result->fetch_assoc()) {
    $cities[] = $row['city'];
}

$stmt->close();

// Respond with proper JSON structure
if (empty($cities)) {
    echo json_encode([
        "status" => "success",
        "cities" => [],
        "message" => "No cities found with orphanages"
    ]);
} else {
    echo json_encode([
        "status" => "success",
        "cities" => $cities,
        "message" => count($cities) . " city(s) found"
    ]);
}

$conn->close();
?>