<?php
header('Content-Type: application/json');
require_once 'config.php';

// Enhanced session handling
if (session_status() === PHP_SESSION_NONE) {
    session_id($_SERVER['HTTP_X_SESSION_ID'] ?? '');
    session_start();
    session_regenerate_id(true); // Prevent session fixation
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required']);
    exit;
}

$response = ['status' => 'error', 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $_SESSION['user_id'];
        $phone = $input['phone'] ?? '';
        $newPassword = $input['new_password'] ?? '';
        $confirmPassword = $input['confirm_password'] ?? '';
        $currentPassword = $input['current_password'] ?? ''; // Added current password verification

        // Validate inputs
        if (empty($phone)) {
            throw new Exception('Phone number is required');
        }

        if (empty($currentPassword)) {
            throw new Exception('Current password is required');
        }

        // Verify current password first
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($currentPassword !== $user['password']) {
            throw new Exception('Current password is incorrect');
        }

        if (empty($newPassword)) {
            throw new Exception('New password is required');
        }

        if ($newPassword !== $confirmPassword) {
            throw new Exception('Passwords do not match');
        }

        if (strlen($newPassword) < 8) {
            throw new Exception('Password must be at least 8 characters');
        }

        // Update both phone and password (still plaintext)
        $stmt = $conn->prepare("UPDATE users SET phone = ?, password = ? WHERE id = ?");
        $stmt->bind_param("ssi", $phone, $newPassword, $userId);

        if (!$stmt->execute()) {
            throw new Exception('Update failed: ' . $stmt->error);
        }

        // Update session data
        $_SESSION['phone'] = $phone;

        $stmt->close();

        $response = [
            'status' => 'success',
            'message' => 'Phone and password updated successfully'
        ];
    } else {
        $response['message'] = 'Invalid request method';
        http_response_code(405);
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response);
$conn->close();
?>