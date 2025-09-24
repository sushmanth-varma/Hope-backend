<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require 'config.php';

$data = json_decode(file_get_contents('php://input'), true);

// Required fields
$required_fields = ['cause', 'item_description', 'quantity', 'full_name', 'phone', 'orphanage_name', 'location'];
foreach ($required_fields as $field) {
    if (empty($data[$field])) {
        echo json_encode(["status" => "error", "message" => "$field is required"]);
        exit;
    }
}

// Validate quantity
if (!is_numeric($data['quantity']) || $data['quantity'] <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid quantity"]);
    exit;
}

// Validate user
$user_id = isset($data['user_id']) ? (int)$data['user_id'] : null;
if ($user_id) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "Invalid user"]);
        exit;
    }
    $stmt->close();
}

// Insert donation
$stmt = $conn->prepare("INSERT INTO donations (
    donation_type, cause, item_description, quantity, full_name, phone, orphanage_name, location, status, created_at, user_id
) VALUES ('Material', ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), ?)");

$stmt->bind_param("ssissssi", 
    $data['cause'], 
    $data['item_description'], 
    $data['quantity'], 
    $data['full_name'], 
    $data['phone'], 
    $data['orphanage_name'], 
    $data['location'], 
    $user_id
);

if (!$stmt->execute()) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $stmt->error]);
    exit;
}

$donation_id = $stmt->insert_id;
$stmt->close();

// Find volunteers in this location
$volunteers = [];
$vol_check = $conn->prepare("SELECT id FROM volunteers WHERE place = ?");
$vol_check->bind_param("s", $data['location']);
$vol_check->execute();
$res = $vol_check->get_result();
while ($row = $res->fetch_assoc()) {
    $volunteers[] = $row['id'];
}
$vol_check->close();

if (count($volunteers) > 0) {
    // Assign to all volunteers
    $assign_stmt = $conn->prepare("INSERT INTO donation_assignments (donation_id, volunteer_id, assigned_at) VALUES (?, ?, NOW())");
    foreach ($volunteers as $vid) {
        $assign_stmt->bind_param("ii", $donation_id, $vid);
        $assign_stmt->execute();
    }
    $assign_stmt->close();

    $update = $conn->prepare("UPDATE donations SET status='assigned' WHERE id=?");
    $update->bind_param("i", $donation_id);
    $update->execute();
    $update->close();

    echo json_encode([
        "status" => "success",
        "message" => "Material donation assigned to multiple volunteers",
        "donation_id" => $donation_id,
        "assigned_volunteers" => $volunteers
    ]);
} else {
    echo json_encode([
        "status" => "success",
        "message" => "Donation submitted but no volunteer available at this location",
        "donation_id" => $donation_id,
        "assigned_volunteers" => []
    ]);
}

$conn->close();
?>
