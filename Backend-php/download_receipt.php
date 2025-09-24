<?php
require 'config.php';
require 'fpdf/fpdf.php';

$receipt_id = $_GET['receipt_id'] ?? null;
$type = $_GET['type'] ?? "download"; // default: download

if (!$receipt_id) {
    die("Receipt ID required");
}

// ✅ Fetch receipt + donation details
$sql = "SELECT r.*, d.donation_type, d.cause, d.orphanage_name,
               u.username AS donor_name, v.full_name AS volunteer_name
        FROM donation_receipts r
        JOIN donations d ON r.donation_id = d.id
        JOIN users u ON r.user_id = u.id
        JOIN volunteers v ON r.volunteer_id = v.id
        WHERE r.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $receipt_id);
$stmt->execute();
$result = $stmt->get_result();
$receipt = $result->fetch_assoc();

if (!$receipt) {
    die("Receipt not found");
}

$pdf = new FPDF();
$pdf->AddPage();

$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Donation Receipt',0,1,'C');
$pdf->Ln(5);

$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,'Receipt No: '.$receipt['id'],0,1);
$pdf->Cell(0,8,'Donor: '.$receipt['donor_name'],0,1);
$pdf->Cell(0,8,'Volunteer: '.$receipt['volunteer_name'],0,1);
$pdf->Cell(0,8,'Orphanage: '.$receipt['orphanage_name'],0,1);
$pdf->Ln(5);

$pdf->Cell(0,8,'Donation Type: '.$receipt['donation_type'],0,1);
$pdf->Cell(0,8,'Cause: '.$receipt['cause'],0,1);

// ✅ Show based on type
if (strtolower($receipt['donation_type']) === 'monetary') {
    $pdf->Cell(0,8,'Amount Donated: '.$receipt['amount_donated'],0,1);
    $pdf->Cell(0,8,'Amount Used: '.$receipt['amount_used'],0,1);
} else {
    $pdf->Cell(0,8,'Item: '.$receipt['item_description'],0,1);
    $pdf->Cell(0,8,'Quantity: '.$receipt['quantity'],0,1);
}

$pdf->MultiCell(0,8,'Purpose: '.$receipt['purpose']);
$pdf->MultiCell(0,8,'Remarks: '.$receipt['remarks']);
$pdf->Cell(0,8,'Collected At: '.$receipt['collected_at'],0,1);
$pdf->Ln(5);

// ✅ Add proof image
if ($receipt['receipt_file'] && file_exists("uploads/".$receipt['receipt_file'])) {
    $pdf->Cell(0,8,'Proof Image:',0,1);
    $pdf->Image("uploads/".$receipt['receipt_file'], 10, $pdf->GetY(), 80);
}

$pdf->Ln(15);
$pdf->Cell(0,8,'System generated receipt',0,1,'C');

// ✅ Output type (Preview OR Download)
$filename = "donation_receipt_".$receipt_id.".pdf";
if ($type === "preview") {
    $pdf->Output("I", $filename); // Inline preview
} else {
    $pdf->Output("D", $filename); // Force download
}
?>
