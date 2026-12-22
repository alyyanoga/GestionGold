<?php

header('Content-Type: application/json');
include(__DIR__ . "/../functions/functions.php");


$company_id = company_id_actuelle();
if ($company_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session entreprise invalide.']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);

if ($id > 0) {

    $sql = "DELETE FROM temptransactionor WHERE Id = $id AND company_id = $company_id";

    if (mysqli_query($conn, $sql)) {

        echo json_encode([
            'success' => true
        ]);

    } else {

        echo json_encode([
            'success' => false,
            'message' => mysqli_error($conn)
        ]);
    }

} else {

    echo json_encode([
        'success' => false,
        'message' => 'ID invalide'
    ]);
}