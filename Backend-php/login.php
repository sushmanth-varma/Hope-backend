<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
require 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
$phone = $data['phone'] ?? '';
$password = $data['password'] ?? '';

if (empty($phone) || empty($password)) {
    http_response_code(200);
    echo json_encode(["status" => "error", "message" => "Phone and password required"]);
    exit();
}

// Fetch user (plaintext comparison - INSECURE)
$stmt = $conn->prepare("SELECT id, user_id, username, phone, password, role FROM users WHERE phone = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(200);
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit();
}

$user = $result->fetch_assoc();

// Plaintext password check (INSECURE)
if ($password !== $user['password']) {
    http_response_code(200);
    echo json_encode(["status" => "error", "message" => "Invalid password"]);
    exit();
}

echo json_encode([
    "status" => "success",
    "message" => "Login successful",
    "user" => [
        "id" => $user['id'],
        "user_id" => $user['user_id'],
        "username" => $user['username'],
        "phone" => $user['phone'],
        "role" => $user['role']
    ]
]);

$stmt->close();
$conn->close();
?>