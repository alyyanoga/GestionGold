
<?php

ob_start();

// =====================================================
// 1. SESSION, AUTHENTIFICATION ET CONNEXION
// =====================================================

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/../functions/functions.php';

date_default_timezone_set('Africa/Bamako');

$date  = date('d-m-Y');
$heure = date('H:i:s');

// =====================================================
// 2. IDENTIFICATION DE L'ENTREPRISE ET UTILISATEUR
// =====================================================

$company_id = (int) company_id_actuelle();
$user_id = (int) ($_SESSION['Id'] ?? 0);

if ($company_id <= 0 || $user_id <= 0) {
    die("Erreur : entreprise ou utilisateur non identifié.");
}

// =====================================================
// 3. RECUPERATION DES PARAMETRES
// =====================================================

$rgmt = trim($_GET['rgmt'] ?? '');

if ($rgmt === '') {
    die("Numéro de règlement introuvable.");
}

// =====================================================
// 4. INFORMATIONS DE L'ENTREPRISE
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
// 5. RECUPERATION DES OPERATIONS TEMPORAIRES
// =====================================================

$sql = "SELECT *
        FROM temptransactionor
        WHERE Rgmt = ?
        AND user_id = ?
        AND company_id = ?
        ORDER BY Id ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Erreur de préparation : " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $stmt,
    "sii",
    $rgmt,
    $user_id,
    $company_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Erreur de récupération : " . mysqli_stmt_error($stmt));
}

if (mysqli_num_rows($result) == 0) {
    mysqli_stmt_close($stmt);
    die("Aucune opération trouvée pour cet utilisateur et cette entreprise.");
}

// Première ligne pour les informations générales
$info = mysqli_fetch_assoc($result);

// Revenir au début du résultat
mysqli_data_seek($result, 0);

// Récupérer les informations directement depuis la base
$nom_client = trim($info['NomClient'] ?? '');
$rep_client = trim($info['NomRepClient'] ?? '');
$type_operation = trim($info['Mouvement'] ?? '');
$nom_agent = trim($info['NomUser'] ?? '');

// =====================================================
// 6. FONCTIONS DE FORMATAGE
// =====================================================

function txt($texte)
{
    $texte = (string) $texte;

    return iconv(
        'UTF-8',
        'ISO-8859-1//TRANSLIT',
        $texte
    ) ?: '';
}

// Suppression des décimales sans arrondi
function formatSansArrondi($valeur, $decimales = 2)
{
    $facteur = pow(10, $decimales);

    $valeur = floor((float) $valeur * $facteur) / $facteur;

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
// 9. INFORMATIONS DE L'ENTREPRISE
// =====================================================

$nomEntreprise = trim($entreprise['nom'] ?? '');
$adresse = trim($entreprise['adresse'] ?? '');
$activite = trim($entreprise['activite'] ?? '');

$telephone1 = trim($entreprise['telephone1'] ?? '');
$telephone2 = trim($entreprise['telephone2'] ?? '');
$telephone3 = trim($entreprise['telephone3'] ?? '');

$email = trim($entreprise['email'] ?? '');

// =====================================================
// 10. AFFICHAGE DE L'EN-TETE
// =====================================================

// Logo gauche
if ($logo1) {
    $pdf->Image($logo1, 10, 5, 20, 20);
}

// Logo droit
if ($logo2) {
    $pdf->Image($logo2, 180, 5, 20, 20);
}

$xEntete = 32;
$largeurEntete = 146;

// NOM DE L'ENTREPRISE

if ($nomEntreprise !== '') {

    $tailleNom = 22;

    $pdf->SetFont('Arial', 'B', $tailleNom);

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
}

$yEntete = 18;

// ACTIVITE

if ($activite !== '') {

    $pdf->SetFont('Arial', 'B', 10);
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

// ADRESSE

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

// TELEPHONES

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

// EMAIL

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

// Ligne de séparation
$yFinEntete = max($pdf->GetY(), 30);

$pdf->Line(10, $yFinEntete + 1, 200, $yFinEntete + 1);

$pdf->SetY($yFinEntete + 4);

// =====================================================
// 11. INFORMATIONS DE LA FACTURE
// =====================================================

$pdf->SetFont('Arial', 'B', 10);

$pdf->SetX(110);

$pdf->Cell(12, 6, "Date :", 0, 0);
$pdf->Cell(25, 6, $date, 0, 0);

$pdf->Cell(15, 6, "Heure :", 0, 0);
$pdf->Cell(25, 6, $heure, 0, 1);

// Numéro de facture
$pdf->SetX(10);

$pdf->Cell(
    40,
    6,
    txt("Facture-" . $type_operation . " N°"),
    0,
    0
);

$pdf->Cell(40, 6, txt($rgmt), 0, 1);

$pdf->Ln(3);

// Client
$pdf->SetX(10);

$pdf->Cell(40, 6, "Nom Client :", 0, 0);
$pdf->Cell(150, 6, txt($nom_client), 0, 1);

$pdf->Ln(2);

// Représentant
$pdf->SetX(10);

$pdf->Cell(40, 6, "Nom Rep. Client :", 0, 0);
$pdf->Cell(150, 6, txt($rep_client), 0, 1);

$pdf->Ln(2);

// Agent
$pdf->SetX(10);

$pdf->Cell(40, 6, txt("Agent :"), 0, 0);
$pdf->Cell(150, 6, txt($nom_agent), 0, 1);

$pdf->Ln(4);

// =====================================================
// 12. TABLEAU DES OPERATIONS
// =====================================================

$pdf->SetFont('Arial', 'B', 9);

$pdf->Cell(10, 8, txt('N°'), 1, 0, 'C');
$pdf->Cell(22, 8, 'Base', 1, 0, 'C');
$pdf->Cell(18, 8, 'Poids Air', 1, 0, 'C');
$pdf->Cell(20, 8, 'Poids Eau', 1, 0, 'C');
$pdf->Cell(20, 8, 'Densite', 1, 0, 'C');
$pdf->Cell(20, 8, 'Carat', 1, 0, 'C');
$pdf->Cell(25, 8, 'Prix Unitaire', 1, 0, 'C');
$pdf->Cell(40, 8, 'Montant', 1, 1, 'C');

$pdf->SetFont('Arial', '', 9);

// =====================================================
// 13. INITIALISATION DES TOTAUX
// =====================================================

$numero = 1;

$totalPoidsAir = 0;
$totalPoidsEau = 0;
$totalDensite = 0;
$totalCarat = 0;
$totalMontant = 0;

$nbLignes = 0;

// =====================================================
// 14. AFFICHAGE DES OPERATIONS
// =====================================================

while ($row = mysqli_fetch_assoc($result)) {

    $pdf->Cell(10, 7, $numero, 1, 0, 'C');

    $pdf->Cell(
        22,
        7,
        formatSansArrondi($row['Base'] ?? 0, 0),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        18,
        7,
        formatSansArrondi($row['PoidsAir'] ?? 0, 2),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        20,
        7,
        formatSansArrondi($row['PoidsEau'] ?? 0, 2),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        20,
        7,
        formatSansArrondi($row['Densite'] ?? 0, 2),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        20,
        7,
        number_format((float) ($row['Carat'] ?? 0), 2, '.', ' '),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        25,
        7,
        formatSansArrondi($row['PrixUnitaire'] ?? 0, 0),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        40,
        7,
        formatSansArrondi($row['Montant'] ?? 0, 0),
        1,
        1,
        'R'
    );

    $numero++;

    $totalPoidsAir += (float) ($row['PoidsAir'] ?? 0);
    $totalPoidsEau += (float) ($row['PoidsEau'] ?? 0);
    $totalDensite += (float) ($row['Densite'] ?? 0);
    $totalCarat += (float) ($row['Carat'] ?? 0);
    $totalMontant += (float) ($row['Montant'] ?? 0);

    $nbLignes++;
}

// =====================================================
// 15. CALCUL DES TOTAUX ET DU CARAT MOYEN
// =====================================================

$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 10);

$SommePoidsAir = 0;
$SommePoidsEau = 0;
$sommeMontant = 0;

$moyenneDensite = 0;
$moyenneDensiteAffichage = 0;
$moyenneCarat = 0;

if ($nbLignes > 0) {

    // Totaux des poids
    $SommePoidsAir = round($totalPoidsAir, 2);
    $SommePoidsEau = round($totalPoidsEau, 2);

    $sommeMontant = $totalMontant;

    // Calcul de la densité avec les poids affichés
    if ($SommePoidsEau > 0) {

        $moyenneDensite = floor(
            ($SommePoidsAir / $SommePoidsEau) * 100
        ) / 100;

        $moyenneDensiteAffichage = $moyenneDensite;

        // Recherche du carat dans le barème
        $sqlBareme = "
            SELECT Carat
            FROM bareme
            WHERE ? BETWEEN Densite_min AND Densite_max
            LIMIT 1
        ";

        $stmtBareme = mysqli_prepare($conn, $sqlBareme);

        if (!$stmtBareme) {
            die("Erreur préparation barème : " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmtBareme,
            "d",
            $moyenneDensite
        );

        mysqli_stmt_execute($stmtBareme);

        $resultBareme = mysqli_stmt_get_result($stmtBareme);

        if ($rowBareme = mysqli_fetch_assoc($resultBareme)) {

            $moyenneCarat = (float) $rowBareme['Carat'];

        } else {

            error_log(
                "Carat introuvable : entreprise=" .
                $company_id .
                ", utilisateur=" . $user_id .
                ", Rgmt=" . $rgmt .
                ", densite=" . $moyenneDensite
            );
        }

        mysqli_stmt_close($stmtBareme);

    } else {

        error_log(
            "Poids eau nul : entreprise=" .
            $company_id .
            ", utilisateur=" . $user_id .
            ", Rgmt=" . $rgmt
        );
    }
}

// =====================================================
// 16. LIGNE DES TOTAUX
// =====================================================

$pdf->Cell(10, 8, '', 0, 0, 'C');
$pdf->Cell(22, 8, '-', 0, 0, 'C');

$pdf->Cell(
    18,
    8,
    formatSansArrondi($SommePoidsAir, 2),
    1,
    0,
    'R'
);

$pdf->Cell(
    20,
    8,
    formatSansArrondi($SommePoidsEau, 2),
    1,
    0,
    'R'
);

// Densité moyenne
$pdf->Cell(
    20,
    8,
    number_format($moyenneDensiteAffichage, 2, '.', ' '),
    1,
    0,
    'R'
);

// Carat moyen
$pdf->Cell(
    20,
    8,
    number_format($moyenneCarat, 2, '.', ' '),
    1,
    0,
    'R'
);

$pdf->Cell(25, 8, '-', 0, 0, 'C');

$pdf->Cell(
    40,
    8,
    formatSansArrondi($sommeMontant, 0),
    1,
    1,
    'R'
);

$pdf->Ln(5);

// =====================================================
// 17. MONTANT EN LETTRES
// =====================================================

$pdf->SetFont('Arial', 'B', 11);

$pdf->MultiCell(
    175,
    8,
    txt(
        "Arrêtée la présente facture à la somme de : " .
        convertir_en_lettres($sommeMontant) .
        " francs CFA"
    ),
    1,
    'L'
);

$pdf->Ln(8);

// =====================================================
// 18. SIGNATURES
// =====================================================

$pdf->SetFont('Arial', 'BU', 11);

$pdf->Cell(
    80,
    8,
    txt("Signature du Gestionnaire"),
    0,
    0,
    'C'
);

$pdf->SetX(120);

$pdf->Cell(
    80,
    8,
    txt("Signature du Client"),
    0,
    1,
    'C'
);

// =====================================================
// 19. GENERATION DU PDF
// =====================================================

mysqli_stmt_close($stmt);

$pdfContent = $pdf->Output('S');

// Nettoyage du tampon
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/pdf');

header(
    'Content-Disposition: inline; filename="facture_or_' .
    preg_replace('/[^a-zA-Z0-9_-]/', '_', $rgmt) .
    '.pdf"'
);

header('Content-Length: ' . strlen($pdfContent));

echo $pdfContent;

exit;
