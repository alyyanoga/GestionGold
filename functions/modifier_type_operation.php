
<?php

header('Content-Type: application/json; charset=utf-8');

include(__DIR__ . "/../functions/functions.php");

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

$mouvement = trim($_POST['txt_type_operation'] ?? '');

if ($mouvement === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Type d’opération invalide.'
    ]);
    exit;
}

// 1. Vérifier si des transactions existent
$sqlVerif = "
    SELECT COUNT(*) AS nombre
    FROM temptransactionor
    WHERE company_id = ?
    AND user_id = ?
";

$stmtVerif = $conn->prepare($sqlVerif);
$stmtVerif->bind_param("ii", $company_id, $user_id);
$stmtVerif->execute();

$resultat = $stmtVerif->get_result();
$row = $resultat->fetch_assoc();

$stmtVerif->close();

// 2. Si aucune transaction, ne rien faire
if ((int) $row['nombre'] === 0) {
    echo json_encode([
        'success' => true,
        'vide' => true,
        'message' => 'Aucune transaction à modifier.'
    ]);
    exit;
}

// 3. Mettre à jour uniquement les transactions de cet utilisateur
$sql = "
    UPDATE temptransactionor
    SET Mouvement = ?
    WHERE company_id = ?
    AND user_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sii", $mouvement, $company_id, $user_id);

if ($stmt->execute()) {

    echo json_encode([
        'success' => true,
        'vide' => false,
        'message' => 'Mouvement mis à jour avec succès.',
        'mouvement' => $mouvement
    ]);

} else {

    echo json_encode([
        'success' => false,
        'message' => $stmt->error
    ]);
}

$stmt->close();

?>
