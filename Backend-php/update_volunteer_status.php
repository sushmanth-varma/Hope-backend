<!-- <?php
header("Content-Type: application/json");
include 'config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['volunteer_id']) || empty($data['status'])) {
    echo json_encode([
        "status" => "error",
        "message" => "volunteer_id and status are required"
    ]);
    exit;
}

$volunteer_id = (int)$data['volunteer_id'];
$status = strtolower(trim($data['status']));

if (!in_array($status, ['approved', 'rejected'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Status must be either 'approved' or 'rejected'"
    ]);
    exit;
}

if ($status === 'approved') {
    $raw_password = substr(str_shuffle("abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"), 0, 8);
    $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE volunteer_requests SET approval_status = ?, password = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $hashed_password, $volunteer_id);
} else {
    $stmt = $conn->prepare("UPDATE volunteer_requests SET approval_status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $volunteer_id);
}

if ($stmt->execute()) {
    $response = [
        "status" => "success",
        "message" => "Volunteer status updated to '$status'."
    ];

    if ($status === 'approved') {
        $query = "SELECT email, phone FROM volunteer_requests WHERE id = $volunteer_id";
        $res = $conn->query($query);
        $volunteer = $res->fetch_assoc();

        $response["login_info"] = [
            "phone" => $volunteer['phone'],
            "password" => $raw_password
        ];
    }

    echo json_encode($response);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $conn->error
    ]);
}
$conn->close();
?> -->
