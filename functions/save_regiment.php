
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/functions.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Session entreprise invalide.'
    ]);

    exit;
}

$lockName = 'gescogold_regiment_' . $company_id;

$verrouObtenu = false;
$transactionDemarree = false;

try {

    // ==========================================
    // 1. VERROUILLAGE PAR ENTREPRISE
    // ==========================================

    $stmt = mysqli_prepare(
        $conn,
        "SELECT GET_LOCK(?, 15)"
    );

    mysqli_stmt_bind_param($stmt, "s", $lockName);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $lock = mysqli_fetch_row($result);

    mysqli_stmt_close($stmt);

    if (!$lock || (int)$lock[0] !== 1) {
        throw new Exception(
            "Impossible de réserver un numéro de règlement."
        );
    }

    $verrouObtenu = true;

    // ==========================================
    // 2. DEMARRER LA TRANSACTION
    // ==========================================

    mysqli_begin_transaction($conn);
    $transactionDemarree = true;

    // ==========================================
       // ==========================================
    // 3. SYNCHRONISER LE COMPTEUR COMMUN
    // ==========================================

    $sql = "
        SELECT COALESCE(MAX(Numero), 0) AS dernier
        FROM regiments
        WHERE company_id = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $company_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    $dernierNumero = (int) $row['dernier'];

    // Vérifier aussi le compteur existant
    $sql = "
        SELECT dernier_numero
        FROM compteur_regiment
        WHERE company_id = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $company_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $rowCompteur = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    $dernierCompteur = (int) ($rowCompteur['dernier_numero'] ?? 0);

    // Retenir la valeur la plus élevée
    $nouveauNumero = max($dernierNumero, $dernierCompteur) + 1;

    // Enregistrer le nouveau compteur
    $sql = "
        INSERT INTO compteur_regiment
            (company_id, dernier_numero)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE
            dernier_numero = VALUES(dernier_numero)
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $company_id,
        $nouveauNumero
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    // ==========================================
    // 4. ENREGISTRER LE NOUVEAU NUMERO
    // ==========================================

    $sql = "
        INSERT INTO regiments
        (Numero, company_id)
        VALUES (?, ?)
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $nouveauNumero,
        $company_id
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    // ==========================================
    // 5. VALIDER
    // ==========================================

    mysqli_commit($conn);

    $transactionDemarree = false;

    // Format d'affichage : 0001, 0002, 0003...
    $rgmt = str_pad(
        (string)$nouveauNumero,
        4,
        "0",
        STR_PAD_LEFT
    );

    echo json_encode([
        'success' => true,
        'rgmt' => $rgmt,
        'message' => 'Nouveau règlement créé avec succès.'
    ]);

} catch (Throwable $e) {

    if ($transactionDemarree) {
        mysqli_rollback($conn);
    }

    http_response_code(500);

    error_log(
        "save_regiment.php : " . $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

} finally {

    if ($verrouObtenu) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT RELEASE_LOCK(?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $lockName
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

}

exit;
