<?php
require 'config.php';
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

$volunteer_id = $_GET['volunteer_id'] ?? null;

if (!$volunteer_id) {
    echo json_encode(['status' => 'error', 'message' => 'Volunteer ID required']);
    exit;
}

// ✅ Check volunteer exists
$check = $conn->prepare("SELECT id, full_name, phone FROM volunteers WHERE id = ?");
$check->bind_param("i", $volunteer_id);
$check->execute();
$check->store_result();
if ($check->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Volunteer not found']);
    exit;
}
$check->close();

// ✅ Fetch assigned donations using donation_assignments
$sql = "
    SELECT 
        d.id, d.donation_type, d.cause, d.amount, d.item_description, d.quantity,
        d.full_name, d.phone, d.user_id, d.orphanage_name, d.location, d.status,
        d.created_at, d.collected_at,
        u.username AS donor_username,
        da.assigned_at
    FROM donation_assignments da
    INNER JOIN donations d ON da.donation_id = d.id
    LEFT JOIN users u ON d.user_id = u.id
    WHERE da.volunteer_id = ?
    ORDER BY d.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $volunteer_id);
$stmt->execute();
$result = $stmt->get_result();

$donations = [];
while ($row = $result->fetch_assoc()) {
$donations[] = [
    'id' => $row['id'],
    'donation_type' => $row['donation_type'],
    'cause' => $row['cause'],
    'amount' => $row['amount'],
    'item_description' => $row['item_description'],
    'quantity' => $row['quantity'],
    'donor_info' => [
        'full_name' => $row['full_name'],  
        'phone' => $row['phone'],          
        'username' => $row['donor_username'],
        'user_id' => $row['user_id']
    ],
        'orphanage_name' => $row['orphanage_name'],
        'location' => $row['location'],
        'status' => $row['status'],
        'created_at' => $row['created_at'],
        'assigned_at' => $row['assigned_at'],
        'collected_at' => $row['collected_at']
    ];
}

echo json_encode([
    'status' => 'success',
    'count' => count($donations),
    'donations' => $donations
], JSON_PRETTY_PRINT);

$stmt->close();
$conn->close();
?>
