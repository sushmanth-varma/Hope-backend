<?php
header("Content-Type: application/json");
include 'config.php';

// Load PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

// Get data from POST request
$data = json_decode(file_get_contents("php://input"), true);
$phone = $data['phone'];
$email = $data['email']; // also receive email to send rejection message

if (!$phone || !$email) {
    echo json_encode(["status" => "error", "message" => "Phone and email required"]);
    exit;
}

// Update the volunteer status to rejected
$sql = "UPDATE volunteers SET approval_status='rejected' WHERE phone=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $phone);

if ($stmt->execute()) {
    // Send rejection email
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sushmanthdommaraju@gmail.com'; // Your Gmail
        $mail->Password   = 'afdoywxobkpykhhk'; // App password (no spaces)
        $mail->SMTPSecure = 'ssl';
        $mail->Port       = 465;

        $mail->setFrom('dommarajusushmanth@gmail.com', 'HOPE Admin');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Volunteer Application - Rejected';
        $mail->Body    = "Dear Volunteer,<br><br>We regret to inform you that your application has been rejected.<br>Thank you for your interest.<br><br>Regards,<br>HOPE Team";

        $mail->send();
        echo json_encode(["status" => "success", "message" => "Volunteer rejected and email sent"]);
    } catch (Exception $e) {
        echo json_encode([
            "status" => "warning",
            "message" => "Volunteer rejected but email failed",
            "error" => $mail->ErrorInfo
        ]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Rejection failed"]);
}

$stmt->close();
$conn->close();
?>
