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
$report_id = isset($data['id']) ? intval($data['id']) : null;
$status = isset($data['status']) ? trim($data['status']) : '';

if (!$report_id || !$status) {
    echo json_encode([
        "success" => false,
        "message" => "Report ID and status are required."
    ], JSON_PRETTY_PRINT);
    exit;
}

$stmt = $conn->prepare("UPDATE reports SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $report_id);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Report status updated successfully."
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Database update failed."
    ], JSON_PRETTY_PRINT);
}

$stmt->close();
$conn->close();
?>
