<?php
header("Content-Type: application/json");
include 'config.php';

$data = json_decode(file_get_contents("php://input"), true);

$report_id = $data['report_id'] ?? null;
$new_status = $data['status'] ?? null;
$volunteer_id = $data['volunteer_id'] ?? null; // ✅ to ensure only the assigned volunteer updates

if (!$report_id || !$new_status || !$volunteer_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing report_id, status, or volunteer_id"
    ]);
    exit;
}

// ✅ Check if this volunteer is assigned to the report
$check = $conn->prepare("SELECT id FROM report_assignments WHERE report_id = ? AND volunteer_id = ?");
$check->bind_param("ii", $report_id, $volunteer_id);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "This report is not assigned to this volunteer"
    ]);
    $check->close();
    exit;
}
$check->close();

// ✅ Proceed to update status in reports table
$sql = "UPDATE reports SET status = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $new_status, $report_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Report status updated"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to update status"
    ]);
}

$stmt->close();
$conn->close();
?>
