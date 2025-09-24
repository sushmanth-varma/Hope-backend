<?php
header('Content-Type: application/json');
require_once 'config.php';

$response = ['status' => 'error', 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed', 405);
    }

    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    // Validate required fields
    $required = ['user_id', 'subject', 'message'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            throw new Exception(ucfirst($field).' is required', 400);
        }
    }

    $userId = (int)$input['user_id'];
    $subject = trim($input['subject']);
    $message = trim($input['message']);

    if (strlen($subject) > 255) {
        throw new Exception('Subject too long (max 255 chars)', 400);
    }

    // Insert without email column
    $stmt = $conn->prepare("INSERT INTO support_requests 
                          (user_id, subject, message, status) 
                          VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param("iss", $userId, $subject, $message);
    
    if (!$stmt->execute()) {
        throw new Exception('Database error: '.$stmt->error, 500);
    }

    $response = [
        'status' => 'success',
        'message' => 'Support request created',
        'support_id' => $stmt->insert_id
    ];

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    $response['message'] = $e->getMessage();
    $response['code'] = $e->getCode() ?: 500;
}

echo json_encode($response);
$conn->close();
?>