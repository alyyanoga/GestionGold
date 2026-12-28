
<?php

header('Content-Type: application/json; charset=utf-8');

include(__DIR__ . "/../functions/functions.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// --------------------------------------------------
// 1. IDENTIFICATION
// --------------------------------------------------

$company_id = (int) company_id_actuelle();
$user_id = (int) ($_SESSION['Id'] ?? 0);

if ($company_id <= 0 || $user_id <= 0) {

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Session entreprise ou utilisateur invalide.'
    ]);

    exit;
}

// --------------------------------------------------
// 2. RECUPERATION DES DONNEES
// --------------------------------------------------

$numero = trim($_POST['txt_numero_compte'] ?? '');
$id_client = (int) ($_POST['txtIdClient'] ?? 0);
$client = trim($_POST['txt_nom_client'] ?? '');
$rep_client = trim($_POST['txt_rep_client'] ?? '');
$type_operation = trim($_POST['txt_type_operation'] ?? '');
$regiment = trim($_POST['txt_rgmt'] ?? '');
$date = trim($_POST['txt_date'] ?? '');

$base = $_POST['txt_base'] ?? '';
$poids_air = $_POST['txt_poids_air'] ?? '';
$poids_eau = $_POST['txt_poids_eau'] ?? '';
$densite = $_POST['txt_densite'] ?? '';
$carat = $_POST['txt_carat'] ?? '';
$prix_unitaire = $_POST['txt_prix_unitaire'] ?? '';
$montant = $_POST['txt_montant'] ?? '';

$utilisateur = trim(
    ($_SESSION['Prenom'] ?? '') . ' ' .
    ($_SESSION['Nom'] ?? '')
);

// --------------------------------------------------
// 3. HEURE DE BAMAKO
// --------------------------------------------------

date_default_timezone_set('Africa/Bamako');

$heure = date('H:i:s');
error_log("TEST AJOUT BARRE - HEURE : " . $heure);

$mouvement = $type_operation;

// --------------------------------------------------
// 4. VERIFICATION DES DOUBLONS
// --------------------------------------------------

$sql_verif = "
    SELECT Id
    FROM temptransactionor
    WHERE company_id = ?
    AND user_id = ?
    AND Rgmt = ?
    AND PoidsAir = ?
    AND Carat = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql_verif);

mysqli_stmt_bind_param(
    $stmt,
    "iisss",
    $company_id,
    $user_id,
    $regiment,
    $poids_air,
    $carat
);

mysqli_stmt_execute($stmt);

$result_verif = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result_verif) > 0) {

    mysqli_stmt_close($stmt);

    echo json_encode([
        'success' => false,
        'message' => 'Cette barre existe déjà pour ce règlement.'
    ]);

    exit;
}

mysqli_stmt_close($stmt);

// --------------------------------------------------
// 5. INSERTION DANS TEMPTRANSACTIONOR
// --------------------------------------------------

$sql = "
    INSERT INTO temptransactionor
    (
        company_id,
        user_id,
        Base,
        PoidsAir,
        PoidsEau,
        Densite,
        Carat,
        PrixUnitaire,
        Montant,
        Rgmt,
        Dates,
        Mouvement,
        compteClient,
        NomClient,
        NomRepClient,
        NomUser,
        idClient,
        Heure
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iissssssssssssssss",
    $company_id,
    $user_id,
    $base,
    $poids_air,
    $poids_eau,
    $densite,
    $carat,
    $prix_unitaire,
    $montant,
    $regiment,
    $date,
    $mouvement,
    $numero,
    $client,
    $rep_client,
    $utilisateur,
    $id_client,
    $heure
);

mysqli_stmt_execute($stmt);

$id = mysqli_insert_id($conn);

mysqli_stmt_close($stmt);

// --------------------------------------------------
// 6. REPONSE JSON
// --------------------------------------------------

echo json_encode([
    'success' => true,
    'id' => $id,
    'base' => $base,
    'poids_air' => $poids_air,
    'poids_eau' => $poids_eau,
    'densite' => $densite,
    'carat' => $carat,
    'prix' => $prix_unitaire,
    'montant' => $montant,
    'regiment' => $regiment,
    'date' => $date,
    'heure' => $heure,
    'type_operation' => $mouvement,
    'client' => $client,
    'rep_client' => $rep_client
]);

exit;
