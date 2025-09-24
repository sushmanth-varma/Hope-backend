<?php
header('Content-Type: application/json');
include 'config.php';

$sql = "SELECT name, number, description FROM helplines";
$result = $conn->query($sql);

$helplines = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $helplines[] = $row;
    }
    echo json_encode(["status" => "success", "helplines" => $helplines]);
} else {
    echo json_encode(["status" => "error", "message" => "No helplines found"]);
}
?>
