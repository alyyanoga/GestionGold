
<?php

include("../functions/functions.php");

header('Content-Type: application/json; charset=utf-8');

// Récupérer l'entreprise connectée
$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Entreprise non identifiée."
    ]);
    exit;
}

// Récupérer le solde de la caisse
$sql = "SELECT Solde
        FROM caisse
        WHERE company_id = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => mysqli_error($conn)
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$row = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode([
        "success" => false,
        "message" => "Aucune caisse trouvée pour cette entreprise."
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "solde" => number_format((float)$row['Solde'], 0, ',', ' ')
]);
