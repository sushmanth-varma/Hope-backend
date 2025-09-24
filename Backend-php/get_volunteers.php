<!-- <?php
header("Content-Type: application/json");
include 'config.php';

$sql = "SELECT id, full_name, email, phone, reason, approval_status, created_at FROM volunteer_requests ORDER BY created_at DESC";
$result = $conn->query($sql);

$volunteers = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $volunteers[] = $row;
    }
    echo json_encode([
        "status" => "success",
        "data" => $volunteers
    ]);
} else {
    echo json_encode([
        "status" => "success",
        "data" => [],
        "message" => "No volunteer requests found."
    ]);
}

$conn->close();
?> -->
<?php
header("Content-Type: application/json");
include 'config.php';

$sql = "SELECT id, full_name, email, phone, reason, approval_status, created_at FROM volunteers ORDER BY created_at DESC";
$result = $conn->query($sql);

$volunteers = [];

while ($row = $result->fetch_assoc()) {
    $volunteers[] = $row;
}

echo json_encode([
    "status" => "success",
    "data" => $volunteers
]);
?>
