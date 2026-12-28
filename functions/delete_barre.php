
<?php

header('Content-Type: application/json; charset=utf-8');

include(__DIR__ . "/../functions/functions.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $company_id = (int) company_id_actuelle();
    $user_id = (int) ($_SESSION['Id'] ?? 0);

    if ($company_id <= 0 || $user_id <= 0) {
        throw new Exception("Session entreprise ou utilisateur invalide.");
    }

    $id = (int) ($_POST['id'] ?? 0);

    if ($id <= 0) {
        throw new Exception("ID invalide.");
    }

    $sql = "
        DELETE FROM temptransactionor
        WHERE Id = ?
        AND company_id = ?
        AND user_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $id,
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $supprime = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($supprime > 0) {

        echo json_encode([
            'success' => true,
            'message' => 'Opération supprimée.'
        ]);

    } else {

        echo json_encode([
            'success' => false,
            'message' => 'Opération introuvable ou non autorisée.'
        ]);
    }

} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
