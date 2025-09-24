<?php
header("Content-Type: application/json");
include 'config.php';

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Validate required field
$phone = $data['phone'];

if (!$phone) {
    echo json_encode(["status" => "error", "message" => "Phone number is required"]);
    exit;
}

// Update approval_status to 'rejected'
$sql = "UPDATE volunteers SET approval_status='rejected' WHERE phone=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $phone);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(["status" => "success", "message" => "Volunteer request rejected"]);
    } else {
        echo json_encode(["status" => "error", "message" => "No matching volunteer found"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Update failed"]);
}

$stmt->close();
$conn->close();
?>
