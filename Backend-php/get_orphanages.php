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

// Get city parameter from GET or POST
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $city = isset($_GET['city']) ? trim($_GET['city']) : '';
} else {
    $data = json_decode(file_get_contents("php://input"), true);
    $city = isset($data['city']) ? trim($data['city']) : '';
}

if (empty($city)) {
    echo json_encode([
        "status" => "error",
        "message" => "City parameter is required"
    ]);
    exit;
}

// Fetch all orphanages in the given city ONLY
// In your PHP code, make sure you're selecting address:
// In your SQL query, select phone number
$stmt = $conn->prepare("SELECT id, name, address, city, phone FROM orphanages WHERE city = ? ORDER BY name ASC");
$stmt->bind_param("s", $city);
$stmt->execute();
$result = $stmt->get_result();

$orphanages = [];
while ($row = $result->fetch_assoc()) {
    $orphanages[] = [
        "id" => $row['id'],
        "name" => $row['name'],
        "address" => $row['address'],
        "city" => $row['city']
    ];
}

$stmt->close();

// Respond
if (empty($orphanages)) {
    echo json_encode([
        "status" => "success",
        "requested_city" => $city,
        "orphanages" => [],
        "message" => "No orphanages found in " . $city
    ]);
} else {
    echo json_encode([
        "status" => "success",
        "requested_city" => $city,
        "orphanages" => $orphanages,
        "message" => count($orphanages) . " orphanage(s) found in " . $city
    ]);
}

$conn->close();
?>