
<?php

include("../functions/functions.php");

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// --------------------------------------------------
// 1. IDENTIFICATION
// --------------------------------------------------

$company_id = (int) company_id_actuelle();
$user_id = (int) ($_SESSION['Id'] ?? 0);

if ($company_id <= 0 || $user_id <= 0) {

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Session entreprise ou utilisateur invalide.'
    ]);

    exit;
}

try {

    // --------------------------------------------------
    // 2. TRANSACTION
    // --------------------------------------------------

    mysqli_begin_transaction($conn);

    // --------------------------------------------------
    // 3. VERROUILLER LES OPERATIONS DE CET UTILISATEUR
    // --------------------------------------------------

    $sql = "
        SELECT Id
        FROM temptransactionor
        WHERE company_id = ?
        AND user_id = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {

        throw new Exception(
            "Aucune opération temporaire trouvée pour cet utilisateur."
        );
    }

    mysqli_stmt_close($stmt);

    // --------------------------------------------------
    // 4. TRANSFERER VERS TRANSACTION_TOTALE_OR
    // --------------------------------------------------

    $sqlInsert = "
        INSERT INTO transaction_totale_or
        (
            company_id,
            user_id,
            Base,
            PoidsAir,
            PoidsEau,
            Densite,
            Carat,
            PrixUnitaire,
            Montant,
            Rgmt,
            Dates,
            Heure,
            Mouvement,
            compteClient,
            NomClient,
            NomRepClient,
            NomUser,
            idClient,
            Telephone,
            Transactions
        )
        SELECT
            company_id,
            user_id,
            Base,
            PoidsAir,
            PoidsEau,
            Densite,
            Carat,
            PrixUnitaire,
            Montant,
            Rgmt,
            Dates,
            COALESCE(Heure, CURTIME()),
            Mouvement,
            compteClient,
            NomClient,
            NomRepClient,
            NomUser,
            idClient,
            Telephone,
            'DEPOT OR'
        FROM temptransactionor
        WHERE company_id = ?
        AND user_id = ?
    ";

    $stmtInsert = mysqli_prepare($conn, $sqlInsert);

    mysqli_stmt_bind_param(
        $stmtInsert,
        "ii",
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmtInsert);

    $insertCount = mysqli_stmt_affected_rows($stmtInsert);

    mysqli_stmt_close($stmtInsert);

    if ($insertCount <= 0) {

        throw new Exception(
            "Aucune opération transférée."
        );
    }

    // --------------------------------------------------
    // 5. VALIDATION
    // NE PAS SUPPRIMER LES DONNEES TEMPORAIRES ICI
    // --------------------------------------------------

    mysqli_commit($conn);

    echo json_encode([
        'success' => true,
        'message' => "$insertCount opérations transférées",
        'insertCount' => $insertCount
    ]);

    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    error_log(
        "Transfert transaction totale or : " .
        $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

    exit;
}
