<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once 'config.php';

$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->user_id) && !empty($data->fcm_token)) {
    $query = "UPDATE users SET fcm_token = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("si", $data->fcm_token, $data->user_id);
    
    if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(array("success" => true, "message" => "FCM token updated"));
    } else {
        http_response_code(503);
        echo json_encode(array("success" => false, "message" => "Unable to update FCM token"));
    }
} else {
    http_response_code(400);
    echo json_encode(array("success" => false, "message" => "Data is incomplete"));
}
?>