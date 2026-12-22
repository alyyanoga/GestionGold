<?php

include("../functions/functions.php");

header('Content-Type: application/json');

if (!isset($_POST['txt_numero'])) {

    echo json_encode([
        "success" => false,
        "message" => "Client non reçu."
    ]);
    exit;
}

$compteClient = (int)$_POST['txt_numero'];

$company_id = (int)($_SESSION['company_id'] ?? 0);

$sql = "SELECT Solde
        FROM clients
        WHERE Numero = ? AND company_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $compteClient, $company_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if ($row) {

    echo json_encode([
        "success" => true,
        "solde" => number_format($row['Solde'], 0, ',', ' ')
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Client introuvable."
    ]);
}

mysqli_stmt_close($stmt);