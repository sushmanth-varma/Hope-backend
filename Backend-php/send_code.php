<?php
require 'config.php';

$phone = $_POST['phone'] ?? '';

if (empty($phone)) {
    echo "Phone number required.";
    exit();
}

$code = rand(1000, 9999); // 4-digit OTP
$expires_at = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$stmt = $conn->prepare("INSERT INTO verification_codes (phone, code, expires_at) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $phone, $code, $expires_at);

if ($stmt->execute()) {
    // In production, send via SMS (use Twilio/MSG91 etc)
    echo "Verification code sent to $phone: $code";
} else {
    echo "Failed to send verification code.";
}

$conn->close();
?>
