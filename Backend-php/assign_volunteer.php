<?php
header("Content-Type: application/json");
include 'config.php';

// Decode JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Get report_id and volunteer_id from the input
$report_id = isset($data['report_id']) ? intval($data['report_id']) : null;
$volunteer_id = isset($data['volunteer_id']) ? intval($data['volunteer_id']) : null;

// Validate inputs
if (!$report_id || !$volunteer_id) {
    echo json_encode([
        "success" => false,
        "message" => "Report ID and Volunteer ID are required."
    ]);
    exit;
}

// Check if the report exists
$checkReport = $conn->prepare("SELECT id FROM reports WHERE id = ?");
$checkReport->bind_param("i", $report_id);
$checkReport->execute();
$checkReport->store_result();

if ($checkReport->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Report not found."
    ]);
    exit;
}

// Check if the volunteer exists
$checkVolunteer = $conn->prepare("SELECT id FROM volunteers WHERE id = ?");
$checkVolunteer->bind_param("i", $volunteer_id);
$checkVolunteer->execute();
$checkVolunteer->store_result();

if ($checkVolunteer->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Volunteer not found."
    ]);
    exit;
}

// Perform the update
$query = "UPDATE reports SET volunteer_id = ?, status = 'Assigned to Volunteer' WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $volunteer_id, $report_id);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Volunteer assigned successfully."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to assign volunteer. Please try again.",
        "error" => $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>
