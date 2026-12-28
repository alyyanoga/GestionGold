
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/../serveur/bdd.php";
require_once __DIR__ . "/functions.php";

header('Content-Type: application/json; charset=utf-8');

try {

    $company_id = (int) company_id_actuelle();

    if ($company_id <= 0) {
        throw new Exception("Entreprise non identifiée.");
    }

    $sql = "SELECT c.Id, c.Numero, c.Prenom, c.Nom, c.Telephone, c.Solde
        FROM clients AS c
        WHERE c.company_id = ?
        AND EXISTS (
            SELECT 1
            FROM table_engagement_achat AS e
            WHERE e.idClient = c.Id
            AND e.company_id = c.company_id
        )
        ORDER BY c.Id DESC";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $company_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $clients = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $clients[] = $row;
    }

    mysqli_stmt_close($stmt);

    echo json_encode([
        "success" => true,
        "clients" => $clients
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
