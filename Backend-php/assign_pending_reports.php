<?php
include 'config.php';

// This script can be run periodically to assign pending reports to volunteers
echo "Starting assignment of pending reports...\n";

// Get all pending reports
$pending_sql = "SELECT id, general_location FROM reports 
                WHERE assignment_status = 'Pending' 
                AND created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)
                ORDER BY id ASC";
$pending_result = $conn->query($pending_sql);

$assigned_count = 0;
$not_assigned_count = 0;

if ($pending_result->num_rows > 0) {
    while ($report = $pending_result->fetch_assoc()) {
        $report_id = $report['id'];
        $location = $report['general_location'];
        
        // Try to find a volunteer with matching location
        $volunteer_sql = "SELECT id FROM volunteers 
                         WHERE place LIKE CONCAT('%', ?, '%') 
                         AND approval_status = 'approved'
                         ORDER BY RAND() LIMIT 1";
        
        $volunteer_stmt = $conn->prepare($volunteer_sql);
        $volunteer_stmt->bind_param("s", $location);
        $volunteer_stmt->execute();
        $volunteer_result = $volunteer_stmt->get_result();
        
        if ($volunteer_result->num_rows > 0) {
            $volunteer = $volunteer_result->fetch_assoc();
            $volunteer_id = $volunteer['id'];
            
            // Update report with volunteer assignment
            $update_sql = "UPDATE reports 
                          SET volunteer_id = ?, status = 'Assigned to Volunteer', assignment_status = 'Assigned'
                          WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ii", $volunteer_id, $report_id);
            
            if ($update_stmt->execute()) {
                echo "Report $report_id assigned to volunteer $volunteer_id\n";
                $assigned_count++;
            } else {
                echo "Failed to assign report $report_id\n";
                $not_assigned_count++;
            }
            
            $update_stmt->close();
        } else {
            echo "No volunteer found for report $report_id (location: $location)\n";
            $not_assigned_count++;
        }
        
        $volunteer_stmt->close();
    }
} else {
    echo "No pending reports found.\n";
}

echo "Assignment completed. Assigned: $assigned_count, Not assigned: $not_assigned_count\n";
$conn->close();
?>