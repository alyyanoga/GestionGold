
<?php

include("functions.php");

header('Content-Type: application/json; charset=utf-8');

$company_id = (int) company_id_actuelle();
$user_id = (int) ($_SESSION['Id'] ?? 0);

if ($company_id <= 0 || $user_id <= 0) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Session invalide.'
    ]);

    exit;
}

try {

    $sql = "
        DELETE FROM temptransactionor
        WHERE company_id = ?
        AND user_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    echo json_encode([
        'success' => true,
        'message' => 'Opérations temporaires supprimées.'
    ]);

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    error_log("Erreur suppression temptransactionor : " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression.'
    ]);
}
