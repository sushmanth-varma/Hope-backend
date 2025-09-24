<?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read raw JSON input
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['case_id']) || empty($input['case_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'case_id is required']);
        exit;
    }

    $case_id = trim($input['case_id']);

    // Query the database
    $stmt = $conn->prepare("SELECT case_id, type, name, age, general_location, exact_location, photo_path, details, is_anonymous, status, created_at, updated_at FROM reports WHERE case_id = ?");
    $stmt->bind_param("s", $case_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $report = $result->fetch_assoc();
        echo json_encode([
            'status' => 'success',
            'message' => 'Report found',
            'data' => $report
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No report found with the given case_id']);
    }

    $stmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

$conn->close();
?>
