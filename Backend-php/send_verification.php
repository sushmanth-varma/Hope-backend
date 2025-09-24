<?php
header("Content-Type: application/json");
require 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
$phone = $data["phone"] ?? '';

if (empty($phone)) {
    echo json_encode(["status" => "error", "message" => "Phone number is required."]);
    exit();
}

// Get user ID from phone number
$stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found."]);
    exit();
}

$user = $result->fetch_assoc();
$user_id = $user['id'];

$verification_code = rand(100000, 999999);
$expires_at = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$stmt = $conn->prepare("INSERT INTO verification_codes (user_id, code, expires_at, created_at) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("iss", $user_id, $verification_code, $expires_at);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Verification code sent.",
        "code" => $verification_code // For testing only
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to send code."]);
}
?>
