<?php
header("Content-Type: application/json");
require 'config.php';

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "status" => "error", 
        "message" => "Method not allowed"
    ]);
    exit;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get input data
$user_id = $_POST['user_id'] ?? null;
$name = trim($_POST['name'] ?? '');
$profile_photo = $_FILES['profile_photo'] ?? null;

// Validate required fields
if (!$user_id || (empty($name)) && empty($profile_photo)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error", 
        "message" => "User ID and at least one field to update are required"
    ]);
    exit;
}

try {
    $conn->begin_transaction();
    
    $updates = [];
    $params = [];
    $types = '';
    
    // Process name update
    if (!empty($name)) {
        $updates[] = "username = ?";
        $types .= 's';
        $params[] = $name;
    }
    
    // Process profile photo upload
    $photo_path = null;
    if ($profile_photo && $profile_photo['error'] === UPLOAD_ERR_OK) {
        // Validate file
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($profile_photo['type'], $allowed_types)) {
            throw new Exception("Invalid file type. Only JPG, PNG, and GIF are allowed");
        }
        
        if ($profile_photo['size'] > $max_size) {
            throw new Exception("File too large. Maximum size is 2MB");
        }
        
        // Create upload directory if not exists
        $upload_dir = 'uploads/profile_photos/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Generate secure filename
        $file_ext = strtolower(pathinfo($profile_photo['name'], PATHINFO_EXTENSION));
        $file_name = 'user_' . $user_id . '_' . bin2hex(random_bytes(8)) . '.' . $file_ext;
        $photo_path = $upload_dir . $file_name;
        
        // Move uploaded file
        if (!move_uploaded_file($profile_photo['tmp_name'], $photo_path)) {
            throw new Exception("Failed to save profile photo");
        }
        
        $updates[] = "profile_photo = ?";
        $types .= 's';
        $params[] = $photo_path;
    }
    
    // Build and execute query
    if (!empty($updates)) {
        $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        $types .= 'i';
        $params[] = $user_id;
        
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception("Database error: " . $conn->error);
        }
        
        $stmt->bind_param($types, ...$params);
        if (!$stmt->execute()) {
            throw new Exception("Update failed: " . $stmt->error);
        }
        
        $stmt->close();
    }
    
    $conn->commit();
    
    // Update session if username changed
    if (!empty($name) && isset($_SESSION['user_id']) && $_SESSION['user_id'] == $user_id) {
        $_SESSION['username'] = $name;
    }
    
    // Prepare response
    $response = [
        "status" => "success",
        "message" => "Profile updated successfully",
        "data" => []
    ];
    
    if (!empty($name)) {
        $response['data']['name'] = $name;
    }
    
    if ($photo_path) {
        $response['data']['profile_photo'] = $photo_path;
        $response['data']['profile_photo_url'] = "https://nqwplfz1-80.inc1.devtunnels.ms/Orphanage-app/" . $photo_path;
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}