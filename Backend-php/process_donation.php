<?php
require 'config.php';

// Decode the raw POST JSON
$data = json_decode(file_get_contents("php://input"), true);

// Extract fields safely
$donation_type = trim($data['donation_type'] ?? '');
$cause = trim($data['cause'] ?? '');
$amount = trim($data['amount'] ?? '');
$item_description = trim($data['item_description'] ?? '');
$quantity = trim($data['quantity'] ?? '');
$full_name = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');
$phone = trim($data['phone'] ?? '');
$orphanage_name = trim($data['orphanage_name'] ?? '');
$location = trim($data['location'] ?? '');
$user_id = isset($data['user_id']) ? (int)$data['user_id'] : null;

// Validate required fields
if (empty($donation_type) || empty($full_name) || empty($phone)) {
    echo json_encode(['status' => 'error', 'message' => 'Required fields are missing']);
    exit();
}

// Set amount and quantity to NULL if not numeric or empty
$amount = is_numeric($amount) ? $amount : "NULL";
$quantity = is_numeric($quantity) ? $quantity : "NULL";

// Set created_at date
$created_at = date('Y-m-d H:i:s');

// Insert query
$sql = "
    INSERT INTO donations (
        donation_type, cause, amount, item_description, quantity,
        full_name, email, phone, orphanage_name, location,
        created_at, user_id
    ) VALUES (
        '$donation_type', '$cause', $amount, '$item_description', '$quantity',
        '$full_name', '$email', '$phone', '$orphanage_name', '$location',
        '$created_at', '$user_id'
    )
";

// Execute query
if (mysqli_query($conn, $sql)) {
    echo json_encode(['status' => 'success', 'message' => 'Donation recorded successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($conn)]);
}

mysqli_close($conn);
?>
