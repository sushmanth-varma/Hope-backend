<?php
header("Content-Type: application/json");
require 'config.php';

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, "application/json") !== false) {
    $data = json_decode(file_get_contents("php://input"), true);
    $phone = $data['phone'] ?? '';
    $entered_code = $data['code'] ?? '';
} else {
    $phone = $_POST['phone'] ?? '';
    $entered_code = $_POST['code'] ?? '';
}

if (empty($phone) || empty($entered_code)) {
    echo json_encode(["status" => "error", "message" => "All fields are required."]);
    exit();
}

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

$stmt = $conn->prepare("SELECT code, expires_at FROM verification_codes WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $row = $result->fetch_assoc();
    if ($row['code'] === $entered_code) {
        if (strtotime($row['expires_at']) > time()) {
            echo json_encode(["status" => "success", "message" => "Verification successful."]);
        } else {
            echo json_encode(["status" => "error", "message" => "Verification code expired."]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid verification code."]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Verification code not found."]);
}
?>
