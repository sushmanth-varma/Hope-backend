<?php
header("Content-Type: application/json");
include 'config.php';

// Validate input
if (!isset($_GET['volunteer_id']) || !is_numeric($_GET['volunteer_id'])) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid volunteer ID"
    ]);
    exit;
}

$volunteer_id = (int)$_GET['volunteer_id'];

try {
    $sql = "
    SELECT
        r.id, 
        r.type, 
        r.name, 
        r.age,
        r.general_location as generalLocation, 
        r.exact_location as exactLocation,
        r.photo_path as photoPath, 
        r.details,
        r.is_anonymous as isAnonymous, 
        r.status,
        v.full_name as volunteerName,
        v.phone as volunteerPhone,
        ra.assigned_at as assignedAt
    FROM report_assignments ra
    INNER JOIN reports r ON ra.report_id = r.id
    INNER JOIN volunteers v ON ra.volunteer_id = v.id
    WHERE ra.volunteer_id = ?
    ORDER BY r.id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $volunteer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $assigned_reports = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $assigned_reports[] = $row;
        }
        $response = [
            "status" => "success",
            "data" => $assigned_reports
        ];
    } else {
        $response = [
            "status" => "empty",
            "message" => "No reports found"
        ];
    }

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}

$conn->close();
?>
