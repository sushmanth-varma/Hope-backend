<?php
require 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$donation_id = $data['donation_id'] ?? null;
$status = $data['status'] ?? null; // e.g. "Collected"
$volunteer_id = $data['volunteer_id'] ?? null;

if (!$donation_id || !$status || !$volunteer_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

// ✅ Check if donation is assigned to this volunteer via donation_assignments
$check = $conn->prepare("SELECT id FROM donation_assignments WHERE donation_id = ? AND volunteer_id = ?");
$check->bind_param("ii", $donation_id, $volunteer_id);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'This donation is not assigned to this volunteer']);
    $check->close();
    exit;
}
$check->close();

// ✅ Update donation status
$stmt = $conn->prepare("UPDATE donations SET status = ?, collected_at = NOW(), updated_by = 'volunteer' WHERE id = ?");
$stmt->bind_param("si", $status, $donation_id);

if ($stmt->execute()) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Donation status updated successfully',
        'donation_id' => $donation_id,
        'updated_status' => $status
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to update donation status'
    ]);
}

$stmt->close();
$conn->close();
?>
