<?php
header('Content-Type: application/json');
include 'config.php';

$data = json_decode(file_get_contents("php://input"), true);

$name = $data['name'] ?? '';
$phone = $data['phone'] ?? '';
$message = $data['message'] ?? '';

if (empty($name) || empty($phone) || empty($message)) {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit;
}

$sql = "INSERT INTO support_messages (name, phone, message) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $name, $phone, $message);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Support message sent"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to send message"]);
}
?>
