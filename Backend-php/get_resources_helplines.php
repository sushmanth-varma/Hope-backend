<?php
require_once "config.php"; // include DB connection

$response = [
    "status" => "success",
    "resources" => [],
    "helplines" => []
];

// Fetch downloadable resources
$resources_sql = "SELECT id, name, file_path FROM downloadable_resources";
$resources_result = $conn->query($resources_sql);

if ($resources_result && $resources_result->num_rows > 0) {
    while ($row = $resources_result->fetch_assoc()) {
        $response["resources"][] = [
            "id" => $row["id"],
            "name" => $row["name"],
            "file_path" => $row["file_path"]
        ];
    }
}

// Fetch helplines
$helplines_sql = "SELECT id, name, number, description FROM helplines";
$helplines_result = $conn->query($helplines_sql);

if ($helplines_result && $helplines_result->num_rows > 0) {
    while ($row = $helplines_result->fetch_assoc()) {
        $response["helplines"][] = [
            "id" => $row["id"],
            "name" => $row["name"],
            "number" => $row["number"],
            "description" => $row["description"]
        ];
    }
}

echo json_encode($response, JSON_PRETTY_PRINT);

$conn->close();
?>
