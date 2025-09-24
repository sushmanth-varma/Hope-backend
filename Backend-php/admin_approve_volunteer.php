<?php
header("Content-Type: application/json");
include 'config.php'; // Include your DB connection file

// Load PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

// Read raw JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Check if data is set and not null
if (!isset($data['email']) || !isset($data['password']) || !$data['email'] || !$data['password']) {
    echo json_encode([
        "status" => "error",
        "message" => "Email and password required"
    ]);
    exit;
}

$email = $data['email'];
$password = $data['password'];

// Step 1: Update volunteer table
$sql = "UPDATE volunteers SET approval_status = 'approved', password = ? WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $password, $email);

if ($stmt->execute()) {

    // Step 2: Get volunteer's full name and phone
    $fetchSql = "SELECT full_name, phone FROM volunteers WHERE email = ?";
    $fetchStmt = $conn->prepare($fetchSql);
    $fetchStmt->bind_param("s", $email);
    $fetchStmt->execute();
    $fetchResult = $fetchStmt->get_result();

    if ($fetchResult->num_rows > 0) {
        $row = $fetchResult->fetch_assoc();
        $full_name = $row['full_name'];
        $phone = $row['phone'];

        // Step 3: Insert into users table (or update if already exists)
        $checkUserSql = "SELECT id FROM users WHERE phone = ?";
        $checkStmt = $conn->prepare($checkUserSql);
        $checkStmt->bind_param("s", $phone);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {
            // Update existing user
            $updateUserSql = "UPDATE users SET username = ?, password = ?, role = 'volunteer' WHERE phone = ?";
            $updateStmt = $conn->prepare($updateUserSql);
            $updateStmt->bind_param("sss", $full_name, $password, $phone);
            $updateStmt->execute();
        } else {
            // Insert new user
            $insertUserSql = "INSERT INTO users (username, phone, password, role) VALUES (?, ?, ?, 'volunteer')";
            $insertStmt = $conn->prepare($insertUserSql);
            $insertStmt->bind_param("sss", $full_name, $phone, $password);
            $insertStmt->execute();
        }
    }

    // Step 4: Send approval email
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sushmanthdommaraju@gmail.com'; // Your Gmail
        $mail->Password   = 'afdoywxobkpykhhk'; // App Password
        $mail->SMTPSecure = 'ssl'; // or 'tls'
        $mail->Port       = 465;

        $mail->setFrom('sushmanthdommaraju@gmail.com', 'HOPE Admin');
        $mail->addAddress($email); // Volunteer email

        $mail->isHTML(true);
        $mail->Subject = 'Volunteer Approval - HOPE';
        $mail->Body    = "
            <p>Dear Volunteer,</p>
            <p>Your application has been <strong>approved</strong>.</p>
            <p>Your temporary password is: <b>$password</b></p>
            <p>Please login and change your password immediately.</p>
            <br>
            <p>Best regards,<br>HOPE Team</p>
        ";

        $mail->send();
        echo json_encode([
            "status" => "success",
            "message" => "Volunteer approved, user created, and email sent"
        ]);
    } catch (Exception $e) {
        echo json_encode([
            "status" => "warning",
            "message" => "Approved but email sending failed",
            "error" => $mail->ErrorInfo
        ]);
    }
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Database update failed"
    ]);
}

$stmt->close();
$conn->close();
?>
