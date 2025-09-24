<?php
header('Content-Type: application/json');
require_once 'config.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit;
}

$response = ['status' => 'error', 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $userId = $_SESSION['user_id'];
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        
        // Handle profile photo upload
        $profilePhoto = null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/profile_photos/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileExt = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array(strtolower($fileExt), $allowedExts)) {
                throw new Exception('Only JPG, JPEG, PNG, and GIF files are allowed.');
            }
            
            $fileName = 'user_' . $userId . '_' . time() . '.' . $fileExt;
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadPath)) {
                $profilePhoto = $uploadPath;
            }
        }
        
        // Update database
        $conn->begin_transaction();
        
        if ($profilePhoto) {
            // First get old photo path to delete it later
            $stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $oldPhoto = $result->fetch_assoc()['profile_photo'];
            $stmt->close();
            
            // Update with new photo
            $stmt = $conn->prepare("UPDATE users SET username = ?, profile_photo = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $profilePhoto, $userId);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->bind_param("si", $name, $userId);
        }
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to update profile: ' . $stmt->error);
        }
        
        // Delete old photo if it exists and new photo was uploaded
        if ($profilePhoto && $oldPhoto && file_exists($oldPhoto)) {
            unlink($oldPhoto);
        }
        
        $conn->commit();
        
        // Update session
        $_SESSION['username'] = $name;
        if ($profilePhoto) {
            $_SESSION['profile_photo'] = $profilePhoto;
        }
        
        $response = [
            'status' => 'success',
            'message' => 'Profile updated successfully',
            'data' => [
                'name' => $name,
                'profile_photo' => $profilePhoto ? $profilePhoto : null
            ]
        ];
    } else {
        $response['message'] = 'Invalid request method';
    }
} catch (Exception $e) {
    $conn->rollback();
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>