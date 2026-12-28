<?php

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/functions.php';

header("Content-Type: application/json; charset=UTF-8");

$company_id = (int) company_id_actuelle();
$IdClient = (int) ($_POST['txtIdClient'] ?? 0);

if ($IdClient <= 0 || $company_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Client ou entreprise invalide."
    ]);
    exit;
}

// Réutiliser le numéro si le même client est déjà sélectionné
// dans le même engagement en cours.


try {

    mysqli_begin_transaction($conn);

    // Créer le compteur de l'entreprise s'il n'existe pas
    $sql = "INSERT INTO compteur_regiment_engagement
            (company_id, dernier_numero)
            VALUES (?, 0)
            ON DUPLICATE KEY UPDATE company_id = VALUES(company_id)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $company_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Verrouiller le compteur pour éviter les doublons
    $sql = "SELECT dernier_numero
            FROM compteur_regiment_engagement
            WHERE company_id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $company_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    $nouveauNumero = (int) $row['dernier_numero'] + 1;

    // Actualiser le compteur
    $sql = "UPDATE compteur_regiment_engagement
            SET dernier_numero = ?
            WHERE company_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $nouveauNumero, $company_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Enregistrer le numéro dans regiments_engagement
    $sql = "INSERT INTO regiments_engagement (Numero, company_id)
            VALUES (?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $nouveauNumero, $company_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    // Mémoriser le numéro pour éviter une nouvelle attribution
    // si le même client est sélectionné à nouveau.
    $_SESSION['regiment_engagement'][$company_id] = [
        'client_id' => $IdClient,
        'numero' => $nouveauNumero
    ];

    echo json_encode([
        "success" => true,
        "numero" => $nouveauNumero
    ]);

} catch (Throwable $e) {

    mysqli_rollback($conn);

    echo json_encode([
        "success" => false,
        "message" => "Erreur : " . $e->getMessage()
    ]);
}