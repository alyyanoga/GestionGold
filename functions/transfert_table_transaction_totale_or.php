<?php

include("../functions/functions.php");

$company_id = company_id_actuelle();
if ($company_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session entreprise invalide.']);
    exit;
}


$sql = "SELECT * FROM temptransactionor WHERE company_id = $company_id";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode([
        'success' => false,
        'message' => mysqli_error($conn)
    ]);
    exit;
}

$insertCount = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $base = $row['Base'];
    $poids_air = $row['PoidsAir'];
    $poids_eau = $row['PoidsEau'];
    $densite = $row['Densite'];
    $carat = $row['Carat'];
    $prix_unitaire = $row['PrixUnitaire'];
    $montant = $row['Montant'];

    $rgmt = $row['Rgmt'];
    $date = $row['Dates'];
    $mouvement = $row['Mouvement'];
    $compteClient = $row['compteClient'];
    $nomClient = $row['NomClient'];
    $nomRepClient = $row['NomRepClient'];
    $nomUser = $row['NomUser'];
    $idClient = $row['idClient'];
    $telephone = $row['Telephone'];
    $transactions = "DEPOT OR";

    $sqlInsert = "INSERT INTO transaction_totale_or
    (
        company_id,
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
        Telephone,
        Transactions
    )
    VALUES
    (
        '$company_id',
        '$base',
        '$poids_air',
        '$poids_eau',
        '$densite',
        '$carat',
        '$prix_unitaire',
        '$montant',
        '$rgmt',
        '$date',
        '$mouvement',
        '$compteClient',
        '$nomClient',
        '$nomRepClient',
        '$nomUser',
        '$idClient',
        '$telephone',
        '$transactions'
    )";

    if (mysqli_query($conn, $sqlInsert)) {
        $insertCount++;
    }
}

echo json_encode([
    'success' => true,
    'message' => "$insertCount opérations transférées"
]);

exit;