<?php
header("Content-Type: application/json");
include 'config.php';

$sql = "
SELECT
    r.id, r.type, r.name, r.age,
    r.general_location, r.exact_location,
    r.photo_path, r.details,
    r.is_anonymous, r.status, r.volunteer_id,
    v.full_name AS volunteer_name,
    v.phone AS volunteer_phone
FROM reports r
LEFT JOIN volunteers v ON r.volunteer_id = v.id
ORDER BY r.id DESC
";

$result = $conn->query($sql);
$reports = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
}

echo json_encode([
    "status" => "success",
    "data" => $reports
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$conn->close();
?>
