
<?php

ob_start();

// =====================================================
// 1. SESSION, AUTHENTIFICATION ET CONNEXION
// =====================================================

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

date_default_timezone_set('Africa/Bamako');


// 3. PARAMETRES DE LA FACTURE
// =====================================================

$rgmt = trim($_GET['rgmt'] ?? '');

$heure = trim($_GET['heure'] ?? '');
$date = trim($_GET['date'] ?? '');

if ($rgmt === '') {
    die("Numéro de règlement introuvable.");
}

// Compléter le numéro de règlement si nécessaire
$rgmt = str_pad($rgmt, 4, '0', STR_PAD_LEFT);

// =====================================================
// 2. IDENTIFICATION DE L'ENTREPRISE
// =====================================================

$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    die("Erreur : entreprise non identifiée.");
}

// =====================================================
// 3. RECUPERATION DU NUMERO DE REGLEMENT
// =====================================================

$rgmt = trim($_GET['rgmt'] ?? '');

if ($rgmt === '') {
    die("Numéro de règlement introuvable.");
}

// =====================================================
// 4. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// =====================================================

$sqlEntreprise = "SELECT *
                  FROM entreprises
                  WHERE id = ?
                  LIMIT 1";

$stmtEntreprise = mysqli_prepare($conn, $sqlEntreprise);

if (!$stmtEntreprise) {
    die("Erreur entreprise : " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmtEntreprise, "i", $company_id);
mysqli_stmt_execute($stmtEntreprise);

$resEntreprise = mysqli_stmt_get_result($stmtEntreprise);

$entreprise = mysqli_fetch_assoc($resEntreprise);

mysqli_stmt_close($stmtEntreprise);

if (!$entreprise) {
    die("Entreprise introuvable.");
}

// =====================================================
// 5. RECUPERATION DE LA TRANSACTION
// =====================================================

$sql = "SELECT *
        FROM table_engagement_vente_finale
        WHERE Rgmt = ?
        AND company_id = ?
        ORDER BY Id ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Erreur de préparation : " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "si", $rgmt, $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Erreur de récupération : " . mysqli_error($conn));
}

if (mysqli_num_rows($result) == 0) {
    die("Aucune facture trouvée pour cette entreprise.");
}

// Première ligne pour les informations générales
$info = mysqli_fetch_assoc($result);

// Revenir au début du résultat
mysqli_data_seek($result, 0);

// =====================================================
// 6. FONCTIONS DE FORMATAGE
// =====================================================

function txt($texte)
{
    return iconv(
        'UTF-8',
        'ISO-8859-1//TRANSLIT',
        (string)$texte
    );
}

function formatSansArrondi($valeur, $decimales = 2)
{
    $facteur = pow(10, $decimales);

    $valeur = floor((float)$valeur * $facteur) / $facteur;

    return number_format($valeur, $decimales, '.', ' ');
}

// =====================================================
// 7. CREATION DU PDF
// =====================================================

$pdf = new FPDF();

$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 15);

$pdf->AddPage();

// =====================================================
// 8. RECUPERATION DES LOGOS DE L'ENTREPRISE
// =====================================================

function cheminLogoEntreprise($logo)
{
    if (empty($logo)) {
        return false;
    }

    $racine = dirname(__DIR__);

    $chemin = $racine . '/' . ltrim($logo, '/\\');

    if (is_file($chemin)) {
        return $chemin;
    }

    return false;
}

$logo1 = cheminLogoEntreprise($entreprise['logo1'] ?? '');
$logo2 = cheminLogoEntreprise($entreprise['logo2'] ?? '');

// =====================================================
// 9. RECUPERATION DES INFORMATIONS DE L'ENTREPRISE
// =====================================================

$nomEntreprise = trim($entreprise['nom'] ?? '');

$adresse = trim($entreprise['adresse'] ?? '');

$activite = trim($entreprise['activite'] ?? '');

$telephone1 = trim($entreprise['telephone1'] ?? '');
$telephone2 = trim($entreprise['telephone2'] ?? '');
$telephone3 = trim($entreprise['telephone3'] ?? '');

$email = trim($entreprise['email'] ?? '');

// =====================================================
// 10. AFFICHAGE DU NOUVEL EN-TETE
// =====================================================

// Position des logos
// Logo 1 : gauche
if ($logo1) {
    $pdf->Image($logo1, 10, 5, 20, 20);
}

// Logo 2 : droite
if ($logo2) {
    $pdf->Image($logo2, 180, 5, 20, 20);
}

// Zone centrale entre les deux logos
$xEntete = 32;
$largeurEntete = 146;

// -----------------------------------------------------
// NOM DE L'ENTREPRISE
// -----------------------------------------------------

$tailleNom = 22;

$pdf->SetFont('Arial', 'B', $tailleNom);

// Réduire automatiquement la taille si le nom est long
while (
    $pdf->GetStringWidth(txt($nomEntreprise)) > $largeurEntete - 2
    && $tailleNom > 12
) {
    $tailleNom--;

    $pdf->SetFont('Arial', 'B', $tailleNom);
}

$pdf->SetXY($xEntete, 8);

$pdf->Cell(
    $largeurEntete,
    9,
    txt($nomEntreprise),
    1,
    1,
    'C'
);

// -----------------------------------------------------
// ACTIVITE
// -----------------------------------------------------

$yEntete = 18;

if ($activite !== '') {

    $pdf->SetFont('Arial', 'B', 11);

    $pdf->SetXY($xEntete, $yEntete);

    $pdf->MultiCell(
        $largeurEntete,
        5,
        txt($activite),
        0,
        'C'
    );

    $yEntete = $pdf->GetY() + 1;
}

// -----------------------------------------------------
// ADRESSE
// -----------------------------------------------------

if ($adresse !== '') {

    $pdf->SetFont('Arial', 'B', 10);

    $pdf->SetXY($xEntete, $yEntete);

    $pdf->MultiCell(
        $largeurEntete,
        5,
        txt($adresse),
        0,
        'C'
    );

    $yEntete = $pdf->GetY() + 1;
}

// -----------------------------------------------------
// TELEPHONES 1, 2 ET 3
// -----------------------------------------------------

$telephones = [];

if ($telephone1 !== '') {
    $telephones[] = $telephone1;
}

if ($telephone2 !== '') {
    $telephones[] = $telephone2;
}

if ($telephone3 !== '') {
    $telephones[] = $telephone3;
}

if (!empty($telephones)) {

    $pdf->SetFont('Arial', 'B', 10);

    $pdf->SetXY($xEntete, $yEntete);

    $pdf->MultiCell(
        $largeurEntete,
        5,
        txt("Téléphone : " . implode(' / ', $telephones)),
        0,
        'C'
    );

    $yEntete = $pdf->GetY() + 1;
}

// -----------------------------------------------------
// EMAIL
// -----------------------------------------------------

if ($email !== '') {

    $pdf->SetFont('Arial', 'B', 9);

    $pdf->SetXY($xEntete, $yEntete);

    $pdf->MultiCell(
        $largeurEntete,
        5,
        txt("Email : " . $email),
        0,
        'C'
    );

    $yEntete = $pdf->GetY() + 1;
}



// =====================================================
// 11. INFORMATIONS DE LA FACTURE
// =====================================================

$pdf->SetFont('Arial', 'B', 11);

$pdf->SetX(110);
$pdf->Cell(12, 6, "Date :", 0, 0);
$pdf->Cell(25, 6, $date, 0, 0);

$pdf->Cell(15, 6, "Heure :", 0, 0);
$pdf->Cell(20, 6, $heure, 0, 0);

$pdf->SetX(10);

$pdf->Cell(
    25,
    6,
    txt("Facture-" . " ". " N°"),
    0,
    0
);

$pdf->Cell(40, 6, $info['Rgmt'] ?? '', 0, 0);

$pdf->Ln(8);

// -----------------------------------------------------
// AGENT
// -----------------------------------------------------

$pdf->SetX(10);
$pdf->Cell(10, 6, txt("Agent :"), 0, 0);
$pdf->SetX(35);
$pdf->Cell(160, 6, txt($info['NomUser'] ?? ''), 0, 2);

$pdf->Ln(4);

$pdf->SetX(10);
$pdf->Cell(
    174,
    9,
    txt("ECART DE CARAT DUBAI"),
    1,
    1,
    'C'
);

$pdf->Ln(4);
$pdf->Cell(54, 6, txt("Au Bureau de vente de l'Or : "), 0, 0);
$pdf->Cell(180, 6, txt($info['NomClient'] ?? ''), 0, 2);
$pdf->Ln(2);

$nomEntreprise = txt($entreprise['nom'] ?? '');
$texte = txt(", vous informe que le resultat du test de l'or à DUBAI a donné l'écart ci-dessous: ");

$x = 10;
$y = $pdf->GetY();
$largeur = 175;

// Définir la marge droite pour respecter les 165 mm
$pdf->SetRightMargin($pdf->GetPageWidth() - $x - $largeur);

// Position de départ
$pdf->SetXY($x, $y);

// Afficher les deux textes à la suite
$pdf->Write(6, $nomEntreprise);
$pdf->Write(6, $texte);

// Passer à la ligne suivante
$pdf->Ln(8);

// Restaurer la marge droite habituelle (10 mm)
$pdf->SetRightMargin(10);

$pdf->Ln(2);

// -----------------------------------------------------
// AGENT
// -----------------------------------------------------

$pdf->SetX(10);
$pdf->Cell(15, 6, txt("Agent :"), 0, 0);
$pdf->SetX(55);
$pdf->Cell(160, 6, txt($info['NomUser'] ?? ''), 0, 2);

$pdf->Ln(4);

// =====================================================
// 12. TABLEAU DES OPERATIONS
// =====================================================

$pdf->SetFont('Arial', 'B', 10);

$pdf->Cell(10, 8, txt('N°'), 1, 0, 'L');
$pdf->Cell(23, 8, 'Base', 1, 0, 'L');
$pdf->Cell(23, 8, 'Poids Air', 1, 0, 'L');
$pdf->Cell(23, 8, 'Poids Eau', 1, 0, 'L');
$pdf->Cell(23, 8, 'Densite', 1, 0, 'L');
$pdf->Cell(23, 8, 'Carat', 1, 0, 'L');
$pdf->Cell(49, 8, 'Montant', 1, 1, 'L');


$pdf->SetFont('Arial', '', 10);

// =====================================================
// 13. INITIALISATION DES TOTAUX
// =====================================================

$totalPoidsAir = 0;
$totalPoidsEau = 0;
$totalDensite = 0;
$totalCarat = 0;
$totalMontant = 0;

$nbLignes = 0;
$numero = 1;

// =====================================================
// 14. AFFICHAGE DES LIGNES
// =====================================================

while ($row = mysqli_fetch_assoc($result)) {

    $pdf->Cell(10, 7, "BKO", 1, 0, 'L');
    
    $pdf->Cell(
        23,
        7,
        number_format((float)$row['Base'], 0, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        23,
        7,
        number_format((float)$row['PoidsAir'], 2, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        23,
        7,
        number_format((float)$row['PoidsEau'], 2, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        23,
        7,
        number_format((float)$row['Densite'], 2, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        23,
        7,
        number_format((float)$row['Carat'], 2, '.', ' '),
        1,
        0,
        'L'
    );

 

    $pdf->Cell(
        49,
        7,
        number_format((float)$row['Montant'], 0, '.', ' '),
        1,
        1,
        'L'
    );

//---------operation DUBAI

     $pdf->Cell(10, 7, "DXB", 1, 0, 'L');
    
    $pdf->Cell(
        23,
        7,
        number_format((float)$row['Base'], 0, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        23,
        7,
        number_format((float)$row['PoidsAirDubai'], 2, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        23,
        7,
        number_format((float)$row['PoidsEau'], 2, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        23,
        7,
        number_format((float)$row['Densite'], 2, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        23,
        7,
        number_format((float)$row['CaratDubai'], 2, '.', ' '),
        1,
        0,
        'L'
    );

    $pdf->Cell(
        49,
        7,
        number_format((float)$row['MontantDubai'], 0, '.', ' '),
        1,
        1,
        'L'
    );

    $numero++;

    $totalPoidsAirBko += (float)$row['PoidsAir'];
    $totalPoidsEauBko += (float)$row['PoidsEau'];
    $totalDensiteBko += (float)$row['Densite'];
    $totalCaratBko += (float)$row['Carat'];
    $totalMontantBko += (float)$row['Montant'];

    //TOTAL DUBAI

    $totalPoidsAirDubai += (float)$row['PoidsAirDubai'];
    $totalPoidsEauDubai += (float)$row['PoidsEauDubai'];
    $totalDensiteDubai += (float)$row['Densite'];
    $totalCaratDubai += (float)$row['CaratDubai'];
    $totalMontantDubai += (float)$row['MontantDubai'];

    $nbLignes++;
}

// =====================================================
// 15. CALCUL DES TOTAUX ET MOYENNES
// =====================================================

$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 11);

$SommePoidsAir = 0;
$SommePoidsEau = 0;
$sommeMontant = 0;
$moyenneDensite = 0;
$moyenneCarat = 0;


$SommePoidsAir = (
    (int) round($totalPoidsAirBko * 100) -
    (int) round($totalPoidsAirDubai * 100)
) / 100;

$moyenneCarat = (
    (int) round($totalCaratBko * 100) -
    (int) round($totalCaratDubai * 100)
) / 100;

$sommeMontant = (
    (int) round($totalMontantBko  * 100) -
    (int) round($totalMontantDubai * 100)
) / 100;


  

// =====================================================
// 16. LIGNE DES TOTAUX
// =====================================================

$pdf->Cell(10, 8, '', 0, 0, 'L');
$pdf->Cell(23, 8, '-', 0, 0, 'C');

$pdf->Cell(
    23,
    8,
    formatSansArrondi($SommePoidsAir, 2),
    1,
    0,
    'L'
);

$pdf->Cell(
    46,
    8,"-",
    1,
    0,
    'C'
);

$pdf->Cell(
    23,
    8,
    formatSansArrondi($moyenneCarat, 2),
    1,
    0,
    'L'
);


$pdf->Cell(
    49,
    8,
    formatSansArrondi($sommeMontant, 0),
    1,
    1,
    'L'
);

$pdf->Ln(5);

// =====================================================
// 17. MONTANT EN LETTRES
// =====================================================

$pdf->SetFont('Arial', 'B', 12);

$montantEnLettres = convertir_en_lettres($sommeMontant);

$montantEnLettres = trim($montantEnLettres);

if (stripos($montantEnLettres, 'Moins ') === 0) {
    $montantEnLettres = '(-) ' . substr($montantEnLettres, 6);
}

$pdf->MultiCell(
    175,
    8,
    txt(
        ($info['Mouvement'] ?? '') .
        " dans votre compte de la somme de " .
        $montantEnLettres .
        " francs CFA"
    ),
    1,
    'L'
);

$pdf->Ln(8);

// =====================================================
// 18. SIGNATURES
// =====================================================

$pdf->SetFont('Arial', 'BU', 12);

$pdf->Cell(54, 8, txt("Signature du Gestionnaire"), 0, 0, 'C');

$pdf->SetX(120);

$pdf->Cell(90, 8, txt("Signature du Client"), 0, 1, 'C');

// =====================================================
// 19. GENERATION DU PDF
// =====================================================

mysqli_stmt_close($stmt);

$pdfContent = $pdf->Output('S');

// Nettoyer les éventuels affichages précédents
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/pdf');

header(
    'Content-Disposition: inline; filename="facture_or_' .
    $rgmt .
    '.pdf"'
);

header('Content-Length: ' . strlen($pdfContent));

echo $pdfContent;

exit;

?>
