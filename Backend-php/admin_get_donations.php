<?php
require 'config.php';
header('Content-Type: application/json');

$sql = "SELECT d.*, u.username AS donor_name, v.username AS volunteer_name 
        FROM donations d
        LEFT JOIN users u ON d.user_id = u.id
        LEFT JOIN users v ON d.assigned_to = v.id
        ORDER BY d.created_at DESC";

$result = $conn->query($sql);
$donations = [];

while ($row = $result->fetch_assoc()) {
    $donations[] = $row;
}

echo json_encode([
    'status' => 'success',
    'donations' => $donations
]);

$conn->close();
?>
