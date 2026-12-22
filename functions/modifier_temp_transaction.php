<?php
header('Content-Type: application/json; charset=utf-8');


include(__DIR__ . "/../functions/functions.php");


$company_id = company_id_actuelle();
if ($company_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session entreprise invalide.']);
    exit;
}

$nomClient    = $_POST['txt_nom_client'] ?? '';
$nomRepClient = $_POST['txt_rep_client'] ?? '';
$compteClient = $_POST['txt_numero_compte'] ?? '';
$idClient     = $_POST['txtIdClient'] ?? 0;
$typeOperation =  $_POST['txt_type_operation'] ?? '';


// Vérifier s'il existe une transaction temporaire
$sql = "SELECT COUNT(*) AS total FROM temptransactionor WHERE company_id = $company_id";

$result = $conn->query($sql);
$row = $result->fetch_assoc();


if($row['total'] > 0){

    // Modifier les données existantes
   $sqlUpdate = "
    UPDATE temptransactionor SET
        compteClient = ?,
        NomClient = ?,
        NomRepClient = ?,
        idClient = ?,
        Mouvement = ?
    WHERE company_id = ?
";

$stmt = $conn->prepare($sqlUpdate);

$stmt->bind_param(
    "sssisi",
    $compteClient,
    $nomClient,
    $nomRepClient,
    $idClient,
    $typeOperation,
    $company_id
);

if($stmt->execute()){

    echo json_encode([
        "success"=>true,
        "message"=>"Transaction temporaire mise à jour"
    ]);

}else{

    echo json_encode([
        "success"=>false,
        "message"=>$stmt->error
    ]);
}
}

?>