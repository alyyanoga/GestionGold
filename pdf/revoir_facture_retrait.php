
<?php

// ======================================================
// 1. VERIFICATION DE LA SESSION ET DE L'ENTREPRISE
// ======================================================

require_once __DIR__ . '/../includes/session_check.php';

require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

// ======================================================
// 2. VERIFICATION DE L'IDENTIFIANT DU RECU
// ======================================================

if (!isset($_GET['Id']) || empty($_GET['Id'])) {
    die("Identifiant du reçu manquant.");
}

$id = trim($_GET['Id']);

$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Entreprise non identifiée.");
}

// ======================================================
// 3. RECUPERATION DU RECU DE L'ENTREPRISE CONNECTEE
// ======================================================

$sql = "
    SELECT *
    FROM mouvement_totales
    WHERE Regiment = ?
    AND company_id = ?
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Erreur de préparation de la requête du reçu.");
}

mysqli_stmt_bind_param($stmt, "si", $id, $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Vérifier que le reçu appartient à l'entreprise
if (!$data) {
    http_response_code(404);
    die("Reçu introuvable ou accès non autorisé.");
}

// ======================================================
// 4. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// ======================================================

$stmt = $conn->prepare("
    SELECT
        nom,
        responsable,
        activite,
        adresse,
        telephone1,
        telephone2,
        telephone3,
        email,
        logo1,
        logo2
    FROM entreprises
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    die("Erreur de préparation des informations de l'entreprise.");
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
// 5. PREPARATION DES INFORMATIONS DE L'ENTREPRISE
// ======================================================

$nom_entreprise = $entreprise['nom'] ?? '';
$activite       = $entreprise['activite'] ?? '';
$adresse        = $entreprise['adresse'] ?? '';
$email          = $entreprise['email'] ?? '';

// Téléphones
$telephones = array_filter([
    $entreprise['telephone1'] ?? '',
    $entreprise['telephone2'] ?? '',
    $entreprise['telephone3'] ?? ''
]);

$telephone_affiche = implode(' // ', $telephones);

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
// 6. GENERATION DE LA FACTURE PDF
// ======================================================

$pdf = new FPDF();
$pdf->AddPage();

// ======================================================
// 7. PREMIER RECU : EN-TETE DE L'ENTREPRISE
// ======================================================

$logo1 = $entreprise['logo1'] ?? '';
$logo2 = $entreprise['logo2'] ?? '';

// Chemins physiques des logos
$cheminLogo1 = dirname(__DIR__) . '/' . ltrim($logo1, '/\\');
$cheminLogo2 = dirname(__DIR__) . '/' . ltrim($logo2, '/\\');

// Logo gauche
if (!empty($logo1) && is_file($cheminLogo1)) {
    $pdf->Image($cheminLogo1, 5, 5, 18, 18);
}

// Logo droit
if (!empty($logo2) && is_file($cheminLogo2)) {
    $pdf->Image($cheminLogo2, 182, 5, 18, 18);
}

// Nom de l'entreprise
$pdf->SetFont('Arial', 'B', 22);
$pdf->SetX(30);

$pdf->Cell(
    150,
    10,
    convertirPDF($nom_entreprise),
    1,
    1,
    'C'
);

// Activité
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetXY(27, 22);

$pdf->MultiCell(
    150,
    5,
    convertirPDF($activite),
    0,
    'C'
);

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

// Téléphones
if (!empty($telephone_affiche)) {

    $pdf->Cell(
        190,
        6,
        convertirPDF("Tel : " . $telephone_affiche),
        0,
        1,
        'C'
    );
}

// EMAIL
if (!empty($email)) {

    $pdf->SetFont('Arial', 'B', 9);

    $pdf->Cell(
        190,
        5,
        convertirPDF("Email : " . $email),
        0,
        1,
        'C'
    );
}

// ======================================================
// 8. INFORMATIONS DU RECU
// ======================================================

$pdf->Ln(2);

$pdf->SetX(110);
$pdf->Cell(20, 4, 'Regiment : ', 0, 0);
$pdf->Cell(100, 4, convertirPDF($data['Regiment']), 0, 1);

$pdf->SetX(110);
$pdf->Cell(12, 10, 'Date : ', 0, 0);
$pdf->Cell(
    20,
    10,
    convertirPDF($data['Date'] . ' ' . $data['Heure']),
    0,
    1
);

$pdf->SetX(110);
$pdf->Cell(13, 5, 'Agent : ', 0, 0);
$pdf->Cell(150, 5, convertirPDF($data['Utilisateur']), 0, 1);

$pdf->Ln(4);

// ======================================================
// 9. TITRE DU RECU
// ======================================================

$pdf->SetFont('Arial', 'B', 18);
$pdf->SetX(12);

$pdf->Cell(
    180,
    8,
    convertirPDF("RECU DE TRANSACTION"),
    "BT",
    1,
    'C'
);

// ======================================================
// 10. INFORMATIONS DU CLIENT
// ======================================================

$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(50, 8, convertirPDF('Nom Client : '), 0, 0);
$pdf->Cell(100, 8, convertirPDF($data['Client']), 0, 1);

$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(50, 6, convertirPDF('Beneficiaire : '), 0, 0);
$pdf->Cell(100, 6, convertirPDF($data['Nom_R_client']), 0, 1);

// ======================================================
// 11. DETAILS DES OPERATIONS
// ======================================================

$pdf->SetX(12);
$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(
    180,
    8,
    convertirPDF("DETAILS OPERATIONS"),
    "BT",
    1,
    'C'
);

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(20, 10, convertirPDF('Montant : '), 0, 0);

$pdf->Cell(
    10,
    10,
    number_format($data['Montant_retrait'], 0, ',', ' ') . ' FCFA',
    0,
    1
);

// Type opération
$pdf->SetX(118);
$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(35, -11, convertirPDF('Type Operation : '), 0, 0);
$pdf->Cell(15, -11, convertirPDF($data['Transactions']), 0, 1);

// Montant en lettres
$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(20, 25, convertirPDF('En lettre : '), 0, 0);

$pdf->Cell(
    100,
    25,
    convertirPDF(
        convertir_en_lettres($data['Montant_retrait']) . ' francs CFA'
    ),
    0,
    1
);

// Signatures
$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(32, 4, convertirPDF('Signature Agent : '), 0, 0);
$pdf->Cell(20, 4, '___________________', 0, 1);

$pdf->SetX(118);

$pdf->Cell(32, -4, convertirPDF('Signature Client : '), 0, 0);
$pdf->Cell(20, -4, '___________________', 0, 1);

$pdf->Ln(3);

$pdf->Cell(
    190,
    10,
    convertirPDF('Merci pour votre confiance'),
    0,
    1,
    'C'
);

// ======================================================
// 12. DEUXIEME RECU : EN-TETE DE L'ENTREPRISE
// ======================================================

$pdf->Ln(10);

$pdf->SetFont('Arial', 'B', 16);

// Logo gauche
if (!empty($logo1) && is_file($cheminLogo1)) {
    $pdf->Image($cheminLogo1, 5, 147, 18, 18);
}

// Logo droit
if (!empty($logo2) && is_file($cheminLogo2)) {
    $pdf->Image($cheminLogo2, 182, 147, 18, 18);
}

// Nom de l'entreprise
$pdf->SetFont('Arial', 'B', 22);
$pdf->SetXY(30, 147);

$pdf->Cell(
    150,
    10,
    convertirPDF($nom_entreprise),
    1,
    1,
    'C'
);

// Activité
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetXY(27, 160);

$pdf->MultiCell(
    150,
    5,
    convertirPDF($activite),
    0,
    'C'
);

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

// Téléphones
if (!empty($telephone_affiche)) {

    $pdf->Cell(
        190,
        6,
        convertirPDF("Tel : " . $telephone_affiche),
        0,
        1,
        'C'
    );
}

// EMAIL
if (!empty($email)) {

    $pdf->SetFont('Arial', 'B', 9);

    $pdf->Cell(
        190,
        5,
        convertirPDF("Email : " . $email),
        0,
        1,
        'C'
    );
}

// ======================================================
// 13. INFORMATIONS DU DEUXIEME RECU
// ======================================================

$pdf->Ln(2);

$pdf->SetX(110);
$pdf->Cell(20, 4, 'Regiment : ', 0, 0);
$pdf->Cell(100, 4, convertirPDF($data['Regiment']), 0, 1);

$pdf->SetX(110);
$pdf->Cell(12, 10, 'Date : ', 0, 0);

$pdf->Cell(
    20,
    10,
    convertirPDF($data['Date'] . ' ' . $data['Heure']),
    0,
    1
);

$pdf->SetX(110);
$pdf->Cell(13, 5, 'Agent : ', 0, 0);
$pdf->Cell(150, 5, convertirPDF($data['Utilisateur']), 0, 1);

$pdf->Ln(4);

// ======================================================
// 14. TITRE DU DEUXIEME RECU
// ======================================================

$pdf->SetFont('Arial', 'B', 18);
$pdf->SetX(12);

$pdf->Cell(
    180,
    8,
    convertirPDF("RECU DE TRANSACTION"),
    "BT",
    1,
    'C'
);

// ======================================================
// 15. INFORMATIONS DU CLIENT
// ======================================================

$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(50, 8, convertirPDF('Nom Client : '), 0, 0);
$pdf->Cell(100, 8, convertirPDF($data['Client']), 0, 1);

$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(50, 6, convertirPDF('Beneficiaire : '), 0, 0);
$pdf->Cell(100, 6, convertirPDF($data['Nom_R_client']), 0, 1);

// ======================================================
// 16. DETAILS DES OPERATIONS
// ======================================================

$pdf->SetX(12);
$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(
    180,
    8,
    convertirPDF("DETAILS OPERATIONS"),
    "BT",
    1,
    'C'
);

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(20, 10, convertirPDF('Montant : '), 0, 0);

$pdf->Cell(
    10,
    10,
    number_format($data['Montant_retrait'], 0, ',', ' ') . ' FCFA',
    0,
    1
);

// Type opération
$pdf->SetX(118);
$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(35, -11, convertirPDF('Type Operation : '), 0, 0);
$pdf->Cell(15, -11, convertirPDF($data['Transactions']), 0, 1);

// Montant en lettres
$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(20, 23, convertirPDF('En lettre : '), 0, 0);

$pdf->Cell(
    100,
    23,
    convertirPDF(
        convertir_en_lettres($data['Montant_retrait']) . ' francs CFA'
    ),
    0,
    1
);

// Signatures
$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(32, 2, convertirPDF('Signature Agent : '), 0, 0);
$pdf->Cell(20, 2, '___________________', 0, 1);

$pdf->SetX(118);

$pdf->Cell(32, -2, convertirPDF('Signature Client : '), 0, 0);
$pdf->Cell(20, -2, '___________________', 0, 1);

$pdf->SetY(265);

$pdf->Cell(
    190,
    10,
    convertirPDF('Merci pour votre confiance'),
    0,
    1,
    'C'
);

// ======================================================
// 17. AFFICHAGE DU PDF
// ======================================================

$pdf->Output();

?>
