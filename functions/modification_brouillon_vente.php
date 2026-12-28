
<?php

header('Content-Type: application/json; charset=utf-8');

include("../functions/functions.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transactionStarted = false;

try {

    // --------------------------------------------------
    // 1. IDENTIFICATION
    // --------------------------------------------------

    $company_id = (int) company_id_actuelle();
    $user_id = (int) ($_SESSION['Id'] ?? 0);

    if ($company_id <= 0 || $user_id <= 0) {
        throw new Exception("Session entreprise ou utilisateur invalide.");
    }

    // --------------------------------------------------
    // 2. RECUPERATION DU REGLEMENT
    // --------------------------------------------------

    $Rgmt = trim($_POST['Rgmt'] ?? '');

    if ($Rgmt === '') {
        throw new Exception("Règlement non reçu.");
    }

    mysqli_begin_transaction($conn);
    $transactionStarted = true;

    // --------------------------------------------------
    // 3. VERROUILLER LES ANCIENNES OPERATIONS
    // --------------------------------------------------

    $sqlLock = "
        SELECT Id
        FROM transaction_totale_or
        WHERE Rgmt = ?
        AND company_id = ?
        AND user_id = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $sqlLock);

    mysqli_stmt_bind_param(
        $stmt,
        "sii",
        $Rgmt,
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $resultLock = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($resultLock) === 0) {
        throw new Exception(
            "Aucune opération trouvée pour ce règlement."
        );
    }

    mysqli_stmt_close($stmt);

    // --------------------------------------------------
    // 4. VERIFIER QUE LE BROUILLON EXISTE
    // --------------------------------------------------

    $sqlBrouillon = "
        SELECT Id
        FROM brouillon_vente_or
        WHERE Rgmt = ?
        AND company_id = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $sqlBrouillon);

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $Rgmt,
        $company_id
    );

    mysqli_stmt_execute($stmt);

    $resultBrouillon = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($resultBrouillon) === 0) {
        throw new Exception(
            "Brouillon introuvable pour ce règlement."
        );
    }

    mysqli_stmt_close($stmt);

    // --------------------------------------------------
    // 5. SUPPRIMER LES ANCIENNES LIGNES TEMPORAIRES
    // DU MEME REGLEMENT UNIQUEMENT
    // --------------------------------------------------

    $sqlDeleteTemp = "
        DELETE FROM temptransactionor
        WHERE Rgmt = ?
        AND company_id = ?
        AND user_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sqlDeleteTemp);

    mysqli_stmt_bind_param(
        $stmt,
        "sii",
        $Rgmt,
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    // --------------------------------------------------
    // 6. COPIER LES ANCIENNES OPERATIONS
    // DANS LA TABLE TEMPORAIRE
    // --------------------------------------------------

    $sqlInsert = "
        INSERT INTO temptransactionor
        (
            Base,
            PoidsAir,
            PoidsEau,
            Densite,
            Carat,
            PrixUnitaire,
            Montant,
            Rgmt,
            Dates,
            Mouvement,
            compteClient,
            NomClient,
            NomRepClient,
            NomUser,
            Heure,
            idClient,
            Telephone,
            company_id,
            user_id
        )
        SELECT
            Base,
            PoidsAir,
            PoidsEau,
            Densite,
            Carat,
            PrixUnitaire,
            Montant,
            Rgmt,
            Dates,
            Mouvement,
            compteClient,
            NomClient,
            NomRepClient,
            NomUser,
            Heure,
            idClient,
            Telephone,
            company_id,
            user_id
        FROM transaction_totale_or
        WHERE Rgmt = ?
        AND company_id = ?
        AND user_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sqlInsert);

    mysqli_stmt_bind_param(
        $stmt,
        "sii",
        $Rgmt,
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $nombreOperations = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($nombreOperations <= 0) {
        throw new Exception("Aucune opération copiée.");
    }

    // --------------------------------------------------
    // 7. RECUPERER LES INFORMATIONS CLIENT
    // --------------------------------------------------

    $sqlClient = "
        SELECT
            t.NomClient,
            t.NomRepClient,
            t.Rgmt,
            t.Mouvement,
            t.compteClient,
            c.Solde
        FROM transaction_totale_or t
        INNER JOIN clients c
            ON t.compteClient = c.Numero
            AND c.company_id = t.company_id
        WHERE t.Rgmt = ?
        AND t.company_id = ?
        AND t.user_id = ?
        LIMIT 1
    ";

    $stmt = mysqli_prepare($conn, $sqlClient);

    mysqli_stmt_bind_param(
        $stmt,
        "sii",
        $Rgmt,
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$row) {
        throw new Exception("Informations client introuvables.");
    }

    // --------------------------------------------------
    // 8. VALIDER LA TRANSACTION
    // --------------------------------------------------

    mysqli_commit($conn);
    $transactionStarted = false;

    // --------------------------------------------------
    // 9. MARQUER LE MODE MODIFICATION
    // --------------------------------------------------

    $_SESSION['modification_vente_or'] = [
        'rgmt' => $Rgmt,
        'company_id' => $company_id,
        'user_id' => $user_id
    ];

    // --------------------------------------------------
    // 10. REPONSE JSON
    // --------------------------------------------------

    echo json_encode([
        'success' => true,
        'client' => $row['NomClient'],
        'rep_client' => $row['NomRepClient'],
        'rgmt' => $row['Rgmt'],
        'type_operation' => $row['Mouvement'],
        'numero_compte' => $row['compteClient'],
        'solde_client' => number_format(
            (float) $row['Solde'],
            0,
            ',',
            ' '
        ),
        'nombre_operations' => $nombreOperations,
        'message' => 'Opération chargée pour modification.'
    ]);

    exit;

} catch (Throwable $e) {

    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    error_log(
        "Erreur modification vente or : " . $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

    exit;
}
