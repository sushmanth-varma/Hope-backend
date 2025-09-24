<?php
require 'config.php';
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$user_id = isset($_REQUEST['user_id']) ? intval($_REQUEST['user_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valid user_id is required']);
    exit;
}

try {
    $sql = "SELECT dr.*, 
                   d.donation_type, d.cause,
                   u.username AS volunteer_name
            FROM donation_receipts dr
            LEFT JOIN donations d ON dr.donation_id = d.id
            LEFT JOIN users u ON dr.volunteer_id = u.id
            WHERE dr.user_id = ?
            ORDER BY dr.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $receipts = [];
    while ($row = $result->fetch_assoc()) {
        $receipts[] = [
            'id' => $row['id'],
            'donation_id' => $row['donation_id'],
            'donation_type' => $row['donation_type'],
            'cause' => $row['cause'],
            'amount_donated' => $row['amount_donated'],
            'amount_used' => $row['amount_used'],
            'item_description' => $row['item_description'],
            'quantity' => $row['quantity'],
            'purpose' => $row['purpose'],
            'remarks' => $row['remarks'],
            'volunteer_name' => $row['volunteer_name'],
            'collected_at' => $row['collected_at'],
            'created_at' => $row['created_at'],
            'proof_url' => $row['receipt_file'] 
                ? "https://nqwplfz1-80.inc1.devtunnels.ms/Orphanage-app/uploads/" . $row['receipt_file'] 
                : null
        ];
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Receipts fetched successfully',
        'receipts' => $receipts
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching receipts: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
