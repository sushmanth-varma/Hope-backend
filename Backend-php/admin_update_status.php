<?php
require 'config.php';
header('Content-Type: application/json');

// Get JSON input
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Validate input
if (!isset($data['donation_id']) || !isset($data['status'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

$donation_id = (int)$data['donation_id'];
$status = $data['status'];

// Validate status is one of the allowed values
$allowedStatuses = ['Pending', 'Accepted', 'Rejected', 'completed'];
if (!in_array($status, $allowedStatuses)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid status value']);
    exit;
}

try {
    // First verify the donation exists
    $checkStmt = $conn->prepare("SELECT id FROM donations WHERE id = ?");
    $checkStmt->bind_param("i", $donation_id);
    $checkStmt->execute();
    $checkStmt->store_result();
    
    if ($checkStmt->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Donation not found']);
        exit;
    }
    $checkStmt->close();

    // Update the donation
    $updateStmt = $conn->prepare("UPDATE donations SET status = ?, updated_at = NOW(), updated_by = 'admin' WHERE id = ?");
    $updateStmt->bind_param("si", $status, $donation_id);

    if ($updateStmt->execute()) {
        echo json_encode([
            'status' => 'success', 
            'message' => 'Donation status updated',
            'updated_id' => $donation_id
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Update failed']);
    }
    
    $updateStmt->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn->close();
?>