<?php
header("Content-Type: application/json");
include 'config.php';

$sql = "SELECT * FROM volunteers ORDER BY created_at DESC";
$result = $conn->query($sql);

$volunteers = [];
while ($row = $result->fetch_assoc()) {
    $volunteers[] = $row;
}

echo json_encode(["status" => "success", "data" => $volunteers]);
$conn->close();
?>

