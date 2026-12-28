
<?php

header('Content-Type: application/json; charset=utf-8');

include("../functions/functions.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ==================================================
// 1. IDENTIFICATION
// ==================================================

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

$lockName = 'gescogold_vente_' . $company_id;

$lockObtenu = false;
$transactionDemarree = false;

try {

    // ==================================================
    // 2. VERROUILLAGE DU TRANSFERT PAR ENTREPRISE
    // ==================================================

    $stmtLock = mysqli_prepare(
        $conn,
        "SELECT GET_LOCK(?, 10)"
    );

    mysqli_stmt_bind_param($stmtLock, "s", $lockName);
    mysqli_stmt_execute($stmtLock);

    $lockResult = mysqli_stmt_get_result($stmtLock);
    $lockRow = mysqli_fetch_row($lockResult);

    mysqli_stmt_close($stmtLock);

    if (!$lockRow || (int)$lockRow[0] !== 1) {
        throw new Exception(
            "Impossible de sécuriser le transfert de la vente."
        );
    }

    $lockObtenu = true;

    // ==================================================
    // 3. DÉMARRER LA TRANSACTION
    // ==================================================

    mysqli_begin_transaction($conn);
    $transactionDemarree = true;

    // ==================================================
    // 4. RÉCUPÉRER LES OPÉRATIONS TEMPORAIRES
    // ==================================================

    $sql = "
        SELECT *
        FROM temptransactionor
        WHERE company_id = ?
          AND user_id = ?
        ORDER BY Id ASC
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

    $operations = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $operations[] = $row;
    }

    mysqli_stmt_close($stmt);

    $nombre = count($operations);

    if ($nombre === 0) {
        throw new Exception(
            "Aucune opération temporaire trouvée pour cet utilisateur."
        );
    }

    // ==================================================
    // 5. VÉRIFIER LE RGMT ET LE PROPRIÉTAIRE
    // ==================================================

    $rgmt = null;

    $nomConnecte = trim(
        ($_SESSION['Prenom'] ?? '') . ' ' .
        ($_SESSION['Nom'] ?? '')
    );

    foreach ($operations as $row) {

        $numero = trim((string)$row['Rgmt']);

        if ($numero === '') {
            throw new Exception(
                "Une opération ne possède pas de numéro Rgmt."
            );
        }

        if ($rgmt === null) {
            $rgmt = $numero;
        } elseif ($rgmt !== $numero) {
            throw new Exception(
                "Les opérations temporaires possèdent plusieurs numéros Rgmt."
            );
        }

        if (trim((string)$row['NomUser']) !== $nomConnecte) {
            throw new Exception(
                "Le propriétaire des opérations ne correspond pas à l'utilisateur connecté."
            );
        }

        if (
            (int)$row['company_id'] !== $company_id ||
            (int)$row['user_id'] !== $user_id
        ) {
            throw new Exception(
                "Une opération ne correspond pas à l'entreprise ou à l'utilisateur connecté."
            );
        }
    }

    if (!ctype_digit($rgmt)) {
        throw new Exception(
            "Le numéro Rgmt doit être numérique."
        );
    }

    // ==================================================
    // 6. CALCULS DU BROUILLON
    // CONSERVER LES CALCULS EXISTANTS
    // ==================================================

    $sqlCalcul = "
        SELECT
            COUNT(*) AS Nombre,
            COUNT(DISTINCT Rgmt) AS NombreRgmt,

            AVG(Base) AS Bases,
            SUM(PoidsAir) AS Quantites,
            SUM(PoidsEau) AS TotalPoidsEau,
            SUM(Montant) AS Montants,

            AVG(Densite) AS Densite,
            AVG(Carat) AS Carat,

            MIN(Heure) AS Heure,
            MIN(Dates) AS Dates,
            MIN(Mouvement) AS Mouvement,
            MIN(compteClient) AS CompteClient,
            MIN(NomClient) AS ClientFournisseur,
            MIN(NomRepClient) AS RepClientFournisseur,
            MIN(NomUser) AS Agents,
            MIN(idClient) AS idClient,
            MIN(Telephone) AS Telephone

        FROM temptransactionor

        WHERE company_id = ?
          AND user_id = ?
          AND Rgmt = ?
    ";

    $stmtCalcul = mysqli_prepare($conn, $sqlCalcul);

    mysqli_stmt_bind_param(
        $stmtCalcul,
        "iis",
        $company_id,
        $user_id,
        $rgmt
    );

    mysqli_stmt_execute($stmtCalcul);

    $resultCalcul = mysqli_stmt_get_result($stmtCalcul);

    $calcul = mysqli_fetch_assoc($resultCalcul);

    mysqli_stmt_close($stmtCalcul);

    if (!$calcul || (int)$calcul['Nombre'] !== $nombre) {
        throw new Exception(
            "Erreur pendant le calcul des opérations de vente."
        );
    }

    if ((int)$calcul['NombreRgmt'] !== 1) {
        throw new Exception(
            "Les opérations ne possèdent pas un seul numéro Rgmt."
        );
    }

    // Valeurs du brouillon

    $date = (string)$calcul['Dates'];

    $nomClient = (string)$calcul['ClientFournisseur'];

    $nomRepClient = (string)$calcul['RepClientFournisseur'];

    $poids_air = (float)$calcul['Quantites'];

    // AVG(Base), comme dans l'ancien transfert
    $base = (float)$calcul['Bases'];

    $montant = (float)$calcul['Montants'];

    $nomUser = (string)$calcul['Agents'];

    $mouvement = (string)$calcul['Mouvement'];

    $compteClient = (string)$calcul['CompteClient'];

    $poids_eau = (float)$calcul['TotalPoidsEau'];

    $densite = (float)$calcul['Densite'];

    $carat = (float)$calcul['Carat'];

    $telephone = $calcul['Telephone'];

    $idClient = (int)$calcul['idClient'];

    $heure = (string)$calcul['Heure'];

    // ==================================================
    // 7. DÉTECTER UNE MODIFICATION
    // ==================================================

    $modification = $_SESSION['modification_vente_or'] ?? null;

    $estModification = false;

    if (is_array($modification)) {

        if (
            (string)($modification['rgmt'] ?? '') !== $rgmt ||
            (int)($modification['company_id'] ?? 0) !== $company_id ||
            (int)($modification['user_id'] ?? 0) !== $user_id
        ) {
            throw new Exception(
                "Les informations de modification ne correspondent pas à la vente."
            );
        }

        $estModification = true;
    }

    // ==================================================
    // 8. TRAITEMENT D'UNE MODIFICATION
    // ==================================================

    if ($estModification) {

        // Vérifier que l'ancienne vente appartient
        // bien à l'entreprise et à l'utilisateur.

        $sql = "
            SELECT Id
            FROM transaction_totale_or
            WHERE Rgmt = ?
              AND company_id = ?
              AND user_id = ?
              AND Transactions = 'VENTE OR'
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "sii",
            $rgmt,
            $company_id,
            $user_id
        );

        mysqli_stmt_execute($stmt);

        $resultAncien = mysqli_stmt_get_result($stmt);

        $ancienneVente = mysqli_fetch_assoc($resultAncien);

        mysqli_stmt_close($stmt);

        if (!$ancienneVente) {
            throw new Exception(
                "Ancienne vente introuvable ou utilisateur non autorisé."
            );
        }

        // Vérifier le brouillon existant.

        $sql = "
            SELECT Id
            FROM brouillon_vente_or
            WHERE Rgmt = ?
              AND company_id = ?
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $rgmt,
            $company_id
        );

        mysqli_stmt_execute($stmt);

        $resultAncien = mysqli_stmt_get_result($stmt);

        $ancienBrouillon = mysqli_fetch_assoc($resultAncien);

        mysqli_stmt_close($stmt);

        if (!$ancienBrouillon) {
            throw new Exception(
                "Ancien brouillon de vente introuvable."
            );
        }

        // Supprimer uniquement les anciens détails
        // de cette vente.

        $sql = "
            DELETE FROM transaction_totale_or
            WHERE Rgmt = ?
              AND company_id = ?
              AND user_id = ?
              AND Transactions = 'VENTE OR'
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "sii",
            $rgmt,
            $company_id,
            $user_id
        );

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

    } else {

        // ==================================================
        // 9. CONTRÔLER UN NOUVEAU RGMT
        // ==================================================

        $sql = "
            SELECT Id
            FROM transaction_totale_or
            WHERE Rgmt = ?
              AND company_id = ?
              AND Transactions = 'VENTE OR'
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $rgmt,
            $company_id
        );

        mysqli_stmt_execute($stmt);

        $resultControle = mysqli_stmt_get_result($stmt);

        $existe = mysqli_fetch_assoc($resultControle);

        mysqli_stmt_close($stmt);

        if ($existe) {
            throw new Exception(
                "Ce numéro Rgmt possède déjà une vente."
            );
        }

        $sql = "
            SELECT Id
            FROM brouillon_vente_or
            WHERE Rgmt = ?
              AND company_id = ?
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $rgmt,
            $company_id
        );

        mysqli_stmt_execute($stmt);

        $resultControle = mysqli_stmt_get_result($stmt);

        $existe = mysqli_fetch_assoc($resultControle);

        mysqli_stmt_close($stmt);

        if ($existe) {
            throw new Exception(
                "Ce numéro Rgmt possède déjà un brouillon."
            );
        }
    }

    // ==================================================
    // 10. INSÉRER LES DÉTAILS DE LA VENTE
    // ==================================================

    $sqlInsert = "
        INSERT INTO transaction_totale_or
        (
            temptransactionor_id,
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
            Mouvement,
            compteClient,
            NomClient,
            NomRepClient,
            NomUser,
            idClient,
            Telephone,
            Transactions
        )

        VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?, ?, ?, 'VENTE OR'
        )
    ";

    $stmtInsert = mysqli_prepare($conn, $sqlInsert);

    $insertCount = 0;

    foreach ($operations as $row) {

        $temp_id = (int)$row['Id'];

        $b = (float)$row['Base'];
        $pa = (float)$row['PoidsAir'];
        $pe = (float)$row['PoidsEau'];
        $d = (float)$row['Densite'];
        $c = (float)$row['Carat'];
        $pu = (float)$row['PrixUnitaire'];
        $m = (float)$row['Montant'];

        $r = (string)$row['Rgmt'];
        $dt = (string)$row['Dates'];
        $mv = (string)$row['Mouvement'];
        $cc = (string)$row['compteClient'];
        $nc = (string)$row['NomClient'];
        $nrc = (string)$row['NomRepClient'];
        $nu = (string)$row['NomUser'];

        $ic = (int)$row['idClient'];

        $tel = $row['Telephone'];

        mysqli_stmt_bind_param(
            $stmtInsert,
            "iiidddddddsssssssis",
            $temp_id,
            $company_id,
            $user_id,
            $b,
            $pa,
            $pe,
            $d,
            $c,
            $pu,
            $m,
            $r,
            $dt,
            $mv,
            $cc,
            $nc,
            $nrc,
            $nu,
            $ic,
            $tel
        );

        mysqli_stmt_execute($stmtInsert);

        $insertCount++;
    }

    mysqli_stmt_close($stmtInsert);

    if ($insertCount !== $nombre) {
        throw new Exception(
            "Le nombre d'opérations transférées est incorrect."
        );
    }

    // ==================================================
    // 11. CRÉER OU METTRE À JOUR LE BROUILLON
    // ==================================================

    if ($estModification) {

        // Mise à jour du brouillon existant.
        // Son Id et son Rgmt sont conservés.

        $sqlBrouillon = "
            UPDATE brouillon_vente_or
            SET
                Dates = ?,
                ClientFournisseur = ?,
                RepClientFournisseur = ?,
                Quantites = ?,
                Bases = ?,
                Montants = ?,
                Agents = ?,
                Mouvements = ?,
                CompteClient = ?,
                PoidsEau = ?,
                Densite = ?,
                Carat = ?,
                Telephone = ?,
                idClient = ?,
                Heure = ?

            WHERE Rgmt = ?
              AND company_id = ?
        ";

        $stmtBrouillon = mysqli_prepare(
            $conn,
            $sqlBrouillon
        );

        mysqli_stmt_bind_param(
            $stmtBrouillon,
            "sssdddsssdddsissi",
            $date,
            $nomClient,
            $nomRepClient,
            $poids_air,
            $base,
            $montant,
            $nomUser,
            $mouvement,
            $compteClient,
            $poids_eau,
            $densite,
            $carat,
            $telephone,
            $idClient,
            $heure,
            $rgmt,
            $company_id
        );

    } else {

        // Création d'un nouveau brouillon.

        $sqlBrouillon = "
            INSERT INTO brouillon_vente_or
            (
                company_id,
                Dates,
                ClientFournisseur,
                RepClientFournisseur,
                Quantites,
                Bases,
                Montants,
                Agents,
                Mouvements,
                CompteClient,
                Rgmt,
                PoidsEau,
                Densite,
                Carat,
                Telephone,
                idClient,
                Heure
            )

            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmtBrouillon = mysqli_prepare(
            $conn,
            $sqlBrouillon
        );

        mysqli_stmt_bind_param(
            $stmtBrouillon,
            "isssdddssssdddsis",
            $company_id,
            $date,
            $nomClient,
            $nomRepClient,
            $poids_air,
            $base,
            $montant,
            $nomUser,
            $mouvement,
            $compteClient,
            $rgmt,
            $poids_eau,
            $densite,
            $carat,
            $telephone,
            $idClient,
            $heure
        );
    }

    mysqli_stmt_execute($stmtBrouillon);

    mysqli_stmt_close($stmtBrouillon);

    // ==================================================
    // 12. ENREGISTRER LE RGMT DANS REGIMENTS
    // ==================================================

    $numeroRegiment = (int)$rgmt;

    $sql = "
        SELECT Id
        FROM regiments
        WHERE Numero = ?
          AND company_id = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $numeroRegiment,
        $company_id
    );

    mysqli_stmt_execute($stmt);

    $resultRegiment = mysqli_stmt_get_result($stmt);

    $regimentExiste = mysqli_fetch_assoc($resultRegiment);

    mysqli_stmt_close($stmt);

    if (!$regimentExiste) {

        $stmt = mysqli_prepare(
            $conn,
            "
                INSERT INTO regiments
                (Numero, company_id)
                VALUES (?, ?)
            "
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $numeroRegiment,
            $company_id
        );

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);
    }

    // ==================================================
    // 13. SUPPRIMER LES OPÉRATIONS TEMPORAIRES TRANSFÉRÉES
    // ==================================================

    $sql = "
        DELETE FROM temptransactionor
        WHERE company_id = ?
          AND user_id = ?
          AND Rgmt = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iis",
        $company_id,
        $user_id,
        $rgmt
    );

    mysqli_stmt_execute($stmt);

    $deleteCount = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($deleteCount !== $nombre) {
        throw new Exception(
            "Le nombre d'opérations temporaires supprimées est incorrect."
        );
    }

    // ==================================================
    // 14. VALIDER TOUTES LES OPÉRATIONS
    // ==================================================

    mysqli_commit($conn);

$transactionDemarree = false;

// ------------------------------------------
// CALCULER LE PROCHAIN RGMT DE L'ENTREPRISE
// ------------------------------------------

$prochainNumero = (int) dernier_numero_regiment(
    $conn,
    $company_id
);

$prochainRgmt = str_pad(
    (string)$prochainNumero,
    4,
    "0",
    STR_PAD_LEFT
);

if ($estModification) {
    unset($_SESSION['modification_vente_or']);
}

   echo json_encode([
    'success' => true,

    'message' => $estModification
        ? 'Modification de la vente effectuée avec succès.'
        : 'Vente enregistrée avec succès.',

    'mode' => $estModification
        ? 'modification'
        : 'nouvelle',

    'rgmt' => $rgmt,

    'prochain_rgmt' => $prochainRgmt,

    'insertCount' => $insertCount
]);

} catch (Throwable $e) {

    // ==================================================
    // 15. ANNULER EN CAS D'ERREUR
    // ==================================================

    if ($transactionDemarree) {
        mysqli_rollback($conn);
    }

    http_response_code(500);

    error_log(
        "transfert_vente_or_complet.php : " .
        $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

} finally {

    // ==================================================
    // 16. LIBÉRER LE VERROU
    // ==================================================

    if ($lockObtenu) {

        try {

            $stmtRelease = mysqli_prepare(
                $conn,
                "SELECT RELEASE_LOCK(?)"
            );

            mysqli_stmt_bind_param(
                $stmtRelease,
                "s",
                $lockName
            );

            mysqli_stmt_execute($stmtRelease);

            mysqli_stmt_close($stmtRelease);

        } catch (Throwable $e) {

            error_log(
                "Erreur libération verrou vente : " .
                $e->getMessage()
            );
        }
    }
}

exit;
