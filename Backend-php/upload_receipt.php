<?php
// Turn off error reporting for production
error_reporting(0);
ini_set('display_errors', 0);

require 'config.php';

// Set headers first to avoid any output before JSON
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// Function to send JSON response and exit
function sendResponse($status, $message, $data = null) {
    $response = [
        'status' => $status,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit;
}

// Function to send FCM notification
function sendFCMNotification($fcmToken, $title, $body, $data = []) {
    $serverKey = 'AIzaSyCe4UCuGNPlrheUzfwVnBB7Z-KSLOqoRus'; // Your FCM server key
    
    $url = 'https://fcm.googleapis.com/fcm/send';
    
    $notification = [
        'title' => $title,
        'body' => $body,
        'sound' => 'default'
    ];
    
    $fields = [
        'to' => $fcmToken,
        'notification' => $notification,
        'data' => $data
    ];

    $headers = [
        'Authorization: key=' . $serverKey,
        'Content-Type: application/json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
    
    $result = curl_exec($ch);
    curl_close($ch);
    
    return $result;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error', 'Invalid request method');
}

try {
    // Get all POST data
    $donation_id   = $_POST['donation_id'] ?? null;
    $volunteer_id  = $_POST['volunteer_id'] ?? null;
    $purpose       = $_POST['purpose'] ?? null;
    $remarks       = $_POST['remarks'] ?? null;
    $collected_at  = date('Y-m-d H:i:s');

    // Handle optional fields
    $amount_donated = !empty($_POST['amount_donated']) ? $_POST['amount_donated'] : null;
    $amount_used    = !empty($_POST['amount_used']) ? $_POST['amount_used'] : null;
    $item_desc      = !empty($_POST['item_description']) ? $_POST['item_description'] : null;
    $quantity       = !empty($_POST['quantity']) ? $_POST['quantity'] : null;

    // Validate required fields
    if (!$donation_id || !$volunteer_id || !$purpose) {
        sendResponse('error', 'Missing required fields: donation_id, volunteer_id, and purpose are required');
    }

    // Check if donation exists and get the user_id (donor) from the donation
    $donation_check = $conn->prepare("SELECT id, user_id, status FROM donations WHERE id = ?");
    $donation_check->bind_param("i", $donation_id);
    $donation_check->execute();
    $donation_result = $donation_check->get_result();
    
    if ($donation_result->num_rows === 0) {
        sendResponse('error', "Donation with ID $donation_id does not exist");
    }
    
    $donation = $donation_result->fetch_assoc();
    $user_id = $donation['user_id']; // Get the user_id from the donation (the donor)
    $donation_check->close();

    // Check if donation is assigned to this volunteer using donation_assignments table
    $assignment_check = $conn->prepare("SELECT donation_id FROM donation_assignments WHERE donation_id = ? AND volunteer_id = ?");
    $assignment_check->bind_param("ii", $donation_id, $volunteer_id);
    $assignment_check->execute();
    $assignment_check->store_result();
    
    if ($assignment_check->num_rows === 0) {
        sendResponse('error', "Donation is not assigned to volunteer ID $volunteer_id");
    }
    $assignment_check->close();

    // Check if volunteer exists
    $volunteer_check = $conn->prepare("SELECT id FROM volunteers WHERE id = ?");
    $volunteer_check->bind_param("i", $volunteer_id);
    $volunteer_check->execute();
    $volunteer_check->store_result();
    
    if ($volunteer_check->num_rows === 0) {
        sendResponse('error', "Volunteer with ID $volunteer_id does not exist");
    }
    $volunteer_check->close();

    // Check if user (donor) exists and get their FCM token
    $user_check = $conn->prepare("SELECT id, fcm_token FROM users WHERE id = ?");
    $user_check->bind_param("i", $user_id);
    $user_check->execute();
    $user_result = $user_check->get_result();
    
    if ($user_result->num_rows === 0) {
        sendResponse('error', "Donor (user) with ID $user_id does not exist for this donation");
    }
    
    $user = $user_result->fetch_assoc();
    $fcm_token = $user['fcm_token'];
    $user_check->close();

    // File Upload validation
    if (!isset($_FILES['receipt_file']) || $_FILES['receipt_file']['error'] !== UPLOAD_ERR_OK) {
        sendResponse('error', 'Please select a valid proof image');
    }

    $targetDir = "uploads/";
    if (!file_exists($targetDir)) {
        if (!mkdir($targetDir, 0755, true)) {
            sendResponse('error', 'Failed to create upload directory');
        }
    }

    // Get file info
    $fileExtension = strtolower(pathinfo($_FILES["receipt_file"]["name"], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    
    if (!in_array($fileExtension, $allowedExtensions)) {
        sendResponse('error', 'Invalid file type. Only JPG, JPEG, PNG, GIF, and PDF are allowed.');
    }

    // Generate unique filename
    $fileName = uniqid("receipt_", true) . "." . $fileExtension;
    $targetFilePath = $targetDir . $fileName;

    if (!move_uploaded_file($_FILES["receipt_file"]["tmp_name"], $targetFilePath)) {
        sendResponse('error', 'Failed to upload file');
    }

    // Prepare SQL statement
    $sql = "INSERT INTO donation_receipts 
            (donation_id, volunteer_id, user_id, amount_donated, amount_used, item_description, quantity, purpose, remarks, receipt_file, collected_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        sendResponse('error', 'Database error: ' . $conn->error);
    }

    // Bind parameters - handle null values properly
    $stmt->bind_param("iiidddissss",
        $donation_id, $volunteer_id, $user_id, 
        $amount_donated, $amount_used, $item_desc, $quantity, 
        $purpose, $remarks, $fileName, $collected_at
    );

    if ($stmt->execute()) {
        $receipt_id = $stmt->insert_id;
        
        // Update donation status to "Completed"
        $update_sql = "UPDATE donations SET status = 'Completed', collected_at = NOW() WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $donation_id);
        
        if ($update_stmt->execute()) {
            // Send notification to user if they have an FCM token
            if (!empty($fcm_token)) {
                $notificationTitle = "Receipt Uploaded";
                $notificationBody = "A receipt has been uploaded for your donation #" . $donation_id;
                $notificationData = [
                    'type' => 'receipt_uploaded',
                    'receipt_id' => $receipt_id,
                    'donation_id' => $donation_id
                ];
                
                sendFCMNotification($fcm_token, $notificationTitle, $notificationBody, $notificationData);
            }
            
            // Return data as an object
            $data = [
                'receipt_id' => $receipt_id,
                'proof_url' => "https://nqwplfz1-80.inc1.devtunnels.ms/Orphanage-app/uploads/$fileName"
            ];
            
            sendResponse('success', 'Receipt uploaded successfully', $data);
        } else {
            sendResponse('error', 'Receipt saved but failed to update donation status: ' . $update_stmt->error);
        }
        
        $update_stmt->close();
    } else {
        // Check if it's a foreign key constraint error
        if ($conn->errno == 1452) { // MySQL error code for foreign key constraint violation
            sendResponse('error', 'Database constraint error: Invalid donation, volunteer, or user ID');
        } else {
            sendResponse('error', 'Failed to save receipt: ' . $stmt->error);
        }
    }

    $stmt->close();

} catch (Exception $e) {
    sendResponse('error', 'Server error: ' . $e->getMessage());
}

$conn->close();
?>