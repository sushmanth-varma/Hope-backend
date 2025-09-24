<!-- <?php
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $skills = $_POST['skills'] ?? '';
    $availability = $_POST['availability'] ?? '';

    if (empty($name) || empty($email) || empty($phone)) {
        echo json_encode(['status' => 'error', 'message' => 'Required fields missing']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO volunteers (name, email, phone, skills, availability, created_at) VALUES (?, ?, ?, ?, ?, NOW())");

    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param("sssss", $name, $email, $phone, $skills, $availability);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Volunteer added']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Insert failed']);
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
} -->
