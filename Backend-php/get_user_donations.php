<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
require 'config.php';

$response = ['status' => false, 'message' => 'Invalid request', 'data' => [], 'count' => 0];

// Get user_id from query param
$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    $response['message'] = 'User ID is required';
    echo json_encode($response);
    exit;
}

// Verify user exists
$user_check = $conn->prepare("SELECT id FROM users WHERE id = ?");
$user_check->bind_param("i", $user_id);
$user_check->execute();
$user_check->store_result();

if ($user_check->num_rows === 0) {
    $response['message'] = 'Invalid user ID';
    echo json_encode($response);
    exit;
}
$user_check->close();

// Pagination   
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 10;
$offset = ($page - 1) * $limit;

// Total count
$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM donations WHERE user_id = ?");
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$total_count = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

// Get donations
$stmt = $conn->prepare("SELECT * FROM donations WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bind_param("iii", $user_id, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$donations = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$response = [
    'status' => true,
    'message' => 'Donations fetched successfully',
    'data' => $donations,
    'count' => count($donations),
    'total_count' => $total_count,
    'current_page' => $page,
    'total_pages' => ceil($total_count / $limit)
];

echo json_encode($response);
$conn->close();
?>