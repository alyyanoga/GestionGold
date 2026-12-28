
<?php

include("../functions/functions.php");

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transactionStarted = false;

// --------------------------------------------------
// FONCTION : CONVERSION DES NOMBRES FRANCAIS
// --------------------------------------------------

function convertirNombre($valeur, $nomChamp)
{
    $valeur = trim((string)$valeur);

    // Supprimer les espaces classiques et insécables
    $valeur = str_replace(
        [" ", "\xc2\xa0", "\xe2\x80\xaf"],
        "",
        $valeur
    );

    // Convertir la virgule décimale en point
    $valeur = str_replace(",", ".", $valeur);

    if ($valeur === "" || !is_numeric($valeur)) {
        throw new Exception(
            "La valeur du champ " . $nomChamp . " est invalide."
        );
    }

    return (float)$valeur;
}

// --------------------------------------------------
// FONCTION : VERIFICATION DES VALEURS
// --------------------------------------------------

function verifierValeur($valeurReçue, $valeurAttendue, $champ, $tolerance = 0.02)
{
    if (abs($valeurReçue - $valeurAttendue) > $tolerance) {
        throw new Exception(
            "La valeur du champ " . $champ .
            " ne correspond pas aux opérations temporaires. " .
            "Actualise les totaux avant de valider."
        );
    }
}

try {

    // --------------------------------------------------
    // 1. IDENTIFICATION
    // --------------------------------------------------

    $company_id = (int) company_id_actuelle();
    $user_id = (int) ($_SESSION['Id'] ?? 0);

    $nomUser = trim(
        ($_SESSION['Prenom'] ?? '') . ' ' .
        ($_SESSION['Nom'] ?? '')
    );

    if ($company_id <= 0 || $user_id <= 0 || $nomUser === '') {
        throw new Exception(
            "Session entreprise ou utilisateur invalide."
        );
    }

    // --------------------------------------------------
    // 2. RECUPERATION DES SIX VALEURS ENVOYEES
    // --------------------------------------------------

    $baseReçue = convertirNombre(
        $_POST['base_montant'] ?? '',
        'base_montant'
    );

    $poidsAirReçu = convertirNombre(
        $_POST['poids_air_montant'] ?? '',
        'poids_air_montant'
    );

    $poidsEauReçu = convertirNombre(
        $_POST['poids_eau_montant'] ?? '',
        'poids_eau_montant'
    );

    $densiteReçue = convertirNombre(
        $_POST['densite_montant'] ?? '',
        'densite_montant'
    );

    $caratReçu = convertirNombre(
        $_POST['carat_montant'] ?? '',
        'carat_montant'
    );

    $montantReçu = convertirNombre(
        $_POST['somme_montant'] ?? '',
        'somme_montant'
    );

    // --------------------------------------------------
    // 3. DEMARRER LA TRANSACTION
    // --------------------------------------------------

    mysqli_begin_transaction($conn);
    $transactionStarted = true;

    // --------------------------------------------------
    // 4. VERROUILLER LES OPERATIONS TEMPORAIRES
    // --------------------------------------------------

    $sqlLock = "
        SELECT Id, Rgmt
        FROM temptransactionor
        WHERE company_id = ?
        AND user_id = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $sqlLock);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $resultLock = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($resultLock) === 0) {
        throw new Exception(
            "Aucune opération temporaire trouvée pour cet utilisateur."
        );
    }

    mysqli_stmt_close($stmt);

    // --------------------------------------------------
    // 5. CALCULER LES TOTAUX DEPUIS LA BASE
    // --------------------------------------------------

    $sqlTotal = "
        SELECT
            COUNT(*) AS Nombre,
            COUNT(DISTINCT Rgmt) AS NombreRgmt,

            AVG(Base) AS Base,
            SUM(PoidsAir) AS PoidsAir,
            SUM(PoidsEau) AS PoidsEau,
            SUM(Montant) AS Montant,

            COALESCE(
                MIN(NULLIF(Heure, '')),
                CURTIME()
            ) AS Heure,

            MIN(Rgmt) AS Rgmt,
            MIN(Dates) AS Dates,
            MIN(Mouvement) AS Mouvement,
            MIN(compteClient) AS compteClient,
            MIN(NomClient) AS NomClient,
            MIN(NomRepClient) AS NomRepClient,
            MIN(NomUser) AS NomUser,
            MIN(idClient) AS idClient,
            MIN(Telephone) AS Telephone

        FROM temptransactionor

        WHERE company_id = ?
        AND user_id = ?
    ";

    $stmtTotal = mysqli_prepare($conn, $sqlTotal);

    mysqli_stmt_bind_param(
        $stmtTotal,
        "ii",
        $company_id,
        $user_id
    );

    mysqli_stmt_execute($stmtTotal);

    $resultTotal = mysqli_stmt_get_result($stmtTotal);

    $row = mysqli_fetch_assoc($resultTotal);

    mysqli_stmt_close($stmtTotal);

    if (
        !$row ||
        (int)$row['Nombre'] <= 0 ||
        $row['PoidsAir'] === null
    ) {
        throw new Exception(
            "Aucune donnée temporaire exploitable."
        );
    }

    if ((int)$row['NombreRgmt'] !== 1) {
        throw new Exception(
            "Les opérations temporaires ne possèdent pas toutes le même Rgmt."
        );
    }

    // --------------------------------------------------
    // 6. RECALCULER LES SIX VALEURS COMME LE JAVASCRIPT
    // --------------------------------------------------

    $baseAttendue = round((float)$row['Base'], 2);

    $poidsAirAttendu = round((float)$row['PoidsAir'], 2);

    $poidsEauAttendu = round((float)$row['PoidsEau'], 2);

    // Le JavaScript affiche le montant sans décimales
    $montantAttendu = round((float)$row['Montant'], 0);

    if ($poidsEauAttendu <= 0) {
        throw new Exception(
            "Le poids eau total doit être supérieur à zéro."
        );
    }

    // Densité calculée à partir des poids affichés
    $densiteAttendue = floor(
        ($poidsAirAttendu / $poidsEauAttendu) * 100
    ) / 100;

    // --------------------------------------------------
    // 7. RECHERCHER LE CARAT DANS LE BAREME
    // --------------------------------------------------

    $sqlCarat = "
        SELECT Carat
        FROM bareme
        WHERE ? BETWEEN Densite_min AND Densite_max
        LIMIT 1
    ";

    $stmtCarat = mysqli_prepare($conn, $sqlCarat);

    mysqli_stmt_bind_param(
        $stmtCarat,
        "d",
        $densiteAttendue
    );

    mysqli_stmt_execute($stmtCarat);

    $resultCarat = mysqli_stmt_get_result($stmtCarat);

    $rowCarat = mysqli_fetch_assoc($resultCarat);

    mysqli_stmt_close($stmtCarat);

    if (!$rowCarat) {
        throw new Exception(
            "Aucun carat correspondant à la densité globale " .
            number_format($densiteAttendue, 2, '.', '') .
            " dans le barème."
        );
    }

    $caratAttendu = (float)$rowCarat['Carat'];

    // --------------------------------------------------
    // 8. VERIFIER LES SIX VALEURS ENVOYEES
    // --------------------------------------------------

    verifierValeur(
        $baseReçue,
        $baseAttendue,
        'Base'
    );

    verifierValeur(
        $poidsAirReçu,
        $poidsAirAttendu,
        'Poids air'
    );

    verifierValeur(
        $poidsEauReçu,
        $poidsEauAttendu,
        'Poids eau'
    );

    verifierValeur(
        $densiteReçue,
        $densiteAttendue,
        'Densité',
        0.001
    );

    verifierValeur(
        $caratReçu,
        $caratAttendu,
        'Carat',
        0.01
    );

    verifierValeur(
        $montantReçu,
        $montantAttendu,
        'Montant',
        0.51
    );

    // Les valeurs enregistrées sont celles recalculées
    // et validées côté serveur.

    $base = $baseAttendue;
    $poids_air = $poidsAirAttendu;
    $poids_eau = $poidsEauAttendu;
    $densite = $densiteAttendue;
    $carat = $caratAttendu;
    $montant = $montantAttendu;

    // --------------------------------------------------
    // 9. RECUPERER LES AUTRES DONNEES
    // --------------------------------------------------

    $rgmt         = trim((string)$row['Rgmt']);
    $date         = $row['Dates'];
    $mouvement    = $row['Mouvement'];
    $compteClient = $row['compteClient'];
    $nomClient    = $row['NomClient'];
    $nomRepClient = $row['NomRepClient'];
    $idClient     = $row['idClient'];
    $telephone    = $row['Telephone'];

    $heure = $row['Heure'];

    if ($rgmt === '') {
        throw new Exception(
            "Règlement temporaire invalide."
        );
    }

    if ($heure === null || trim((string)$heure) === '') {
        $heure = date('H:i:s');
    }

    // --------------------------------------------------
    // 10. DETERMINER SI C'EST UNE MODIFICATION
    // --------------------------------------------------

    $modification = false;

    error_log("========== CONTROLE MODIFICATION ACHAT ==========");

error_log("Company session : " . ($infoModification['company_id'] ?? 'ABSENT'));
error_log("Company actuelle : " . $company_id);

error_log("User session : " . ($infoModification['user_id'] ?? 'ABSENT'));
error_log("User actuel : " . $user_id);

error_log("Rgmt session : " . ($infoModification['rgmt'] ?? 'ABSENT'));
error_log("Rgmt temporaire : " . $rgmt);

error_log("================================================");

    if (isset($_SESSION['modification_achat_vente'])) {

        $infoModification = $_SESSION['modification_achat_vente'];

        if (
            (int)($infoModification['company_id'] ?? 0) !== $company_id ||
            (int)($infoModification['user_id'] ?? 0) !== $user_id ||
            trim((string)($infoModification['rgmt'] ?? '')) !== $rgmt
        ) {
            throw new Exception(
                "Les informations de modification ne correspondent pas aux opérations temporaires."
            );
        }

        $modification = true;
    }

    // --------------------------------------------------
    // 11. SI MODIFICATION : VERROUILLER LES ANCIENNES DONNEES
    // --------------------------------------------------

    if ($modification) {

        $sqlLockOld = "
            SELECT Id
            FROM transaction_totale_or
            WHERE Rgmt = ?
            AND company_id = ?
            AND user_id = ?
            FOR UPDATE
        ";

        $stmt = mysqli_prepare($conn, $sqlLockOld);

        mysqli_stmt_bind_param(
            $stmt,
            "sii",
            $rgmt,
            $company_id,
            $user_id
        );

        mysqli_stmt_execute($stmt);

        $resultOld = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($resultOld) === 0) {
            throw new Exception(
                "Anciennes opérations introuvables pour le remplacement."
            );
        }

        mysqli_stmt_close($stmt);

        // Verrouiller le brouillon existant

        $sqlLockDraft = "
            SELECT Id
            FROM brouillon_vente_or
            WHERE Rgmt = ?
            AND company_id = ?
            FOR UPDATE
        ";

        $stmt = mysqli_prepare($conn, $sqlLockDraft);

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $rgmt,
            $company_id
        );

        mysqli_stmt_execute($stmt);

        $resultDraft = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($resultDraft) === 0) {
            throw new Exception(
                "Ancien brouillon introuvable."
            );
        }

        mysqli_stmt_close($stmt);

        // Supprimer les anciennes opérations définitives

        $sqlDeleteOld = "
            DELETE FROM transaction_totale_or
            WHERE Rgmt = ?
            AND company_id = ?
            AND user_id = ?
        ";

        $stmt = mysqli_prepare($conn, $sqlDeleteOld);

        mysqli_stmt_bind_param(
            $stmt,
            "sii",
            $rgmt,
            $company_id,
            $user_id
        );

        mysqli_stmt_execute($stmt);

        $nombreAnciennesOperations =
            mysqli_stmt_affected_rows($stmt);

        mysqli_stmt_close($stmt);

        if ($nombreAnciennesOperations <= 0) {
            throw new Exception(
                "Impossible de supprimer les anciennes opérations."
            );
        }

        // Supprimer l'ancien brouillon

        $sqlDeleteDraft = "
            DELETE FROM brouillon_vente_or
            WHERE Rgmt = ?
            AND company_id = ?
        ";

        $stmt = mysqli_prepare($conn, $sqlDeleteDraft);

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $rgmt,
            $company_id
        );

        mysqli_stmt_execute($stmt);

        $nombreBrouillonsSupprimes =
            mysqli_stmt_affected_rows($stmt);

        mysqli_stmt_close($stmt);

        if ($nombreBrouillonsSupprimes <= 0) {
            throw new Exception(
                "Impossible de remplacer l'ancien brouillon."
            );
        }

    } else {

        // --------------------------------------------------
        // 12. NOUVEL ACHAT : EVITER UN DOUBLON
        // --------------------------------------------------

        $sqlCheck = "
            SELECT Id
            FROM transaction_totale_or
            WHERE Rgmt = ?
            AND company_id = ?
            AND user_id = ?

            UNION ALL

            SELECT Id
            FROM brouillon_vente_or
            WHERE Rgmt = ?
            AND company_id = ?

            LIMIT 1
        ";

        $stmt = mysqli_prepare($conn, $sqlCheck);

        mysqli_stmt_bind_param(
            $stmt,
            "siisi",
            $rgmt,
            $company_id,
            $user_id,
            $rgmt,
            $company_id
        );

        mysqli_stmt_execute($stmt);

        $resultCheck = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($resultCheck) > 0) {
            throw new Exception(
                "Ce Rgmt existe déjà. Utilise le bouton Modifier pour modifier cette opération."
            );
        }

        mysqli_stmt_close($stmt);
    }

    // --------------------------------------------------
    // 13. TRANSFERER LES DETAILS
    // --------------------------------------------------

    $sqlInsertDetails = "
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
            t.Id,
            t.company_id,
            t.user_id,
            t.Base,
            t.PoidsAir,
            t.PoidsEau,
            t.Densite,
            t.Carat,
            t.PrixUnitaire,
            t.Montant,
            t.Rgmt,
            t.Dates,
            COALESCE(t.Heure, CURTIME()),
            t.Mouvement,
            t.compteClient,
            t.NomClient,
            t.NomRepClient,
            t.NomUser,
            t.idClient,
            t.Telephone,
            'DEPOT OR'

        FROM temptransactionor t

        WHERE t.company_id = ?
        AND t.user_id = ?
        AND t.Rgmt = ?
    ";

    $stmt = mysqli_prepare($conn, $sqlInsertDetails);

    mysqli_stmt_bind_param(
        $stmt,
        "iis",
        $company_id,
        $user_id,
        $rgmt
    );

    mysqli_stmt_execute($stmt);

    $nombreDetailsTransferes =
        mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($nombreDetailsTransferes !== (int)$row['Nombre']) {
        throw new Exception(
            "Le nombre de lignes transférées ne correspond pas aux opérations temporaires."
        );
    }

    // --------------------------------------------------
    // 14. CREER LE BROUILLON AVEC LES SIX VALEURS
    // --------------------------------------------------

    $sqlInsertDraft = "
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

    $stmt = mysqli_prepare($conn, $sqlInsertDraft);

    mysqli_stmt_bind_param(
        $stmt,
        "isssdddssissddsis",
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

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    // --------------------------------------------------
    // 15. SUPPRIMER LES OPERATIONS TEMPORAIRES
    // --------------------------------------------------

    $sqlDeleteTemp = "
        DELETE FROM temptransactionor
        WHERE company_id = ?
        AND user_id = ?
        AND Rgmt = ?
    ";

    $stmt = mysqli_prepare($conn, $sqlDeleteTemp);

    mysqli_stmt_bind_param(
        $stmt,
        "iis",
        $company_id,
        $user_id,
        $rgmt
    );

    mysqli_stmt_execute($stmt);

    $nombreTempSupprimes =
        mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($nombreTempSupprimes !== (int)$row['Nombre']) {
        throw new Exception(
            "La suppression des opérations temporaires est incomplète."
        );
    }

    // --------------------------------------------------
    // 16. VALIDER TOUTES LES OPERATIONS
    // --------------------------------------------------

    mysqli_commit($conn);

    $transactionStarted = false;

    if ($modification) {
        unset($_SESSION['modification_vente_or']);
    }

    // --------------------------------------------------
    // 17. REPONSE JSON
    // --------------------------------------------------

    echo json_encode([
        'success' => true,
        'message' => $modification
            ? 'Modification enregistrée avec succès.'
            : 'Nouvel achat enregistré avec succès.',

        'mode' => $modification ? 'modification' : 'nouveau',

        'rgmt' => $rgmt,
        'heure' => $heure,
        'nombre_operations' => $nombreDetailsTransferes,

        // Valeurs globales enregistrées
        'base_montant' => $base,
        'poids_air_montant' => $poids_air,
        'poids_eau_montant' => $poids_eau,
        'densite_montant' => $densite,
        'carat_montant' => $carat,
        'somme_montant' => $montant
    ]);

    exit;

} catch (Throwable $e) {

    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    error_log(
        "Erreur transfert vente or : " . $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

    exit;
}
