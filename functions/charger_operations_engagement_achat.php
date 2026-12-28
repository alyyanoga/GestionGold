
<?php

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/functions.php';

header("Content-Type: application/json; charset=UTF-8");

try {

    $company_id = (int) company_id_actuelle();
    $Id_client = (int) ($_POST['txtIdClient'] ?? 0);

    if ($Id_client <= 0) {
        echo json_encode([
            "success" => false,
            "message" => "Identifiant client invalide."
        ]);
        exit;
    }

    $sql = "SELECT Id, Base, PoidsAir, PoidsEau, Densite, Carat, Montant
        FROM table_engagement_achat
        WHERE idClient = ?
        AND company_id = ?
        ORDER BY Id DESC";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "ii", $Id_client, $company_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $operations = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $operations[] = $row;
    }

    mysqli_stmt_close($stmt);

    echo json_encode([
        "success" => true,
        "operations" => $operations
    ]);

} catch (Throwable $e) {

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
