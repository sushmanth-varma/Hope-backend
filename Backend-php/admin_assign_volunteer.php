<?php
require 'config.php';
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$data = json_decode(file_get_contents('php://input'), true);
$donation_id = $data['donation_id'] ?? null;
$volunteer_id = $data['volunteer_id'] ?? null;

if (!$donation_id || !$volunteer_id) {
    echo json_encode(['status' => 'error', 'message' => 'Required fields missing']);
    exit;
}

try {
    // Check if donation exists
    $stmt = $conn->prepare("SELECT id FROM donations WHERE id = ?");
    $stmt->bind_param("i", $donation_id);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Donation not found']);
        exit;
    }
    $stmt->close();

    // Check if volunteer exists
    $stmt = $conn->prepare("SELECT id FROM volunteers WHERE id = ?");
    $stmt->bind_param("i", $volunteer_id);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Volunteer not found']);
        exit;
    }
    $stmt->close();

    // Update assignment (without assigned_at)
    $stmt = $conn->prepare("UPDATE donations SET assigned_to = ?, status = 'assigned' WHERE id = ?");
    $stmt->bind_param("ii", $volunteer_id, $donation_id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Volunteer assigned successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Assignment failed: ' . $stmt->error]);
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn->close();
?>