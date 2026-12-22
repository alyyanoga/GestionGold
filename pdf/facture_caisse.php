
<?php

// ======================================================
// 1. INITIALISATION ET CONNEXION
// ======================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../serveur/bdd.php';
require_once __DIR__ . '/../functions/functions.php';
require_once __DIR__ . '/fpdf.php';

date_default_timezone_set('Africa/Bamako');

$heure = date('H:i:s');
$date  = date('d/m/Y');

// Entreprise connectée
$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Entreprise non identifiée. Veuillez vous reconnecter.");
}

// ======================================================
// 2. CONVERSION DES TEXTES POUR FPDF
// ======================================================

function convertirPDF($texte)
{
    return iconv(
        'UTF-8',
        'Windows-1252//TRANSLIT',
        (string)$texte
    );
}

// ======================================================
// 3. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// ======================================================

$sql_entreprise = "
    SELECT
        nom,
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
";

$stmt_entreprise = mysqli_prepare($conn, $sql_entreprise);

if (!$stmt_entreprise) {
    die("Erreur de préparation de la requête entreprise : " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $stmt_entreprise,
    "i",
    $company_id
);

mysqli_stmt_execute($stmt_entreprise);

$result_entreprise = mysqli_stmt_get_result($stmt_entreprise);

$entreprise = mysqli_fetch_assoc($result_entreprise);

mysqli_stmt_close($stmt_entreprise);

if (!$entreprise) {
    die("Les informations de cette entreprise sont introuvables.");
}

// Informations de l'entreprise
$nom_entreprise = $entreprise['nom'] ?? '';
$activite       = $entreprise['activite'] ?? '';
$adresse        = $entreprise['adresse'] ?? '';
$email          = $entreprise['email'] ?? '';

// Téléphones
$telephones = [];

foreach (['telephone1', 'telephone2', 'telephone3'] as $champ) {

    if (!empty($entreprise[$champ])) {
        $telephones[] = $entreprise[$champ];
    }
}

$telephone_affiche = implode(' // ', $telephones);

// ======================================================
// 4. RECUPERATION DES LOGOS DE L'ENTREPRISE
// ======================================================

function cheminLogoEntreprise($logo)
{
    if (empty($logo)) {
        return null;
    }

    $chemin = dirname(__DIR__) . '/' . ltrim($logo, '/\\');

    if (is_file($chemin)) {
        return $chemin;
    }

    return null;
}

$logo1 = cheminLogoEntreprise($entreprise['logo1'] ?? '');
$logo2 = cheminLogoEntreprise($entreprise['logo2'] ?? '');

// ======================================================
// 5. RECUPERATION DES DATES
// ======================================================

$date_debut = $_GET['date_debut'] ?? '';
$date_fin   = $_GET['date_fin'] ?? '';

$date_debut_affiche = '';
$date_fin_affiche   = '';

if (!empty($date_debut)) {
    $date_debut_affiche = date('d/m/Y', strtotime($date_debut));
}

if (!empty($date_fin)) {
    $date_fin_affiche = date('d/m/Y', strtotime($date_fin));
}

// ======================================================
// 6. CREATION DU PDF
// ======================================================

$pdf = new FPDF();
$pdf->AddPage();

$pdf->SetMargins(10, 10, 10);

// ======================================================
// 7. EN-TETE DYNAMIQUE DE L'ENTREPRISE
// ======================================================

// Logo gauche
if ($logo1) {

    $pdf->Image($logo1, 5, 5, 22, 22);

} else {

    $icone = __DIR__ . '/../assets/Icone/Billet.png';

    if (is_file($icone)) {
        $pdf->Image($icone, 5, 5, 20, 20);
    }
}

// Logo droite
if ($logo2) {

    $pdf->Image($logo2, 183, 5, 22, 22);

} else {

    $icone_or = __DIR__ . '/../assets/Icone/or.png';

    if (is_file($icone_or)) {
        $pdf->Image($icone_or, 185, 5, 20, 20);
    }
}

// ------------------------------------------------------
// NOM DE L'ENTREPRISE
// ------------------------------------------------------

$pdf->SetY(5);
$pdf->SetFont('Arial', 'B', 22);
$pdf->SetX(35);

$pdf->Cell(
    140,
    12,
    convertirPDF($nom_entreprise),
    1,
    1,
    'C'
);

// ------------------------------------------------------
// ACTIVITE DE L'ENTREPRISE
// ------------------------------------------------------

// Activité de l'entreprise
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(255, 255, 255);
$pdf->SetX(30);

$pdf->MultiCell(
    150,
    7,
    convertirPDF($activite),
    0,
    'C',
    false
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

// ------------------------------------------------------
// TELEPHONES
// ------------------------------------------------------

if (!empty($telephone_affiche)) {

    $pdf->Cell(
        190,
        5,
        convertirPDF("Tel : " . $telephone_affiche),
        0,
        1,
        'C'
    );
}

// ------------------------------------------------------
// EMAIL
// ------------------------------------------------------

if (!empty($email)) {

    $pdf->Cell(
        190,
        5,
        convertirPDF("Email : " . $email),
        0,
        1,
        'C'
    );
}

$pdf->Ln(3);

// ======================================================
// 8. DATE ET HEURE D'EDITION
// ======================================================

$pdf->SetFont('Arial', 'B', 10);

$pdf->Cell(
    95,
    7,
    convertirPDF('Date : ' . $date),
    0,
    0,
    'C'
);

$pdf->Cell(
    95,
    7,
    convertirPDF('Heure : ' . $heure),
    0,
    1,
    'C'
);

// Période sélectionnée
if (!empty($date_debut_affiche) && !empty($date_fin_affiche)) {

    $pdf->Cell(
        190,
        7,
        convertirPDF(
            'Période : du ' . $date_debut_affiche .
            ' au ' . $date_fin_affiche
        ),
        0,
        1,
        'C'
    );
}

$pdf->Ln(2);

// Titre du document
$pdf->SetFont('Arial', 'B', 14);

$pdf->Cell(
    190,
    10,
    convertirPDF('LISTE DES OPERATIONS DE CAISSE'),
    0,
    1,
    'C'
);

$pdf->Ln(2);

// ======================================================
// 9. TABLEAU DES OPERATIONS
// ======================================================

$pdf->SetFont('Arial', 'B', 10);

// En-têtes
$pdf->Cell(25, 8, convertirPDF('Date'), 1);
$pdf->Cell(65, 8, convertirPDF('Mouvements et Clients'), 1);
$pdf->Cell(30, 8, convertirPDF('Debit'), 1);
$pdf->Cell(30, 8, convertirPDF('Credit'), 1);
$pdf->Cell(40, 8, convertirPDF('Solde'), 1);

$pdf->Ln();

// ======================================================
// 10. RECUPERATION DES MOUVEMENTS DE CETTE ENTREPRISE
// ======================================================

$sql = "
    SELECT Date, Client, Debit, Credit, Solde
    FROM mouvement_caisse
    WHERE company_id = ?
";

if (!empty($date_debut) && !empty($date_fin)) {

    $sql .= "
        AND STR_TO_DATE(Date, '%d/%m/%Y')
        BETWEEN STR_TO_DATE(?, '%Y-%m-%d')
        AND STR_TO_DATE(?, '%Y-%m-%d')
    ";
}

$sql .= " ORDER BY Id ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Erreur de préparation des mouvements de caisse : " . mysqli_error($conn));
}

if (!empty($date_debut) && !empty($date_fin)) {

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $company_id,
        $date_debut,
        $date_fin
    );

} else {

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $company_id
    );
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// ======================================================
// 11. AFFICHAGE DES OPERATIONS ET CALCUL DES TOTAUX
// ======================================================

$pdf->SetFont('Arial', '', 9);

$totalDebit  = 0;
$totalCredit = 0;

$nombre_operations = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $debit  = (float)($row['Debit'] ?? 0);
    $credit = (float)($row['Credit'] ?? 0);
    $solde  = (float)($row['Solde'] ?? 0);

    $totalDebit  += $debit;
    $totalCredit += $credit;

    $nombre_operations++;

    $pdf->Cell(
        25,
        7,
        convertirPDF($row['Date']),
        1
    );

    $pdf->Cell(
        65,
        7,
        convertirPDF($row['Client']),
        1
    );

    $pdf->Cell(
        30,
        7,
        number_format($debit, 0, ',', ' '),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        30,
        7,
        number_format($credit, 0, ',', ' '),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        40,
        7,
        number_format($solde, 0, ',', ' '),
        1,
        0,
        'R'
    );

    $pdf->Ln();
}

mysqli_stmt_close($stmt);

// ======================================================
// 12. SOLDE ACTUEL DE LA CAISSE DE CETTE ENTREPRISE
// ======================================================

$sql_solde = "
    SELECT Solde
    FROM mouvement_caisse
    WHERE company_id = ?
    ORDER BY Id DESC
    LIMIT 1
";

$stmt_solde = mysqli_prepare($conn, $sql_solde);

if (!$stmt_solde) {
    die("Erreur de préparation du solde de caisse.");
}

mysqli_stmt_bind_param(
    $stmt_solde,
    "i",
    $company_id
);

mysqli_stmt_execute($stmt_solde);

$result_solde = mysqli_stmt_get_result($stmt_solde);

$row_solde = mysqli_fetch_assoc($result_solde);

$solde_caisse = (float)($row_solde['Solde'] ?? 0);

mysqli_stmt_close($stmt_solde);

// ======================================================
// 13. TOTAL GENERAL
// ======================================================

$pdf->SetFont('Arial', 'B', 10);

$pdf->Cell(
    90,
    8,
    convertirPDF('TOTAL'),
    1,
    0,
    'C'
);

$pdf->Cell(
    30,
    8,
    number_format($totalDebit, 0, ',', ' '),
    1,
    0,
    'R'
);

$pdf->Cell(
    30,
    8,
    number_format($totalCredit, 0, ',', ' '),
    1,
    0,
    'R'
);

$pdf->Cell(
    40,
    8,
    number_format($solde_caisse, 0, ',', ' '),
    1,
    1,
    'R'
);

// ======================================================
// 14. GENERATION DU PDF
// ======================================================

$pdf->Output('I', 'Etat_operations_caisse.pdf');

?>
