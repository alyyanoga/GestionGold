
<?php

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/functions.php';

header("Content-Type: application/json; charset=UTF-8");

$company_id = (int) company_id_actuelle();
$IdClient = (int) ($_POST['txtIdClient'] ?? 0);

$transactionActive = false;

if ($IdClient <= 0 || $company_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Client ou entreprise invalide."
    ]);
    exit;
}

try {

    // 1. Démarrer la transaction
    if (!mysqli_begin_transaction($conn)) {
        throw new Exception("Impossible de démarrer la transaction.");
    }

    $transactionActive = true;

    // 2. Vérifier que le client appartient à l'entreprise connectée
    $sql = "
        SELECT Id
        FROM clients
        WHERE Id = ?
        AND company_id = ?
        LIMIT 1
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "ii", $IdClient, $company_id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_bind_result($stmt, $clientTrouve);
    $clientExiste = mysqli_stmt_fetch($stmt);

    mysqli_stmt_close($stmt);

    if (!$clientExiste) {
        throw new Exception("Client introuvable dans cette entreprise.");
    }

    // 3. Incrémenter atomiquement le compteur de cette entreprise
    $sql = "
        INSERT INTO compteur_regiment (company_id, dernier_numero)
        VALUES (?, LAST_INSERT_ID(1))

        ON DUPLICATE KEY UPDATE
        dernier_numero = LAST_INSERT_ID(dernier_numero + 1)
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $company_id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // 4. Récupérer le numéro réservé
    $nouveauNumero = (int) mysqli_insert_id($conn);

    if ($nouveauNumero <= 0) {
        throw new Exception("Impossible de récupérer le numéro du régiment.");
    }

    // 5. Enregistrer le régiment
    $sql = "
        INSERT INTO regiments (Numero, company_id)
        VALUES (?, ?)
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $nouveauNumero,
        $company_id
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // 6. Valider les deux opérations ensemble
    if (!mysqli_commit($conn)) {
        throw new Exception("Impossible de valider la transaction.");
    }

    $transactionActive = false;

    echo json_encode([
        "success" => true,
        "numero" => sprintf("%04d", $nouveauNumero)
    ]);
    
} catch (Throwable $e) {

    if ($transactionActive) {
        mysqli_rollback($conn);
    }

    error_log("Erreur génération régiment : " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
