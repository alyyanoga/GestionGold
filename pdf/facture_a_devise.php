
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

// ======================================================
// 1. FONCTION DE CONVERSION DES TEXTES
// ======================================================

function txt($texte)
{
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', (string)$texte);
}

// ======================================================
// 2. VERIFICATION DES IDENTIFIANTS
// ======================================================

if (!isset($_GET['Id']) || empty($_GET['Id'])) {
    die("Identifiant du reçu manquant.");
}

$id = (int) $_GET['Id'];
$company_id = (int) ($_SESSION['company_id'] ?? 0);

if ($id <= 0 || $company_id <= 0) {
    die("Identifiant invalide ou entreprise non identifiée.");
}

// ======================================================
// 3. RECUPERATION DU MOUVEMENT
// ======================================================

$sql = "SELECT *
        FROM mouvement_totales
        WHERE Regiment = ?
        AND company_id = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Erreur SQL mouvement : " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "ii", $id, $company_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data) {
    die("Aucun mouvement trouvé.");
}

// ======================================================
// 4. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// ======================================================

$sqlEntreprise = "SELECT
                    nom,
                    adresse,
                    telephone1,
                    telephone2,
                    telephone3,
                    email,
                    activite,
                    logo1,
                    logo2
                  FROM entreprises
                  WHERE id = ?
                  LIMIT 1";

$stmtEntreprise = mysqli_prepare($conn, $sqlEntreprise);

if (!$stmtEntreprise) {
    die("Erreur SQL entreprise : " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmtEntreprise, "i", $company_id);
mysqli_stmt_execute($stmtEntreprise);

$resultEntreprise = mysqli_stmt_get_result($stmtEntreprise);
$entreprise = mysqli_fetch_assoc($resultEntreprise);

mysqli_stmt_close($stmtEntreprise);

if (!$entreprise) {
    die("Entreprise introuvable.");
}

// ======================================================
// 5. RECUPERATION AUTOMATIQUE DES LOGOS
// ======================================================

function cheminLogoPDF($logo)
{
    if (empty($logo)) {
        return false;
    }

    $chemin = __DIR__ . '/../' . ltrim($logo, '/\\');

    if (file_exists($chemin)) {
        return $chemin;
    }

    return false;
}

// ======================================================
// 6. EN-TETE AUTOMATIQUE DE L'ENTREPRISE
// ======================================================

function afficherEnteteEntreprise($pdf, $entreprise, $positionY)
{
    // ==================================================
    // LOGOS
    // ==================================================

    $logoGauche = cheminLogoPDF($entreprise['logo1'] ?? '');
    $logoDroite = cheminLogoPDF($entreprise['logo2'] ?? '');

    if ($logoGauche) {
        $pdf->Image($logoGauche, 5, $positionY, 18, 18);
    }

    if ($logoDroite) {
        $pdf->Image($logoDroite, 182, $positionY, 18, 18);
    }

    // ==================================================
    // NOM DE L'ENTREPRISE
    // ==================================================

    $pdf->SetFont('Arial', 'B', 22);
    $pdf->SetXY(30, $positionY);

    $pdf->Cell(
        150,
        10,
        txt($entreprise['nom'] ?? ''),
        1,
        1,
        'C'
    );

    // ==================================================
    // ACTIVITE EN MULTICELL
    // ==================================================

    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetXY(28, $positionY + 11);

    $activite = trim($entreprise['activite'] ?? '');

    if ($activite !== '') {

        $pdf->MultiCell(
            150,
            5,
            txt($activite),
            0,
            'C'
        );

    }

    // Position après l'activité
    $positionSuivante = $pdf->GetY() + 1;

   // ==================================================
// ADRESSE EN MULTICELL CENTRÉE
// ==================================================

$pdf->SetFont('Arial', 'B', 10);

$adresse = trim($entreprise['adresse'] ?? '');

if ($adresse !== '') {

    // Largeur fixe de 150 mm
    $largeur = 150;

    // Calculer la position horizontale pour centrer le bloc
    $x = ($pdf->GetPageWidth() - $largeur) / 2;

    $pdf->SetXY($x, $positionSuivante);

    $pdf->MultiCell(
        $largeur,
        5,
        txt($adresse),
        0,
        'C'
    );

}

    // Position automatique après l'adresse
    $positionApresAdresse = $pdf->GetY() + 1;
    $pdf->SetY($positionApresAdresse);

    // ==================================================
    // TELEPHONES
    // ==================================================

    $telephones = [];

    foreach (['telephone1', 'telephone2', 'telephone3'] as $champ) {

        if (!empty($entreprise[$champ])) {
            $telephones[] = $entreprise[$champ];
        }

    }

    if (!empty($telephones)) {

        $texteTelephone = 'Tel : ' . implode(' // ', $telephones);

        $pdf->SetFont('Arial', 'B', 10);

        $pdf->Cell(
            190,
            5,
            txt($texteTelephone),
            0,
            1,
            'C'
        );

    }

    // ==================================================
    // EMAIL
    // ==================================================

    $email = trim($entreprise['email'] ?? '');

    if ($email !== '') {

        $pdf->SetFont('Arial', 'B', 10);

        $pdf->Cell(
            190,
            5,
            txt('Email : ' . $email),
            0,
            1,
            'C'
        );

    }
}

// ======================================================
// 7. CREATION DU PDF
// ======================================================

$pdf = new FPDF();
$pdf->AddPage();

// ======================================================
// PREMIER REÇU
// ======================================================

afficherEnteteEntreprise($pdf, $entreprise, 5);

$pdf->Ln(2);

$pdf->SetX(110);
$pdf->Cell(20, 4, 'Regiment : ', 0, 0);
$pdf->Cell(100, 4, $data['Regiment'], 0, 1);

$pdf->SetX(110);
$pdf->Cell(12, 10, 'Date : ', 0, 0);
$pdf->Cell(20, 10, $data['Date'] . ' ' . $data['Heure'], 0, 1);

$pdf->SetX(110);
$pdf->Cell(13, 5, 'Agent : ', 0, 0);
$pdf->Cell(150, 5, txt($data['Utilisateur']), 0, 1);

$pdf->Ln(4);

$pdf->SetFont('Arial', 'B', 18);
$pdf->SetX(12);
$pdf->Cell(180, 8, "RECU DE TRANSACTION", "BT", 1, 'C');

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(30, 8, 'Nom Client : ', 0, 0);
$pdf->Cell(100, 8, txt($data['Client']), 0, 1);

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(30, 6, 'Beneficiaire : ', 0, 0);
$pdf->Cell(100, 6, txt($data['Nom_R_client']), 0, 1);

$pdf->SetX(12);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(180, 8, "DETAILS OPERATIONS", "BT", 1, 'C');

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(35, 8, 'Type Operation : ', 0, 0);
$pdf->Cell(0, 8, txt($data['Transactions']), 0, 1);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(20, 4, 'Montant $$$ : ', 0, 0);
$pdf->SetX(35);

$pdf->Cell(
    0,
    4,
    number_format($data['Quantite'], 0, ' ', ' ') . ' $',
    0,
    1
);

$pdf->SetX(80);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, -4, 'Taux : ', 0, 0);

$pdf->SetX(95);
$pdf->Cell(0, -4, $data['Prix'], 0, 1);

$pdf->SetX(125);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 4, 'Montant XOF : ', 0, 0);

$pdf->SetX(155);

$pdf->Cell(
    0,
    4,
    number_format($data['Montant_depot'], 0, ' ', ' ') . ' FCFA',
    0,
    1
);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Ln(3);

$pdf->Cell(20, 4, 'En lettre : ', 0, 0);

$pdf->MultiCell(
    160,
    4,
    txt(convertir_en_lettres($data['Montant_depot']) . ' francs CFA')
);

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetX(10);

$pdf->Cell(32, 15, 'Signature Agent: ', 0, 0);
$pdf->Cell(20, 15, '___________________', 0, 1);

$pdf->SetX(118);
$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(32, -15, 'Signature Client: ', 0, 0);
$pdf->Cell(20, -15, '___________________', 0, 1);

$pdf->Ln(4);

$pdf->Cell(
    190,
    20,
    'Merci pour votre confiance',
    0,
    1,
    'C'
);

// ======================================================
// DEUXIEME REÇU
// ======================================================

$pdf->Ln(6);

afficherEnteteEntreprise($pdf, $entreprise, 145);

$pdf->Ln(2);

$pdf->SetX(110);
$pdf->Cell(20, 4, 'Regiment : ', 0, 0);
$pdf->Cell(100, 4, $data['Regiment'], 0, 1);

$pdf->SetX(110);
$pdf->Cell(12, 10, 'Date : ', 0, 0);
$pdf->Cell(20, 10, $data['Date'] . ' ' . $data['Heure'], 0, 1);

$pdf->SetX(110);
$pdf->Cell(13, 5, 'Agent : ', 0, 0);
$pdf->Cell(100, 5, txt($data['Utilisateur']), 0, 1);

$pdf->Ln(4);

$pdf->SetFont('Arial', 'B', 18);
$pdf->SetX(12);

$pdf->Cell(
    180,
    8,
    "RECU DE TRANSACTION",
    "BT",
    1,
    'C'
);

$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(30, 8, 'Nom Client : ', 0, 0);
$pdf->Cell(100, 8, txt($data['Client']), 0, 1);

$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(30, 6, 'Beneficiaire : ', 0, 0);
$pdf->Cell(100, 6, txt($data['Nom_R_client']), 0, 1);

$pdf->SetX(12);
$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(
    180,
    8,
    "DETAILS OPERATIONS",
    "BT",
    1,
    'C'
);

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(35, 6, 'Type Operation : ', 0, 0);
$pdf->Cell(0, 6, txt($data['Transactions']), 0, 1);

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(25, 8, 'Montant $$$ : ', 0, 0);

$pdf->Cell(
    0,
    8,
    number_format($data['Quantite'], 0, ' ', ' ') . ' $',
    0,
    1
);

$pdf->SetX(80);

$pdf->Cell(15, -10, 'Taux : ', 0, 0);
$pdf->Cell(0, -10, $data['Prix'], 0, 1);

$pdf->SetX(125);

$pdf->Cell(30, 10, 'Montant XOF : ', 0, 0);

$pdf->Cell(
    0,
    10,
    number_format($data['Montant_depot'], 0, ' ', ' ') . ' FCFA',
    0,
    1
);

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(20, 4, 'En lettre : ', 0, 0);

$pdf->MultiCell(
    160,
    4,
    txt(convertir_en_lettres($data['Montant_depot']) . ' francs CFA')
);

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetX(10);

$pdf->Cell(32, 18, 'Signature Agent: ', 0, 0);
$pdf->Cell(20, 18, '___________________', 0, 1);

$pdf->SetX(118);
$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(32, -18, 'Signature Client: ', 0, 0);
$pdf->Cell(20, -18, '___________________', 0, 1);

$pdf->Ln(10);

$pdf->Cell(
    190,
    10,
    'Merci pour votre confiance',
    0,
    1,
    'C'
);

// ======================================================
// 8. AFFICHAGE DU PDF
// ======================================================

$pdf->Output();

exit;

?>
