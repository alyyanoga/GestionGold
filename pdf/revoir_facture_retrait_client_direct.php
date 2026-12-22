<?php

// VERIFICATION DE LA SESSION ET DE L'ENTREPRISE
require_once __DIR__ . '/../includes/session_check.php';

require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

// RECUPERATION DES PARAMETRES
if (!isset($_GET['Id']) || empty($_GET['Id'])) {
    die("Identifiant du reçu manquant.");
}

$id = trim($_GET['Id']);
$nature = $_GET['Nature'] ?? '';

$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Entreprise non identifiée.");
}

// RECUPERATION DU RECU DE L'ENTREPRISE CONNECTEE
$sql = "SELECT * FROM mouvement_totales
        WHERE Regiment = ?
        AND Nature = ?
        AND company_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ssi", $id, $nature, $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = mysqli_fetch_assoc($result);

// VERIFICATION DU RECU
if (!$data) {
    http_response_code(404);
    die("Reçu introuvable ou accès non autorisé.");
}

// GENERATION DU PDF
$pdf = new FPDF();

$pdf->AddPage();

$pdf->SetFont('Arial','B',16);

$pdf->Image('../assets/Icone/Billet.png',5,5,20,20);
$pdf->Image('../assets/Icone/or.png',182,5,20,20);
$pdf->SetFont('Arial','B',22);
$pdf->SetX(55);
$pdf->Cell(100,10,'DIALLO SERVICE',1,1,'C');
$pdf->SetFont('Arial','B',16);
$pdf->Cell(190,10,"TRANSFERT D'ARGENT - ACHAT ET VENTE D'OR",0,1,'C');
$pdf->SetFont('Arial','B',10);
$pdf->Cell(190,2," CHEICK ALMAMY GUIDJO - FACE MOSQUEE YACOUBA GUINDO BAMAKO - MALI",0,1,'C');
$pdf->Cell(190,8,"Tel : (00223) 74 87 54 22 // 72 19 14 65 // 93 31 11 41 // 74 05 94 36",0,1,'C');

$pdf->Ln(2);
$pdf->SetX(140);
$pdf->Cell(20,4,'Regiment : ',0,0);
$pdf->Cell(100,4,$data['Regiment'],0,1);
$pdf->SetX(140);
$pdf->Cell(12,10,'Date : ',0,0);
$pdf->Cell(20,10, $data['Date'].' '.$data['Heure'],0,1);
$pdf->SetX(140);
$pdf->Cell(13,5,'Agent : ',0,0);
$pdf->Cell(100,5,$data['Utilisateur'],0,1);
$pdf->Ln(4);
$pdf->SetFont('Arial','B',18);
$pdf->SetX(12);
$pdf->Cell(180,8,"RECU DE TRANSACTION","BT",1,'C');
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Nom Client : ',0,0);
$pdf->Cell(100,8,$data['Client'],0,1);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,6,'Beneficiaire : ',0,0);
$pdf->Cell(100,6,$data['Nom_R_client'],0,1);
$pdf->SetX(12);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(180,8,"DETAILS OPERATIONS","BT",1,'C');
$pdf->SetFont('Arial','B',11);
$pdf->Cell(20,10,'Montant : ',0,0);
$pdf->Cell(10,10, number_format($data['Montant_retrait'],0,' ',' ') . ' FCFA',0,1);
$pdf->SetX(118);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(35,-11,'Type Operation : ',0,0);
$pdf->Cell(15,-11,$data['Transactions'],0,1);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(20,25,'En lettre : ',0,0);
$pdf->Cell(100,25,convertir_en_lettres($data['Montant_retrait']).' francs CFA',0,1);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(32,5,'Signature Agent: ',0,0);
$pdf->Cell(20,5,'___________________',0,1);
$pdf->SetX(118);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(32,-5,'Signature Client: ',0,0);
$pdf->Cell(20,-5,'___________________',0,1);

$pdf->Ln(5);

$pdf->Cell(190,10,'Merci pour votre confiance',0,1,'C');
/**--------DEUXIEME FACTURE--------- */
$pdf->Ln(8);
$pdf->SetFont('Arial','B',16);

$pdf->Image('../assets/Icone/Billet.png',5,137,20,20);
$pdf->Image('../assets/Icone/or.png',182,137,20,20);
$pdf->SetFont('Arial','B',22);
$pdf->SetX(55);
$pdf->Cell(100,10,'DIALLO SERVICE',1,1,'C');
$pdf->SetFont('Arial','B',16);
$pdf->Cell(190,10,"TRANSFERT D'ARGENT - ACHAT ET VENTE D'OR",0,1,'C');
$pdf->SetFont('Arial','B',10);
$pdf->Cell(190,2," CHEICK ALMAMY GUIDJO - FACE MOSQUEE YACOUBA GUINDO BAMAKO - MALI",0,1,'C');
$pdf->Cell(190,8,"Tel : (00223) 74 87 54 22 // 72 19 14 65 // 93 31 11 41 // 74 05 94 36",0,1,'C');

$pdf->Ln(2);
$pdf->SetX(140);
$pdf->Cell(20,4,'Regiment : ',0,0);
$pdf->Cell(100,4,$data['Regiment'],0,1);
$pdf->SetX(140);
$pdf->Cell(12,10,'Date : ',0,0);
$pdf->Cell(20,10, $data['Date'].' '.$data['Heure'],0,1);
$pdf->SetX(140);
$pdf->Cell(13,5,'Agent : ',0,0);
$pdf->Cell(100,5,$data['Utilisateur'],0,1);
$pdf->Ln(4);
$pdf->SetFont('Arial','B',18);
$pdf->SetX(12);
$pdf->Cell(180,8,"RECU DE TRANSACTION","BT",1,'C');
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,8,'Nom Client : ',0,0);
$pdf->Cell(100,8,$data['Client'],0,1);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(50,6,'Beneficiaire : ',0,0);
$pdf->Cell(100,6,$data['Nom_R_client'],0,1);
$pdf->SetX(12);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(180,8,"DETAILS OPERATIONS","BT",1,'C');
$pdf->SetFont('Arial','B',11);
$pdf->Cell(20,10,'Montant : ',0,0);
$pdf->Cell(10,10, number_format($data['Montant_retrait'],0,' ',' ') . ' FCFA',0,1);
$pdf->SetX(118);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(35,-11,'Type Operation : ',0,0);
$pdf->Cell(15,-11,$data['Transactions'],0,1);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(20,25,'En lettre : ',0,0);
$pdf->Cell(100,25,convertir_en_lettres($data['Montant_retrait']).' francs CFA',0,1);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(32,4,'Signature Agent: ',0,0);
$pdf->Cell(20,4,'___________________',0,1);
$pdf->SetX(118);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(32,-4,'Signature Client: ',0,0);
$pdf->Cell(20,-4,'___________________',0,1);

$pdf->Ln(5);

$pdf->Cell(190,10,'Merci pour votre confiance',0,1,'C');

$pdf->Output();
?>