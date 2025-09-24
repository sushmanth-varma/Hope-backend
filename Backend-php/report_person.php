<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include 'config.php';

// Collect form-data
$user_id = $_POST['user_id'] ?? null;
$type = $_POST['type'] ?? '';
$name = $_POST['name'] ?? '';
$age = $_POST['age'] ?? '';
$general_location = $_POST['general_location'] ?? '';
$exact_location = $_POST['exact_location'] ?? '';
$details = $_POST['details'] ?? '';
$is_anonymous = $_POST['is_anonymous'] ?? 0;
$orphanage_id = $_POST['orphanage_id'] ?? 0;

// Validate required fields
if (empty($user_id) || empty($type) || empty($details) || empty($general_location)) {
    echo json_encode(["status" => "error", "message" => "Required fields missing"]);
    exit;
}

// Validate orphanage_id if provided
if ($orphanage_id != 0 && $orphanage_id != "0") {
    // Check if orphanage exists
    $checkOrphanage = $conn->prepare("SELECT id FROM orphanages WHERE id = ?");
    $checkOrphanage->bind_param("i", $orphanage_id);
    $checkOrphanage->execute();
    $checkOrphanage->store_result();
    
    if ($checkOrphanage->num_rows == 0) {
        echo json_encode(["status" => "error", "message" => "Invalid orphanage ID"]);
        $checkOrphanage->close();
        exit;
    }
    $checkOrphanage->close();
}

// Handle photo upload
$photo_path = null;
if (isset($_FILES['photo'])) {
    $uploadDir = __DIR__ . '/uploads/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileTmpPath = $_FILES['photo']['tmp_name'];
    $fileName = $_FILES['photo']['name'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($fileExt, $allowedExtensions)) {
        echo json_encode(["status" => "error", "message" => "Invalid file type"]);
        exit;
    }

    $newFileName = md5(time() . $fileName) . '.' . $fileExt;
    $destPath = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmpPath, $destPath)) {
        $photo_path = 'uploads/' . $newFileName;
    } else {
        echo json_encode(["status" => "error", "message" => "File upload failed"]);
        exit;
    }
}

// Set orphanage_id to NULL if it's 0 or empty
$orphanage_id_value = ($orphanage_id == 0 || $orphanage_id == "0") ? NULL : $orphanage_id;

// Insert report - use different SQL queries based on whether orphanage_id is provided
$status = "Received";
$assignment_status = "Pending";

if ($orphanage_id_value === NULL) {
    // Insert without orphanage_id
    $stmt = $conn->prepare("INSERT INTO reports (
        user_id, type, name, age, general_location, exact_location, 
        photo_path, details, is_anonymous, status, assignment_status, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $stmt->bind_param(
        "isssssssiss",
        $user_id, $type, $name, $age, $general_location,
        $exact_location, $photo_path, $details, $is_anonymous, 
        $status, $assignment_status
    );
} else {
    // Insert with orphanage_id
    $stmt = $conn->prepare("INSERT INTO reports (
        user_id, type, name, age, general_location, exact_location, 
        photo_path, details, is_anonymous, status, assignment_status, orphanage_id, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $stmt->bind_param(
        "isssssssissi",
        $user_id, $type, $name, $age, $general_location,
        $exact_location, $photo_path, $details, $is_anonymous, 
        $status, $assignment_status, $orphanage_id_value
    );
}

if (!$stmt->execute()) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $stmt->error]);
    exit;
}

$report_id = $stmt->insert_id;
$stmt->close();

// Find volunteers in this location
$volunteers = [];
$volCheck = $conn->prepare("SELECT id FROM volunteers WHERE place = ?");
$volCheck->bind_param("s", $general_location);
$volCheck->execute();
$res = $volCheck->get_result();
while ($row = $res->fetch_assoc()) {
    $volunteers[] = $row['id'];
}
$volCheck->close();

// Assign volunteers if available
if (count($volunteers) > 0) {
    $assignStmt = $conn->prepare("INSERT INTO report_assignments (report_id, volunteer_id, assigned_at) VALUES (?, ?, NOW())");
    foreach ($volunteers as $vid) {
        $assignStmt->bind_param("ii", $report_id, $vid);
        $assignStmt->execute();
    }
    $assignStmt->close();

    // Update report status
    $update = $conn->prepare("UPDATE reports SET assignment_status='Assigned' WHERE id=?");
    $update->bind_param("i", $report_id);
    $update->execute();
    $update->close();
    
    $msg = "Report submitted and assigned to volunteers";
} else {
    $msg = "Report submitted successfully (no volunteer available at this location)";
}

// Respond
echo json_encode([
    "status" => "success",
    "message" => $msg,
    "report_id" => $report_id,
    "assigned_volunteers" => $volunteers,
    "photo_path" => $photo_path
]);

$conn->close();
?>