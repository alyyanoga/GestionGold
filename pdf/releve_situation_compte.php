
<?php

// ======================================================
// 1. SESSION ET CONNEXION
// ======================================================

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

date_default_timezone_set('Africa/Bamako');

// ======================================================
// 2. FONCTION DE CONVERSION POUR FPDF
// ======================================================

function txt($texte)
{
    $texte = (string)($texte ?? '');

    return iconv(
        'UTF-8',
        'ISO-8859-1//TRANSLIT//IGNORE',
        $texte
    );
}

// ======================================================
// 3. IDENTIFICATION DE L'ENTREPRISE
// ======================================================

$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    ob_end_clean();
    die("Erreur : entreprise non identifiée.");
}

// ======================================================
// 4. DATE ET HEURE
// ======================================================

$heure = date('H:i:s');
$date = date('d-m-Y');

// ======================================================
// 5. RECUPERATION DU TYPE DE SOLDE
// ======================================================

$typeSolde = $_GET['type_solde'] ?? 'Tous';

$typesAutorises = ['Plus', 'Moins', 'Solde', 'Tous'];

if (!in_array($typeSolde, $typesAutorises, true)) {
    $typeSolde = 'Tous';
}

// ======================================================
// 6. TITRE ET REQUETE SELON LE TYPE DE SOLDE
// ======================================================

if ($typeSolde === 'Plus') {

    $sql = "SELECT *
            FROM clients
            WHERE Solde > 0
            AND company_id = ?
            ORDER BY Id ASC";

    $titre = 'SITUATION DES SOLDES POSITIFS';

} elseif ($typeSolde === 'Moins') {

    $sql = "SELECT *
            FROM clients
            WHERE Solde < 0
            AND company_id = ?
            ORDER BY Id ASC";

    $titre = 'SITUATION DES SOLDES NEGATIFS';

} elseif ($typeSolde === 'Solde') {

    $sql = "SELECT *
            FROM clients
            WHERE Solde = 0
            AND company_id = ?
            ORDER BY Id ASC";

    $titre = 'SITUATION DES SOLDES NULS';

} else {

    $sql = "SELECT *
            FROM clients
            WHERE company_id = ?
            ORDER BY Id ASC";

    $titre = 'SITUATION DE TOUS LES SOLDES CLIENTS';
}

// ======================================================
// 7. EXECUTION DE LA REQUETE CLIENTS
// ======================================================

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    ob_end_clean();
    die("Erreur de préparation de la requête clients.");
}

mysqli_stmt_bind_param($stmt, "i", $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// ======================================================
// 8. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// ======================================================

$sqlEntreprise = "SELECT *
                  FROM entreprises
                  WHERE id = ?
                  LIMIT 1";

$stmtEntreprise = mysqli_prepare($conn, $sqlEntreprise);

if (!$stmtEntreprise) {
    ob_end_clean();
    die("Erreur de récupération des informations de l'entreprise.");
}

mysqli_stmt_bind_param(
    $stmtEntreprise,
    "i",
    $company_id
);

mysqli_stmt_execute($stmtEntreprise);

$resultEntreprise = mysqli_stmt_get_result($stmtEntreprise);

$entreprise = mysqli_fetch_assoc($resultEntreprise);

mysqli_stmt_close($stmtEntreprise);

if (!$entreprise) {
    ob_end_clean();
    die("Informations de l'entreprise introuvables.");
}

// ======================================================
// 9. CHEMIN DES LOGOS
// ======================================================

function cheminLogoPDF($logo)
{
    if (empty($logo)) {
        return null;
    }

    $chemin = __DIR__ . '/../' . ltrim($logo, '/\\');

    if (file_exists($chemin) && is_file($chemin)) {
        return $chemin;
    }

    return null;
}

// ======================================================
// 10. FONCTION ENTETE ENTREPRISE
// ======================================================

function afficherEnteteEntreprise($pdf, $entreprise)
{
    $logo1 = cheminLogoPDF($entreprise['logo1'] ?? '');
    $logo2 = cheminLogoPDF($entreprise['logo2'] ?? '');

    // Logos
    if ($logo1) {
        $pdf->Image($logo1, 5, 5, 20, 20);
    }

    if ($logo2) {
        $pdf->Image($logo2, 185, 5, 20, 20);
    }

    // Nom de l'entreprise
    $pdf->SetFont('Arial', 'B', 22);
    $pdf->SetXY(28, 5);

    $pdf->Cell(
        154,
        10,
        txt($entreprise['nom'] ?? 'ENTREPRISE'),
        1,
        1,
        'C'
    );

    // Activité
    $activite = $entreprise['activite'] ?? '';

    if (!empty($activite)) {
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetXY(25, 16);

        $pdf->Cell(
            160,
            6,
            txt($activite),
            0,
            1,
            'C'
        );
    }
// ==================================================
// ADRESSE CENTRÉE EN MULTICELL
// ==================================================

$adresse = trim($entreprise['adresse'] ?? '');

if ($adresse !== '') {

    $pdf->SetFont('Arial', 'B', 10);

    // Largeur fixe de 150 mm
    $largeur = 150;

    // Centrage horizontal sur la page
    $x = ($pdf->GetPageWidth() - $largeur) / 2;

    $pdf->SetXY($x, 22);

    $pdf->MultiCell(
        $largeur,
        5,
        txt($adresse),
        0,
        'C'
    );
}

    // Téléphones
    $telephones = [];

    foreach (['telephone1', 'telephone2', 'telephone3'] as $champ) {
        if (!empty($entreprise[$champ])) {
            $telephones[] = $entreprise[$champ];
        }
    }

    if (!empty($telephones)) {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetXY(20, 27);

        $pdf->Cell(
            170,
            5,
            txt('Tel : ' . implode(' // ', $telephones)),
            0,
            1,
            'C'
        );
    }

    // Email
    if (!empty($entreprise['email'])) {
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetXY(20, 32);

        $pdf->Cell(
            170,
            4,
            txt('Email : ' . $entreprise['email']),
            0,
            1,
            'C'
        );
    }
}

// ======================================================
// 11. CREATION DU PDF
// ======================================================

$pdf = new FPDF('P', 'mm', 'A4');

$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 15);

$pdf->AddPage();

// ======================================================
// 12. ENTETE DE L'ENTREPRISE
// ======================================================

afficherEnteteEntreprise($pdf, $entreprise);

// ======================================================
// 13. DATE ET HEURE
// ======================================================

$pdf->Ln(9);

$pdf->SetFont('Arial', 'B', 10);

$pdf->Cell(
    95,
    7,
    txt('Date : ' . $date),
    0,
    0,
    'L'
);

$pdf->Cell(
    85,
    7,
    txt('Heure : ' . $heure),
    0,
    1,
    'R'
);

// ======================================================
// 14. TITRE DU DOCUMENT
// ======================================================

$pdf->Ln(3);

$pdf->SetFont('Arial', 'B', 13);

$pdf->Cell(
    0,
    10,
    txt($titre),
    0,
    1,
    'C'
);

// ======================================================
// 15. EN-TETE DU TABLEAU
// ======================================================

function afficherEnteteTableau($pdf)
{
    $pdf->SetFont('Arial', 'B', 10);

    $pdf->Cell(30, 8, txt('N° Compte'), 1, 0, 'L');
    $pdf->Cell(105, 8, txt('Clients'), 1, 0, 'L');
    $pdf->Cell(45, 8, txt('Solde'), 1, 1, 'L');
}

afficherEnteteTableau($pdf);

// ======================================================
// 16. AFFICHAGE DES CLIENTS
// ======================================================

$pdf->SetFont('Arial', '', 9);

$totalSolde = 0;
$nombreClients = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $numeroCompte = $row['Numero'] ?? '';

    $nomClient = trim(
        ($row['Prenom'] ?? '') . ' ' .
        ($row['Nom'] ?? '') . ' ' .
        ($row['Telephone'] ?? '')
    );

    $solde = (float)($row['Solde'] ?? 0);

    $totalSolde += $solde;
    $nombreClients++;

    // Vérifier la place disponible avant une nouvelle ligne
    if ($pdf->GetY() > 265) {

        $pdf->AddPage();

        afficherEnteteEntreprise($pdf, $entreprise);

        $pdf->Ln(9);

        $pdf->SetFont('Arial', 'B', 11);

        $pdf->Cell(
            0,
            10,
            txt($titre . ' (SUITE)'),
            0,
            1,
            'C'
        );

        afficherEnteteTableau($pdf);

        $pdf->SetFont('Arial', '', 9);
    }

    $pdf->Cell(
        30,
        8,
        txt($numeroCompte),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        105,
        8,
        txt($nomClient),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        45,
        8,
        number_format($solde, 0, ',', ' ') . ' FCFA',
        1,
        1,
        'L'
    );
}

mysqli_stmt_close($stmt);

// ======================================================
// 17. TOTAL GENERAL
// ======================================================

if ($pdf->GetY() > 265) {
    $pdf->AddPage();

    afficherEnteteEntreprise($pdf, $entreprise);

    $pdf->Ln(10);
}

$pdf->Ln(3);

$pdf->SetFont('Arial', 'B', 10);

$pdf->Cell(
    30,
    9,
    txt('CLIENTS : ' . $nombreClients),
    0,
    0,
    'L'
);

$pdf->Cell(
    105,
    9,
    txt('TOTAL DES SOLDES'),
    1,
    0,
    'C'
);

$pdf->Cell(
    45,
    9,
    number_format($totalSolde, 0, ',', ' ') . ' FCFA',
    1,
    1,
    'L'
);

// ======================================================
// 18. SORTIE DU PDF
// ======================================================

$pdfContent = $pdf->Output('S');

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="releve_soldes_clients.pdf"');
header('Content-Length: ' . strlen($pdfContent));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

echo $pdfContent;

exit;
