
<?php

// ======================================================
// 1. VERIFICATION DE LA SESSION ET DE L'ENTREPRISE
// ======================================================

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Entreprise non identifiée.");
}
// Fonction de conversion pour FPDF
function convertirPDF($texte)
{
    return iconv(
        'UTF-8',
        'Windows-1252//TRANSLIT',
        (string)$texte
    );
}
// ======================================================
// 2. VERIFICATION DE L'IDENTIFIANT DU RECU
// ======================================================

if (!isset($_GET['Id']) || trim($_GET['Id']) === '') {
    die("Identifiant du reçu manquant.");
}

$id = trim($_GET['Id']);
$nature = $_GET['Nature'] ?? '';

// ======================================================
// 3. RECUPERATION DU RECU DE L'ENTREPRISE CONNECTEE
// ======================================================

$sql = "SELECT *
        FROM mouvement_totales
        WHERE Regiment = ?
        AND Nature = ?
        AND company_id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Erreur lors de la préparation de la requête du reçu.");
}

$stmt->bind_param("ssi", $id,$nature, $company_id);
$stmt->execute();

$result = $stmt->get_result();
$data = $result->fetch_assoc();

$stmt->close();

if (!$data) {
    http_response_code(404);
    die("Reçu introuvable ou accès non autorisé.");
}

// ======================================================
// 4. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// ======================================================

$stmt = $conn->prepare("
    SELECT nom, responsable, activite, adresse,
           telephone1, telephone2, telephone3,
           email, logo1, logo2
    FROM entreprises
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    die("Erreur lors de la préparation des informations de l'entreprise.");
}

$stmt->bind_param("i", $company_id);
$stmt->execute();

$resultat = $stmt->get_result();
$entreprise = $resultat->fetch_assoc();

$stmt->close();

if (!$entreprise) {
    die("Impossible de récupérer les informations de l'entreprise.");
}

// ======================================================
// 5. FONCTION POUR AFFICHER L'ENTETE DE L'ENTREPRISE
// ======================================================

function afficherEnteteDepot($pdf, $entreprise, $yLogo, $yNom, $yActivite)
{
    $nom      = $entreprise['nom'] ?? '';
    $activite = $entreprise['activite'] ?? '';
    $adresse  = $entreprise['adresse'] ?? '';
    $email    = $entreprise['email'] ?? '';

    $telephones = array_filter([
        $entreprise['telephone1'] ?? '',
        $entreprise['telephone2'] ?? '',
        $entreprise['telephone3'] ?? ''
    ]);

    $ligneTelephone = "Tel : " . implode(" // ", $telephones);

    // Logos de l'entreprise
    $logo1 = $entreprise['logo1'] ?? '';
    $logo2 = $entreprise['logo2'] ?? '';

    $cheminLogo1 = dirname(__DIR__) . '/' . ltrim($logo1, '/\\');
    $cheminLogo2 = dirname(__DIR__) . '/' . ltrim($logo2, '/\\');

    // Logo gauche
    if (!empty($logo1) && file_exists($cheminLogo1)) {
        $pdf->Image($cheminLogo1, 5, $yLogo, 18, 18);
    }

    // Logo droit
    if (!empty($logo2) && file_exists($cheminLogo2)) {
        $pdf->Image($cheminLogo2, 182, $yLogo, 18, 18);
    }

    // Nom de l'entreprise
    $pdf->SetFont('Arial', 'B', 22);
    $pdf->SetXY(30, $yNom);
    $pdf->Cell(150, 10, utf8_decode($nom), 1, 1, 'C');

    // Activité
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetXY(27, $yActivite-8);
    $pdf->MultiCell(150, 3, utf8_decode($activite), 0, 'C');

 // ------------------------------------------------------
// ADRESSE
// ------------------------------------------------------

$pdf->SetFont('Arial', 'B', 10);

if (!empty($adresse)) {

    $adressePDF = convertirPDF($adresse);

    // Largeur fixe de 150 mm
    $largeur = 150;

    // Centrer le bloc sur la page
    $x = ($pdf->GetPageWidth() - $largeur) / 2;

    $pdf->SetX($x);

    $pdf->MultiCell(
        $largeur,
        5,
        $adressePDF,
        0,
        'C'
    );
}

// Repositionnement automatique après l'adresse
$pdf->SetY($pdf->GetY() + 1);

    // Téléphones
    if (!empty($telephones)) {
        $pdf->Cell(
            190,
            6,
            utf8_decode($ligneTelephone),
            0,
            1,
            'C'
        );
    }

    // Adresse e-mail
    if (!empty($email)) {
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(
            190,
            5,
            utf8_decode("Email : " . $email),
            0,
            1,
            'C'
        );
    }
}

// ======================================================
// 6. FONCTION POUR AFFICHER LES DETAILS DU RECU
// ======================================================

function afficherDetailsDepot($pdf, $data)
{
    $pdf->Ln(2);

    // Informations du reçu
    $pdf->SetX(110);
    $pdf->Cell(20, 4, 'Regiment : ', 0, 0);
    $pdf->Cell(100, 4, $data['Regiment'], 0, 1);

    $pdf->SetX(110);
    $pdf->Cell(12, 10, 'Date : ', 0, 0);
    $pdf->Cell(20, 10, $data['Date'] . ' ' . $data['Heure'], 0, 1);

    $pdf->SetX(110);
    $pdf->Cell(13, 5, 'Agent : ', 0, 0);
    $pdf->Cell(150, 5, $data['Utilisateur'], 0, 1);

    $pdf->Ln(4);

    // Titre du reçu
    $pdf->SetFont('Arial', 'B', 18);
    $pdf->SetX(12);
    $pdf->Cell(180, 8, "RECU DE TRANSACTION", "BT", 1, 'C');

    // Client
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(50, 8, 'Nom Client : ', 0, 0);
    $pdf->Cell(100, 8, $data['Client'], 0, 1);

    // Bénéficiaire
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(50, 6, 'Beneficiaire : ', 0, 0);
    $pdf->Cell(100, 6, $data['Nom_R_client'], 0, 1);

    // Détails des opérations
    $pdf->SetX(12);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(180, 8, "DETAILS OPERATIONS", "BT", 1, 'C');

    // Montant du dépôt
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(20, 10, 'Montant : ', 0, 0);
    $pdf->Cell(
        10,
        10,
        number_format((float)$data['Montant_retrait'], 0, ' ', ' ') . ' FCFA',
        0,
        1
    );

    // Type d'opération
    $pdf->SetX(118);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(35, -11, 'Type Operation : ', 0, 0);
    $pdf->Cell(15, -11, $data['Transactions'], 0, 1);

    // Montant en lettres
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(20, 25, 'En lettre : ', 0, 0);
    $pdf->Cell(
        100,
        25,
        convertir_en_lettres($data['Montant_retrait']) . ' francs CFA',
        0,
        1
    );

    // Signature agent
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(32, 2, 'Signature Agent: ', 0, 0);
    $pdf->Cell(20, 2, '___________________', 0, 1);

    // Signature client
    $pdf->SetX(118);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(32, -2, 'Signature Client: ', 0, 0);
    $pdf->Cell(20, -2, '___________________', 0, 1);
}

// ======================================================
// 7. GENERATION DU PDF
// ======================================================

$pdf = new FPDF();
$pdf->AddPage();

// ======================================================
// PREMIER EXEMPLAIRE DU RECU
// ======================================================

afficherEnteteDepot(
    $pdf,
    $entreprise,
    5,
    5,
    25
);

afficherDetailsDepot($pdf, $data);

$pdf->Ln(4);
$pdf->Cell(190, 8, 'Merci pour votre confiance', 0, 1, 'C');

// ======================================================
// DEUXIEME EXEMPLAIRE DU RECU
// ======================================================

$pdf->SetY(145);

afficherEnteteDepot(
    $pdf,
    $entreprise,
    147,
    147,
    168
);

afficherDetailsDepot($pdf, $data);

$pdf->SetY(265);
$pdf->Cell(190, 10, 'Merci pour votre confiance', 0, 1, 'C');

// ======================================================
// 8. AFFICHAGE DU PDF
// ======================================================

$pdf->Output();

?>
