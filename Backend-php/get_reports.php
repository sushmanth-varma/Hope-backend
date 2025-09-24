<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "your_database_name");

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_id'])) {
    $reportId = $_POST['report_id'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];

    $stmt = $conn->prepare("UPDATE reports SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $notes, $reportId);
    $stmt->execute();
}

// Fetch reports
$result = $conn->query("SELECT * FROM reports ORDER BY id DESC");
?>