<?php
include 'db_config.php'; // your DB connection file

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $reason = $_POST['reason'];

    $stmt = $conn->prepare("INSERT INTO volunteers (full_name, email, phone, reason) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $full_name, $email, $phone, $reason);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Request sent to Admin."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to send request."]);
    }

    $stmt->close();
    $conn->close();
}
?>
