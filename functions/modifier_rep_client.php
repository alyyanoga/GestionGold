<?php

header('Content-Type: application/json; charset=utf-8');

include(__DIR__ . "/../functions/functions.php");


$company_id = company_id_actuelle();
if ($company_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session entreprise invalide.']);
    exit;
}

$repClient = $_POST['txt_rep_client'] ?? '';

$sql = "
    UPDATE temptransactionor
    SET NomRepClient = ?
    WHERE company_id = ?
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "s",
    $repClient,
    $company_id
);

if($stmt->execute()){

    echo json_encode([
        "success" => true,
        "message" => "Mouvement mis à jour pour toutes les transactions",
        "mouvement" => $repClient
    ]);

}else{

    echo json_encode([
        "success" => false,
        "message" => $stmt->error
    ]);
}

?>