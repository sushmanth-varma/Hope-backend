<?php
header("Content-Type: application/json");
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ], JSON_PRETTY_PRINT);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['user_id']) || empty($data['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "User ID is required."
    ], JSON_PRETTY_PRINT);
    exit;
}

$user_id = intval($data['user_id']);

$sql = "SELECT id, type, name, age, general_location, exact_location, photo_path, details, status, created_at
        FROM reports WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$reports = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }

    echo json_encode([
        "success" => true,
        "message" => "Reports fetched successfully.",
        "data" => $reports
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode([
        "success" => false,
        "message" => "No reports found for this user."
    ], JSON_PRETTY_PRINT);
}

$stmt->close();
$conn->close();
?>
