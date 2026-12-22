
<?php

header('Content-Type: application/json; charset=utf-8');

// Connexion et fonctions
include(__DIR__ . "/functions.php");

// Vérifier l'entreprise connectée
$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Session entreprise invalide. Reconnectez-vous.'
    ]);
    exit;
}

// Récupérer les données envoyées par JavaScript
$regiment = trim($_POST['rgmt'] ?? '');
$type_operation = trim($_POST['type_operation'] ?? '');

// Vérifier les données
if ($regiment === '' || $type_operation === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Le règlement et le type d’opération sont obligatoires.'
    ]);
    exit;
}

// Types d'opérations autorisés
$operations_autorisees = [
    'Achat',
    'Depot',
    'Engagement',
    'Ecart',
    'Achat B51',
    'Achat B55'
];

if (!in_array($type_operation, $operations_autorisees, true)) {
    echo json_encode([
        'success' => false,
        'message' => 'Type d’opération non autorisé.'
    ]);
    exit;
}

// Vérifier que des transactions existent pour ce règlement
$sql_verif = "SELECT COUNT(*) AS total
              FROM temptransactionor
              WHERE company_id = ?
              AND Rgmt = ?";

$stmt_verif = mysqli_prepare($conn, $sql_verif);

if (!$stmt_verif) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de préparation : ' . mysqli_error($conn)
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt_verif, "is", $company_id, $regiment);
mysqli_stmt_execute($stmt_verif);

$result = mysqli_stmt_get_result($stmt_verif);
$donnees = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt_verif);

if ((int)($donnees['total'] ?? 0) <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Aucune transaction trouvée pour ce règlement.'
    ]);
    exit;
}

// Modifier le mouvement de toutes les transactions du règlement
$sql = "UPDATE temptransactionor
        SET Mouvement = ?
        WHERE company_id = ?
        AND Rgmt = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de préparation : ' . mysqli_error($conn)
    ]);
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "sis",
    $type_operation,
    $company_id,
    $regiment
);

if (mysqli_stmt_execute($stmt)) {

    echo json_encode([
        'success' => true,
        'message' => 'Type d’opération modifié avec succès.',
        'regiment' => $regiment,
        'type_operation' => $type_operation,
        'nombre_transactions' => (int)$donnees['total']
    ]);

} else {

    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la modification : ' . mysqli_stmt_error($stmt)
    ]);
}

mysqli_stmt_close($stmt);

exit;
