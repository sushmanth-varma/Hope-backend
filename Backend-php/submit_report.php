<?php
header("Content-Type: application/json");
include 'config.php';

// Get the logged-in user's ID from the request
$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([
        "success" => false,
        "message" => "User ID required."
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$type = $data['type'] ?? '';
$name = $data['name'] ?? '';
$age = $data['age'] ?? '';
$general_location = $data['general_location'] ?? '';
$exact_location = $data['exact_location'] ?? '';
$details = $data['details'] ?? '';
$is_anonymous = isset($data['is_anonymous']) ? intval($data['is_anonymous']) : 0;

// Validate required fields
if (!$type || !$name || !$details) {
    echo json_encode([
        "success" => false,
        "message" => "Missing required fields."
    ]);
    exit;
}

// Handle file upload if present
$photo_path = null;
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $target_dir = 'uploads/';
    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
    $filename = uniqid() . "_" . basename($_FILES['photo']['name']);
    $photo_path = $target_dir . $filename;
    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
}

// Insert with user_id
$sql = "INSERT INTO reports (user_id, type, name, age, general_location, exact_location, photo_path, details, is_anonymous, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ississssi", $user_id, $type, $name, $age, $general_location, $exact_location, $photo_path, $details, $is_anonymous);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Report submitted successfully.",
        "report_id" => $stmt->insert_id,
        "user_id" => $user_id
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Database insertion failed."
    ]);
}

$stmt->close();
$conn->close();
?>