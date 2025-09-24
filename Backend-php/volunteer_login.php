<?php
header("Content-Type: application/json");
include 'config.php';

// Decode JSON input
$data = json_decode(file_get_contents("php://input"), true);

$phone = $data['phone'] ?? '';
$password = $data['password'] ?? '';

// Check if phone and password are provided
if (empty($phone) || empty($password)) {
    echo json_encode([
        "status" => "error",
        "message" => "Phone and password are required"
    ]);
    exit;
}

// Fetch volunteer from DB
$sql = "SELECT id, full_name, phone, password, approval_status FROM volunteers WHERE phone = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // Plain text password check
    if ($password === $user['password']) {
        echo json_encode([
            "status" => "success",
            "message" => "Login successful",
            "user" => [
                "id" => $user['id'],
                "full_name" => $user['full_name'],
                "phone" => $user['phone'],
                "approval_status" => $user['approval_status'] // Include status in response
            ]
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Invalid password"
        ]);
    }
} else {
    echo json_encode([
        "status" => "error",
        "message" => "No volunteer found with this phone number"
    ]);
}

$stmt->close();
$conn->close();
?>