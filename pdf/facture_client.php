
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

function txt($texte)
{
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', (string)$texte);
}

date_default_timezone_set('Africa/Bamako');

$heure = date('H:i:s');
$date = date('d-m-Y');

// ======================================================
// 1. IDENTIFICATION DE L'ENTREPRISE
// ======================================================

$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    die("Entreprise non identifiée. Veuillez vous reconnecter.");
}

// ======================================================
// 2. RECUPERATION DES PARAMETRES
// ======================================================

$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';
$id_client = (int)($_GET['id_client'] ?? 0);
$nom_client = $_GET['nom_client'] ?? '';
$compte_compte = $_GET['compte_client'] ?? '';

if ($id_client <= 0 || empty($date_debut) || empty($date_fin)) {
    die("Paramètres du relevé incomplets.");
}

$date_debut_affiche = date('d/m/Y', strtotime($date_debut));
$date_fin_affiche = date('d/m/Y', strtotime($date_fin));

// ======================================================
// 3. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// ======================================================

$sql_entreprise = "SELECT *
                   FROM entreprises
                   WHERE id = ?
                   LIMIT 1";

$stmt_entreprise = mysqli_prepare($conn, $sql_entreprise);
mysqli_stmt_bind_param($stmt_entreprise, "i", $company_id);
mysqli_stmt_execute($stmt_entreprise);

$result_entreprise = mysqli_stmt_get_result($stmt_entreprise);
$entreprise = mysqli_fetch_assoc($result_entreprise);

if (!$entreprise) {
    die("Informations de l'entreprise introuvables.");
}

// ======================================================
// 4. CHEMIN DES LOGOS
// ======================================================

// ======================================================
// 4. CHEMIN DES LOGOS
// ======================================================

function cheminLogoPDF($logo)
{
    if (empty($logo)) {
        return false;
    }

    $logo = ltrim($logo, '/\\');
    $chemin = __DIR__ . '/../' . $logo;

    return is_file($chemin) ? $chemin : false;
}

// ======================================================
// 5. AFFICHAGE DE L'ENTETE DE L'ENTREPRISE
// ======================================================

function afficherEnteteEntreprise($pdf, $entreprise)
{
    $logo1 = cheminLogoPDF($entreprise['logo1'] ?? '');

    if ($logo1) {
        $pdf->Image($logo1, 5, 5, 20, 20);
    }

    $logo2 = cheminLogoPDF($entreprise['logo2'] ?? '');

    if ($logo2) {
        $pdf->Image($logo2, 272, 5, 20, 20);
    }

    // Nom de l'entreprise
    $pdf->SetFont('Arial', 'B', 30);
    $pdf->SetXY(30, 5);
    $pdf->Cell(237, 15, txt($entreprise['nom'] ?? ''), 1, 1, 'C');

    // Activité
    $activite = $entreprise['activite'] ?? '';

    if (!empty($activite)) {
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->SetX(5);
        $pdf->MultiCell(287, 7, txt($activite), 0, 'C');
    }

    // ==================================================
// ADRESSE CENTRÉE EN MULTICELL
// ==================================================

$adresse = trim($entreprise['adresse'] ?? '');

if ($adresse !== '') {

    $pdf->SetFont('Arial', 'B', 9);

    // Largeur fixe de 287 mm
    $largeur = 287;

    // Centrer le bloc horizontalement sur la page
    $x = ($pdf->GetPageWidth() - $largeur) / 2;

    $pdf->SetX($x);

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
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(
            0,
            5,
            txt('Téléphone : ' . implode(' // ', $telephones)),
            0,
            1,
            'C'
        );
    }

    // E-mail
    if (!empty($entreprise['email'])) {
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(
            0,
            5,
            txt('E-mail : ' . $entreprise['email']),
            0,
            1,
            'C'
        );
    }

    $pdf->Ln(3);
}

// ======================================================
// 6. SOLDE AVANT LA DATE DE DEBUT
// ======================================================

$sql_solde_avant = "
    SELECT Solde
    FROM mouvement_totales
    WHERE Id_client = ?
    AND company_id = ?
    AND STR_TO_DATE(Date, '%d/%m/%Y')
        < STR_TO_DATE(?, '%Y-%m-%d')
    ORDER BY STR_TO_DATE(Date, '%d/%m/%Y') DESC, Id DESC
    LIMIT 1
";

$stmt_avant = mysqli_prepare($conn, $sql_solde_avant);

mysqli_stmt_bind_param(
    $stmt_avant,
    "iis",
    $id_client,
    $company_id,
    $date_debut
);

mysqli_stmt_execute($stmt_avant);

$result_avant = mysqli_stmt_get_result($stmt_avant);
$row_avant = mysqli_fetch_assoc($result_avant);

$solde_avant = $row_avant['Solde'] ?? 0;

// ======================================================
// 7. DERNIER SOLDE DU CLIENT A LA DATE DE FIN
// ======================================================

$sql_solde = "
    SELECT Solde
    FROM mouvement_totales
    WHERE Id_client = ?
    AND company_id = ?
    AND STR_TO_DATE(Date, '%d/%m/%Y')
        <= STR_TO_DATE(?, '%Y-%m-%d')
    ORDER BY STR_TO_DATE(Date, '%d/%m/%Y') DESC, Id DESC
    LIMIT 1
";

$stmt_solde = mysqli_prepare($conn, $sql_solde);

mysqli_stmt_bind_param(
    $stmt_solde,
    "iis",
    $id_client,
    $company_id,
    $date_fin
);

mysqli_stmt_execute($stmt_solde);

$result_solde = mysqli_stmt_get_result($stmt_solde);
$row_solde = mysqli_fetch_assoc($result_solde);

$solde_client = $row_solde['Solde'] ?? 0;

// ======================================================
// 8. RECUPERATION DES MOUVEMENTS DE LA PERIODE
// ======================================================

$sql = "
    SELECT *
    FROM mouvement_totales
    WHERE Id_client = ?
    AND company_id = ?
    AND STR_TO_DATE(Date, '%d/%m/%Y')
        BETWEEN STR_TO_DATE(?, '%Y-%m-%d')
        AND STR_TO_DATE(?, '%Y-%m-%d')
    ORDER BY Id ASC
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iiss",
    $id_client,
    $company_id,
    $date_debut,
    $date_fin
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// ======================================================
// 9. CREATION DU PDF
// ======================================================

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();

afficherEnteteEntreprise($pdf, $entreprise);

// ======================================================
// 10. INFORMATIONS DU CLIENT
// ======================================================

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, txt('RELEVE DE COMPTE CLIENT'), 0, 1, 'C');

$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(120, 8, txt('Client : ' . $nom_client), 0, 0, 'L');
$pdf->SetX(183);
$pdf->Cell(45, 8, txt('Date : ' . $date), 0, 0, 'L');
$pdf->Cell(0, 8, txt('Heure : ' . $heure), 0, 1, 'L');
$pdf->Cell(80, 8, txt('N° compte : ' . $compte_compte), 0, 0, 'L');


// ======================================================
// 11. SOLDE AVANT LA PERIODE
// ======================================================

$pdf->Ln(2);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetX(183);
$pdf->Cell(
    51,
    8,
    txt('Solde avant le ' . $date_debut_affiche),
    1,
    0,
    'C'
);

$pdf->Cell(
    54,
    8,
    number_format((float)$solde_avant, 0, ',', ' '),
    1,
    1,
    'C'
);

$pdf->Ln(5);

// ======================================================
// 12. EN-TETES DU TABLEAU
// ======================================================

$pdf->SetFont('Arial', 'B', 10);

$pdf->Cell(25, 8, 'Date', 1);
$pdf->Cell(85, 8, 'Mouvements', 1);
$pdf->Cell(30, 8, txt('Quantité'), 1);
$pdf->Cell(30, 8, 'Prix', 1);
$pdf->Cell(35, 8, 'Montant depot', 1);
$pdf->Cell(35, 8, 'Montant retrait', 1);
$pdf->Cell(38, 8, 'Solde', 1);

$pdf->Ln();

// ======================================================
// 13. INITIALISATION DES TOTAUX
// ======================================================

$totalDebit = 0;
$totalCredit = 0;

$totalQuantite = 0;
$totalDepotOr = 0;
$totalVenteOr = 0;

$pdf->SetFont('Arial', '', 9);

// ======================================================
// 14. AFFICHAGE DES MOUVEMENTS ET CALCUL DES QUANTITES
// ======================================================

while ($row = mysqli_fetch_assoc($result)) {

    $quantite = (float)($row['Quantite'] ?? 0);
    $nature = strtoupper(trim($row['Nature'] ?? ''));

    $totalDebit += (float)($row['Montant_depot'] ?? 0);
    $totalCredit += (float)($row['Montant_retrait'] ?? 0);

    $MontantTontal =  $totalDebit - $totalCredit ;

    // Toutes les quantités
    $totalQuantite += $quantite;

    // Quantités DEPOT OR
    if ($nature === 'DEPOT OR') {
        $totalDepotOr += $quantite;
    }

    // Quantités VENTE OR
    if ($nature === 'VENTE OR') {
        $totalVenteOr += $quantite;
    }

    // Affichage des mouvements
    $pdf->Cell(25, 7, txt($row['Date']), 1);
    $pdf->Cell(85, 7, txt($row['R_client']), 1);

    $pdf->Cell(
        30,
        7,
        number_format($quantite, 2, ',', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        30,
        7,
        number_format((float)$row['Prix'], 2, ',', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        35,
        7,
        number_format((float)$row['Montant_depot'], 0, ',', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        35,
        7,
        number_format((float)$row['Montant_retrait'], 0, ',', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        38,
        7,
        number_format((float)$row['Solde'], 0, ',', ' '),
        1,
        0,
        'L'
    );

    $pdf->Ln();
}

// ======================================================
// 15. TOTAL DES QUANTITES DEPOT OR + VENTE OR
// ======================================================

// IMPORTANT : on additionne uniquement DEPOT OR et VENTE OR.
// Les autres natures ne sont pas prises en compte.

$totalQuantiteOr = $totalDepotOr + $totalVenteOr;

// ======================================================
// 16. AFFICHAGE DES TOTAUX
// ======================================================

$pdf->SetFont('Arial', 'B', 10);
$pdf->Ln(2);

$pdf->SetX(120);

// Cette cellule affiche uniquement DEPOT OR + VENTE OR
$pdf->Cell(
    30,
    8,
    number_format($totalQuantiteOr, 2, ',', ' '),
    1,
    0,
    'L'
);

$pdf->Cell(30, 8, 'Total', 0, 0, 'L');

$pdf->Cell(
    35,
    8,
    number_format($totalDebit, 0, ',', ' '),
    1,
    0,
    'L'
);

$pdf->Cell(
    35,
    8,
    number_format($totalCredit, 0, ',', ' '),
    1,
    0,
    'L'
);

$pdf->Cell(
    38,
    8,
    number_format((float)$solde_client, 0, ',', ' '),
    1,
    1,
    'L'
);



// ======================================================
// 18. GENERATION DU PDF
// ======================================================

$pdf->Output();

?>
