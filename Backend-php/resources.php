<?php
header('Content-Type: application/json');
include 'config.php';

$sql = "SELECT title, size, file_url FROM downloadable_resources";
$result = $conn->query($sql);

$resources = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $resources[] = $row;
    }
    echo json_encode(["status" => "success", "resources" => $resources]);
} else {
    echo json_encode(["status" => "error", "message" => "No resources found"]);
}
?>
