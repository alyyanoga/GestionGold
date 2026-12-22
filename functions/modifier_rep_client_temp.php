
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . "/functions.php";

// ============================================
// 1. VERIFICATION DE L'ENTREPRISE
// ============================================

$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Session entreprise invalide.'
    ]);
    exit;
}

// ============================================
// 2. RECUPERATION DES DONNEES
// ============================================

$rgmt = trim($_POST['rgmt'] ?? '');
$rep_client = trim($_POST['rep_client'] ?? '');

if ($rgmt === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Numéro de règlement introuvable.'
    ]);
    exit;
}

// ============================================
// 3. VERIFICATION DES LIGNES
// ============================================

$sql_verif = "SELECT COUNT(*) AS total
              FROM temptransactionor
              WHERE company_id = ?
              AND Rgmt = ?";

$stmt_verif = mysqli_prepare($conn, $sql_verif);

mysqli_stmt_bind_param($stmt_verif, "is", $company_id, $rgmt);

mysqli_stmt_execute($stmt_verif);

$result = mysqli_stmt_get_result($stmt_verif);
$donnees = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt_verif);

if ((int)($donnees['total'] ?? 0) <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Aucune transaction temporaire trouvée pour ce règlement.'
    ]);
    exit;
}

// ============================================
// 4. MODIFICATION DU REPRESENTANT CLIENT
// ============================================

$sql = "UPDATE temptransactionor
        SET NomRepClient = ?
        WHERE company_id = ?
        AND Rgmt = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "sis",
    $rep_client,
    $company_id,
    $rgmt
);

if (mysqli_stmt_execute($stmt)) {

    echo json_encode([
        'success' => true,
        'message' => 'Représentant du client modifié avec succès.'
    ]);

} else {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la modification : ' . mysqli_stmt_error($stmt)
    ]);
}

mysqli_stmt_close($stmt);
exit;
