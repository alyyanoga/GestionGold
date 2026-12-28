
<?php

require_once("../includes/session_check.php");
require_once("../functions/functions.php");

header('Content-Type: application/json; charset=utf-8');

// --------------------------------------------------
// 1. IDENTIFICATION ENTREPRISE ET UTILISATEUR
// --------------------------------------------------

$company_id = (int) company_id_actuelle();
$user_id = isset($_SESSION['Id']) ? (int) $_SESSION['Id'] : 0;

if ($company_id <= 0 || $user_id <= 0) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Session entreprise ou utilisateur invalide."
    ]);

    exit;
}

// --------------------------------------------------
// 2. CALCUL DES TOTAUX
// --------------------------------------------------

$sql = "
    SELECT
        AVG(Base) AS moyenneBase,
        SUM(PoidsAir) AS totalPoidsAir,
        SUM(PoidsEau) AS totalPoidsEau,
        SUM(Montant) AS totalMontant
    FROM temptransactionor
    WHERE company_id = ?
    AND user_id = ?
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Erreur de préparation : " . mysqli_error($conn)
    ]);

    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $company_id,
    $user_id
);

if (!mysqli_stmt_execute($stmt)) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Erreur de calcul : " . mysqli_stmt_error($stmt)
    ]);

    mysqli_stmt_close($stmt);
    exit;
}

$result = mysqli_stmt_get_result($stmt);

$row = mysqli_fetch_assoc($result);

// --------------------------------------------------
// 3. RETOUR DES RESULTATS
// --------------------------------------------------

echo json_encode([
    "success" => true,
    "moyenneBase" => (float) ($row["moyenneBase"] ?? 0),
    "totalPoidsAir" => (float) ($row["totalPoidsAir"] ?? 0),
    "totalPoidsEau" => (float) ($row["totalPoidsEau"] ?? 0),
    "totalMontant" => (float) ($row["totalMontant"] ?? 0)
]);

mysqli_stmt_close($stmt);
