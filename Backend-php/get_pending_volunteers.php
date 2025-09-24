<?php
include 'config.php';

$sql = "SELECT id, full_name, email, phone, reason, approval_status FROM volunteers WHERE approval_status = 'pending'";
$result = $conn->query($sql);

$volunteers = [];

while ($row = $result->fetch_assoc()) {
    $volunteers[] = $row;
}

echo json_encode($volunteers);
?>
