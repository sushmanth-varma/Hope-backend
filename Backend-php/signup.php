<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require 'config.php';

// Get JSON input
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Validate input
if (empty($data)) {
    http_response_code(200);
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit();
}

$username = $data["username"] ?? '';
$phone = $data["phone"] ?? '';
$password = $data["password"] ?? '';
$confirm_password = $data["confirm_password"] ?? '';
$role = $data["role"] ?? 'user';

// Input validation
$errors = [];
if (empty($username)) $errors[] = "Username is required";
if (empty($phone)) $errors[] = "Phone number is required";
if (empty($password)) $errors[] = "Password is required";
if ($password !== $confirm_password) $errors[] = "Passwords do not match";

if (!empty($errors)) {
    http_response_code(200);
    echo json_encode(["status" => "error", "message" => implode(", ", $errors)]);
    exit();
}

// Check if phone exists
$stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    http_response_code(200);
    echo json_encode(["status" => "error", "message" => "Phone number already registered"]);
    $stmt->close();
    exit();
}
$stmt->close();

// Generate unique user_id (001, 002...)
function generateUniqueUserId($conn) {
    // Get all existing user_ids
    $result = $conn->query("SELECT user_id FROM users ORDER BY user_id ASC");
    $existingIds = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $existingIds[] = (int)$row['user_id'];
        }
    }
    
    // If no users exist, start with 001
    if (empty($existingIds)) {
        return "001";
    }
    
    // Find the first gap in the sequence
    for ($i = 1; $i <= 999; $i++) {
        if (!in_array($i, $existingIds)) {
            return str_pad($i, 3, '0', STR_PAD_LEFT);
        }
    }
    
    // If all numbers 1-999 are taken, find the next available
    $maxId = max($existingIds);
    $nextId = $maxId + 1;
    
    // Handle case where we exceed 999 (though unlikely)
    if ($nextId > 999) {
        // Alternative approach: find any available number
        for ($i = 1; $i <= 999; $i++) {
            if (!in_array($i, $existingIds)) {
                return str_pad($i, 3, '0', STR_PAD_LEFT);
            }
        }
        // If truly all numbers are taken (unlikely)
        throw new Exception("All user IDs are currently in use");
    }
    
    return str_pad($nextId, 3, '0', STR_PAD_LEFT);
}

try {
    $newUserId = generateUniqueUserId($conn);
    
    // Insert user (plaintext password - NOT recommended for production)
    $stmt = $conn->prepare("INSERT INTO users (user_id, username, phone, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $newUserId, $username, $phone, $password, $role);

    if ($stmt->execute()) {
        echo json_encode([
            "status" => "success",
            "message" => "Registration successful",
            "user" => [
                "user_id" => $newUserId,
                "username" => $username,
                "phone" => $phone,
                "role" => $role
            ]
        ]);
    } else {
        throw new Exception("Registration failed: " . $conn->error);
    }
} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}

if (isset($stmt)) $stmt->close();
$conn->close();
?>