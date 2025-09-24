<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Database configuration
$host = "localhost";
$dbname = "orphanage_app";
$username = "root";
$password = "bujji";

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["status" => "error", "message" => "Connection failed: " . $conn->connect_error]));
}

// Set charset
$conn->set_charset("utf8mb4");

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Your web-accessible base URL (without trailing slash)
define('BASE_URL', 'https://https://nqwplfz1-80.inc1.devtunnels.ms//Orphanage-app');

// Put your FCM server key here (keep private)
define('FCM_SERVER_KEY', 'AIzaSyCe4UCuGNPlrheUzfwVnBB7Z-KSLOqoRus');
?>