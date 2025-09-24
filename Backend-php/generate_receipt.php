<?php
require 'config.php';
require __DIR__ . '/fpdf/fpdf.php';

$receipt_id = $_GET['receipt_id'] ?? null;
if (!$receipt_id) die("Receipt ID required");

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

if (!$receipt) die("Receipt not found");

$pdf = new FPDF();
$pdf->AddPage();

// Add a logo if you have one
if(file_exists('logo.png')){
    $pdf->Image('logo.png',10,10,30);
}
$pdf->SetFont('Arial','B',20);
$pdf->Cell(0,15,'Donation Receipt',0,1,'C');
$pdf->Ln(5);

// Draw a line below the header
$pdf->SetLineWidth(0.5);
$pdf->Line(10, 35, 200, 35);
$pdf->Ln(10);

// Donor & Volunteer Info
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Receipt No:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$receipt['id'],0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Donor:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$receipt['donor_name'],0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Volunteer:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$receipt['volunteer_name'],0,1);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Orphanage:',0,0);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,$receipt['orphanage_name'],0,1);

$pdf->Ln(5);

// Donation Details Table
$pdf->SetFont('Arial','B',12);
$pdf->SetFillColor(200,200,200);
$pdf->Cell(50,8,'Donation Type',1,0,'C',true);
$pdf->Cell(60,8,'Cause',1,0,'C',true);
$pdf->Cell(40,8,'Amount/Item',1,0,'C',true);
$pdf->Cell(40,8,'Quantity/Used',1,1,'C',true);

$pdf->SetFont('Arial','',12);
$pdf->Cell(50,8,$receipt['donation_type'],1);
$pdf->Cell(60,8,$receipt['cause'],1);

if(strtolower($receipt['donation_type']) === 'monetary'){
    $pdf->Cell(40,8,$receipt['amount_donated'],1);
    $pdf->Cell(40,8,$receipt['amount_used'],1,1);
} else {
    $pdf->Cell(40,8,$receipt['item_description'],1);
    $pdf->Cell(40,8,$receipt['quantity'],1,1);
}

// Purpose and Remarks
$pdf->Ln(5);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,8,'Purpose:',0,1);
$pdf->SetFont('Arial','',12);
$pdf->MultiCell(0,8,$receipt['purpose']);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,8,'Remarks:',0,1);
$pdf->SetFont('Arial','',12);
$pdf->MultiCell(0,8,$receipt['remarks']);

$pdf->Ln(5);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,'Collected At: '.$receipt['collected_at'],0,1);

// Proof image if exists
if ($receipt['receipt_file'] && file_exists("uploads/".$receipt['receipt_file'])) {
    $pdf->Ln(5);
    $pdf->SetFont('Arial','B',12);
    $pdf->Cell(0,8,'Proof Image:',0,1);
    $pdf->Image("uploads/".$receipt['receipt_file'], 10, $pdf->GetY(), 80);
}

// Create a unique, safe filename using donor name and receipt ID
$donorName = preg_replace('/[^A-Za-z0-9_\-]/', '', $receipt['donor_name']); // remove unsafe chars
$filename = "receipt_{$donorName}_{$receipt_id}.pdf";

// Set headers so browser recognizes filename
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="'.$filename.'"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Output PDF
$pdf->Output('I'); // 'I' opens in browser; 'D' forces download

?>
