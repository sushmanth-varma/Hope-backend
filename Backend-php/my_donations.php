<?php
header('Content-Type: application/json');

require_once 'config.php';

$userId = $_GET['user_id'];

try {
    
    // Now find donations matching either email or phone
    $stmt = $conn->prepare("SELECT 
            donation_type, 
            cause, 
            amount, 
            item_description, 
            quantity, 
            status, 
            donation_date,
            orphanage_name
        FROM donations 
        WHERE user_id=?
        ORDER BY donation_date DESC");
    
    if (!$stmt) {
        throw new Exception("DB prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s",  $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $donations = [];
    while ($row = $result->fetch_assoc()) {
        // Format amount for display
        if ($row['amount'] > 0) {
            $row['amount'] = number_format($row['amount'], 2);
        }
        $donations[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $donations
    ]);

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} finally {
    $conn->close();
}
?>