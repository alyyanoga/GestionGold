
<?php

// ======================================================
// 1. SESSION, CONNEXION ET FONCTIONS
// ======================================================

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

date_default_timezone_set('Africa/Bamako');

$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    die("Session entreprise invalide. Veuillez vous reconnecter.");
}

// ======================================================
// 2. FONCTIONS DE FORMATAGE
// ======================================================

function txt($texte)
{
    $texte = (string) $texte;
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $texte) ?: '';
}

function formatSansArrondi($valeur, $decimales = 2)
{
    $facteur = pow(10, $decimales);
    $valeur = floor((float) $valeur * $facteur) / $facteur;

    return number_format($valeur, $decimales, '.', ' ');
}

// ======================================================
// 3. FONCTION POUR TROUVER LE CHEMIN DES LOGOS
// ======================================================

function cheminLogoEntreprise($logo)
{
    if (empty($logo)) {
        return false;
    }

    $racine = dirname(__DIR__);
    $chemin = $racine . '/' . ltrim($logo, '/\\');

    return is_file($chemin) ? $chemin : false;
}

// ======================================================
// 4. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// ======================================================

$sqlEntreprise = "
    SELECT *
    FROM entreprises
    WHERE id = ?
    LIMIT 1
";

$stmtEntreprise = mysqli_prepare($conn, $sqlEntreprise);

if (!$stmtEntreprise) {
    die("Erreur de préparation de la requête entreprise.");
}

mysqli_stmt_bind_param($stmtEntreprise, "i", $company_id);
mysqli_stmt_execute($stmtEntreprise);

$resultEntreprise = mysqli_stmt_get_result($stmtEntreprise);
$entreprise = mysqli_fetch_assoc($resultEntreprise);

mysqli_stmt_close($stmtEntreprise);

if (!$entreprise) {
    die("Informations de l'entreprise introuvables.");
}

// Informations de l'entreprise
$nomEntreprise = $entreprise['nom'] ?? '';
$adresseEntreprise = $entreprise['adresse'] ?? '';
$activiteEntreprise = $entreprise['activite'] ?? '';
$emailEntreprise = $entreprise['email'] ?? '';

$telephone1 = $entreprise['telephone1'] ?? '';
$telephone2 = $entreprise['telephone2'] ?? '';
$telephone3 = $entreprise['telephone3'] ?? '';

$logo1 = cheminLogoEntreprise($entreprise['logo1'] ?? '');
$logo2 = cheminLogoEntreprise($entreprise['logo2'] ?? '');

// ======================================================
// 5. RECUPERATION DES PARAMETRES
// ======================================================

$rgmt = trim($_GET['rgmt'] ?? '');
$date = trim($_GET['date'] ?? '');
$heure = trim($_GET['heure'] ?? '');

if ($rgmt === '') {
    die("Numéro de règlement introuvable.");
}

$rgmt = str_pad($rgmt, 4, '0', STR_PAD_LEFT);

if ($date === '') {
    $date = date('d/m/Y');
}

if ($heure === '') {
    $heure = date('H:i');
}

// ======================================================
// 6. RECUPERATION DES TRANSACTIONS
// ======================================================

$sql = "
    SELECT *
    FROM transaction_totale_or
    WHERE Rgmt = ?
    AND company_id = ?
    ORDER BY Id ASC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Erreur de préparation de la requête des transactions.");
}

mysqli_stmt_bind_param($stmt, "si", $rgmt, $company_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Erreur lors de la récupération des transactions.");
}

if (mysqli_num_rows($result) == 0) {
    mysqli_stmt_close($stmt);
    die("Aucune facture trouvée.");
}

// Première ligne pour les informations de la facture
$info = mysqli_fetch_assoc($result);

// Revenir au début du résultat
mysqli_data_seek($result, 0);

// ======================================================
// 7. CREATION DU PDF
// ======================================================

$pdf = new FPDF('P', 'mm', 'A4');

$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 15);

$pdf->AddPage();

// ======================================================
// 8. ENTETE DE L'ENTREPRISE
// ======================================================

// Logo gauche
if ($logo1) {
    $pdf->Image($logo1, 10, 5, 20, 20);
}

// Logo droit
if ($logo2) {
    $pdf->Image($logo2, 180, 5, 20, 20);
}

// Nom de l'entreprise
$pdf->SetFont('Arial', 'B', 22);

$tailleNom = 22;

while ($pdf->GetStringWidth(txt($nomEntreprise)) > 145 && $tailleNom > 12) {
    $tailleNom--;
    $pdf->SetFont('Arial', 'B', $tailleNom);
}

$pdf->SetXY(32, 8);
$pdf->Cell(146, 10, txt($nomEntreprise), 1, 1, 'C');

// Activité
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetX(30);
$pdf->MultiCell(150, 6, txt($activiteEntreprise), 0, 'C');

// Adresse
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetX(30);
$pdf->MultiCell(150, 5, txt($adresseEntreprise), 0, 'C');

// Téléphones
$telephones = array_filter([
    $telephone1,
    $telephone2,
    $telephone3
]);

if (!empty($telephones)) {
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetX(30);
    $pdf->MultiCell(
        150,
        5,
        txt("Tel : " . implode(" / ", $telephones)),
        0,
        'C'
    );
}

// E-mail
if (!empty($emailEntreprise)) {
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetX(30);
    $pdf->MultiCell(150, 5, txt("E-mail : " . $emailEntreprise), 0, 'C');
}


// ======================================================
// 9. INFORMATIONS DE LA FACTURE
// ======================================================

$pdf->SetFont('Arial', 'B', 10);

$pdf->SetX(110);
$pdf->Cell(12, 6, "Date :", 0, 0);
$pdf->Cell(25, 6, txt($date), 0, 0);

$pdf->Cell(15, 6, "Heure :", 0, 0);
$pdf->Cell(25, 6, txt($heure), 0, 0);

$pdf->SetX(10);

$pdf->Cell(40, 6, txt("Facture-" . ($info['Mouvement'] ?? '') . " N°"), 0, 0);
$pdf->Cell(40, 6, txt($info['Rgmt'] ?? ''), 0, 0);

$pdf->Ln(8);

$pdf->SetX(10);
$pdf->Cell(40, 6, txt("Nom Client :"), 0, 0);
$pdf->Cell(120, 6, txt($info['NomClient'] ?? ''), 0, 1);

$pdf->Ln(2);

$pdf->SetX(10);
$pdf->Cell(40, 6, txt("Nom Rep. Client :"), 0, 0);
$pdf->Cell(120, 6, txt($info['NomRepClient'] ?? ''), 0, 1);

$pdf->Ln(2);

$pdf->SetX(10);
$pdf->Cell(40, 6, txt("Agent :"), 0, 0);
$pdf->Cell(120, 6, txt($info['NomUser'] ?? ''), 0, 1);

$pdf->Ln(4);

// ======================================================
// 10. TABLEAU DES TRANSACTIONS
// ======================================================

$pdf->SetFont('Arial', 'B', 10);

$pdf->Cell(10, 8, txt('N°'), 1, 0, 'L');
$pdf->Cell(22, 8, txt('Base'), 1, 0, 'L');
$pdf->Cell(18, 8, txt('Poids Air'), 1, 0, 'L');
$pdf->Cell(20, 8, txt('Poids Eau'), 1, 0, 'L');
$pdf->Cell(20, 8, txt('Densite'), 1, 0, 'L');
$pdf->Cell(20, 8, txt('Carat'), 1, 0, 'L');
$pdf->Cell(25, 8, txt('Prix Unitaire'), 1, 0, 'L');
$pdf->Cell(40, 8, txt('Montant'), 1, 1, 'L');

$pdf->SetFont('Arial', '', 10);

// Initialisation des totaux
$totalPoidsAir = 0;
$totalPoidsEau = 0;
$totalDensite = 0;
$totalCarat = 0;
$totalMontant = 0;

$numero = 1;
$nbLignes = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $pdf->Cell(10, 7, $numero, 1, 0, 'L');

    $pdf->Cell(
        22,
        7,
        number_format((float)$row['Base'], 0, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        18,
        7,
        formatSansArrondi($row['PoidsAir'], 2),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        20,
        7,
        formatSansArrondi($row['PoidsEau'], 2),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        20,
        7,
        formatSansArrondi($row['Densite'], 4),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        20,
        7,
        formatSansArrondi($row['Carat'], 2),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        25,
        7,
        number_format((float)$row['PrixUnitaire'], 0, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        40,
        7,
        number_format((float)$row['Montant'], 0, '.', ' '),
        1,
        1,
        'L'
    );

    $numero++;

    $totalPoidsAir += (float)$row['PoidsAir'];
    $totalPoidsEau += (float)$row['PoidsEau'];
    $totalDensite += (float)$row['Densite'];
    $totalCarat += (float)$row['Carat'];
    $totalMontant += (float)$row['Montant'];

    $nbLignes++;
}

mysqli_stmt_close($stmt);

// ======================================================
// 11. CALCUL DES TOTAUX
// ======================================================

$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 11);

$SommePoidsAir = 0;
$SommePoidsEau = 0;
$sommeMontant = 0;
$moyenneDensite = 0;
$moyenneCarat = 0;

if ($nbLignes > 0) {

    $SommePoidsAir = $totalPoidsAir;
    $SommePoidsEau = $totalPoidsEau;
    $sommeMontant = $totalMontant;

    // Calcul de la densité moyenne
    if ($totalPoidsEau != 0) {

        $moyenneDensite = $totalPoidsAir / $totalPoidsEau;
        $moyenneDensite = round($moyenneDensite, 2);

        // Recherche du carat correspondant dans le barème
        $sqlBareme = "
            SELECT Carat
            FROM bareme
            WHERE ? BETWEEN Densite_min AND Densite_max
            LIMIT 1
        ";

        $stmtBareme = mysqli_prepare($conn, $sqlBareme);

        if ($stmtBareme) {

            mysqli_stmt_bind_param($stmtBareme, "d", $moyenneDensite);
            mysqli_stmt_execute($stmtBareme);

            $resultBareme = mysqli_stmt_get_result($stmtBareme);

            if ($rowBareme = mysqli_fetch_assoc($resultBareme)) {
                $moyenneCarat = (float)$rowBareme['Carat'];
            }

            mysqli_stmt_close($stmtBareme);
        }
    }
}

// ======================================================
// 12. LIGNE DES TOTAUX
// ======================================================

$pdf->Cell(10, 8, '', 0, 0, 'L');
$pdf->Cell(22, 8, '-', 0, 0, 'C');

$pdf->Cell(
    18,
    8,
    formatSansArrondi($SommePoidsAir, 2),
    1,
    0,
    'L'
);

$pdf->Cell(
    20,
    8,
    formatSansArrondi($SommePoidsEau, 2),
    1,
    0,
    'L'
);

$pdf->Cell(
    20,
    8,
    formatSansArrondi($moyenneDensite, 4),
    1,
    0,
    'L'
);

$pdf->Cell(
    20,
    8,
    formatSansArrondi($moyenneCarat, 2),
    1,
    0,
    'L'
);

$pdf->Cell(25, 8, '-', 0, 0, 'C');

$pdf->Cell(
    40,
    8,
    formatSansArrondi($sommeMontant, 0),
    1,
    1,
    'L'
);

$pdf->Ln(5);

// ======================================================
// 13. MONTANT EN LETTRES
// ======================================================

$pdf->SetFont('Arial', 'B', 12);

$montantEnLettres = convertir_en_lettres($sommeMontant);

$pdf->MultiCell(
    175,
    8,
    txt(
        "Arrêtée la présente facture à la somme de : " .
        $montantEnLettres .
        " francs CFA"
    ),
    1,
    'L'
);

$pdf->Ln(8);

// ======================================================
// 14. SIGNATURES
// ======================================================

$pdf->SetFont('Arial', 'BU', 12);

$pdf->Cell(54, 8, txt("Signature du Gestionnaire"), 0, 0, 'C');

$pdf->SetX(120);

$pdf->Cell(90, 8, txt("Signature du Client"), 0, 1, 'C');

// ======================================================
// 15. AFFICHAGE DU PDF
// ======================================================

$pdf->Output('I', 'Facture_' . $rgmt . '.pdf');

exit;

?>
