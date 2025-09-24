<?php
header("Content-Type: application/json");
include 'config.php'; // DB connection

// Load PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

// Read JSON input
$data  = json_decode(file_get_contents("php://input"), true);
$name  = $data['full_name'] ?? null;
$email = $data['email'] ?? null;
$phone = $data['phone'] ?? null;
$place = $data['place'] ?? null;
$reason= $data['reason'] ?? null;

// Check required fields
if(!$name || !$email || !$phone || !$place || !$reason){
    echo json_encode(["status"=>"error","message"=>"All fields are required"]);
    exit;
}

// Check if volunteer already exists
$checkSql = "SELECT id FROM volunteers WHERE phone=?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("s", $phone);
$checkStmt->execute();
$checkStmt->store_result();
if($checkStmt->num_rows > 0){
    echo json_encode(["status"=>"error","message"=>"You have already submitted a request."]);
    $checkStmt->close();
    exit;
}
$checkStmt->close();

// Generate random password
$password = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789@#$"),0,8);

// Insert volunteer with approval status
$insertSql = "INSERT INTO volunteers (full_name, email, phone, place, reason, password, approval_status) VALUES (?,?,?,?,?,?,'approved')";
$insertStmt = $conn->prepare($insertSql);
$insertStmt->bind_param("ssssss", $name, $email, $phone, $place, $reason, $password);

if($insertStmt->execute()){
    $volunteer_id = $insertStmt->insert_id;
    
    // Send Email via PHPMailer
    $mail = new PHPMailer(true);
    try{
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sushmanthdommaraju@gmail.com'; // Your Gmail
        $mail->Password   = 'afdoywxobkpykhhk'; // App password
        $mail->SMTPSecure = 'ssl';
        $mail->Port       = 465;

        $mail->setFrom('sushmanthdommaraju@gmail.com','HOPE Admin');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Volunteer Account Created";
        $mail->Body    = "
            <p>Hello $name,</p>
            <p>Your volunteer account has been created successfully.</p>
            <p>Your temporary password is: <b>$password</b></p>
            <p>Place: $place</p>
            <p>Please login and change your password immediately.</p>
            <br>
            <p>Best regards,<br>HOPE Team</p>
        ";
        $mail->send();
    }catch(Exception $e){
        // continue even if email fails
    }

    echo json_encode([
        "status"=>"success",
        "message"=>"Volunteer registered successfully. Password sent to email.",
        "password"=>$password,
        "volunteer_id"=>$volunteer_id
    ]);
}else{
    echo json_encode(["status"=>"error","message"=>"Failed to submit request"]);
}

$insertStmt->close();
$conn->close();
?>
