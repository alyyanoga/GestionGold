<?php

include("../functions/functions.php");


$company_id = company_id_actuelle();
if ($company_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session entreprise invalide.']);
    exit;
}

if ($conn->connect_error) {
    die(json_encode([
        "success" => false,
        "message" => $conn->connect_error
    ]));
}

$sql = "SELECT
            AVG(Base) AS moyenneBase,
            SUM(PoidsAir) AS totalPoidsAir,
            SUM(PoidsEau) AS totalPoidsEau,
            SUM(Montant) AS totalMontant
        FROM TempTransactionOr WHERE company_id = $company_id";

$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {

    echo json_encode([
        "success" => true,
        "moyenneBase" => (float)$row["moyenneBase"],
        "totalPoidsAir" => (float)$row["totalPoidsAir"],
        "totalPoidsEau" => (float)$row["totalPoidsEau"],
        "totalMontant" => (float)$row["totalMontant"]
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Aucune donnée."
    ]);

}

$conn->close();