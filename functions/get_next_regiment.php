
<?php
include("../functions/functions.php");

header('Content-Type: application/json; charset=utf-8');

// Verrou pour éviter deux créations simultanées
$lock = mysqli_query($conn, "SELECT GET_LOCK('gescogold_regiment', 10)");

if (!$lock || (int)mysqli_fetch_row($lock)[0] !== 1) {
    echo json_encode([
        'success' => false,
        'message' => 'Impossible de générer le numéro.'
    ]);
    exit;
}

try {

    // Récupérer le dernier numéro
    $sql = "SELECT MAX(CAST(Numero AS UNSIGNED)) AS dernier
            FROM regiments";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        throw new Exception(mysqli_error($conn));
    }

    $row = mysqli_fetch_assoc($result);

    $dernier = (int)($row['dernier'] ?? 0);

    // Générer le suivant
    $regiment = sprintf("%04d", $dernier + 1);

    // Enregistrer dans la table
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO regiments (Numero) VALUES (?)"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "s", $regiment);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    echo json_encode([
        'success' => true,
        'rgmt' => $regiment
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

} finally {

    mysqli_query($conn, "SELECT RELEASE_LOCK('gescogold_regiment')");
}

exit;
?>
