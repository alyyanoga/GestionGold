<?php
require_once __DIR__ . '/../includes/session_check.php';

    include "../includes/header.php";
    include(__DIR__ . "/../functions/functions.php");
    include "../includes/aside.php";

    /*---INITIALISATION----*/
    $Regiment= dernier_numero_regiment($conn);
    $message  ="";
    date_default_timezone_set('Africa/Bamako');
    $heure = date('H:i:s');
	$date = date('d/m/Y');




    /* Charger uniquement les clients de l'entreprise connectée */

$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Erreur : entreprise non identifiée.");
}

$sql = "SELECT * FROM clients WHERE company_id = ? ORDER BY Id DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

      /* CHARGEMENT DES DONNEES DE LA TABLE MOUVEMENT_TOTALES */

    $client_data = null;
    $result2 = null;
    $SansCaisse = isset($_POST['checkbox']);

if (isset($_GET['txtIdClient']) && !empty($_GET['txtIdClient'])) {

    $Id_client = (int) $_GET['txtIdClient'];
    $company_id = (int)($_SESSION['company_id'] ?? 0);

    if ($company_id <= 0) {
        die("Erreur : entreprise non identifiée.");
    }

    /* RECUPERATION DES DONNEES CLIENT */

    $sqlClient = "SELECT * FROM clients
                  WHERE Id = ?
                  AND company_id = ?";

    $stmtClient = mysqli_prepare($conn, $sqlClient);
    mysqli_stmt_bind_param($stmtClient, "ii", $Id_client, $company_id);
    mysqli_stmt_execute($stmtClient);

    $resClient = mysqli_stmt_get_result($stmtClient);
    $client_data = mysqli_fetch_assoc($resClient);

    /* VERIFIER QUE LE CLIENT APPARTIENT A L'ENTREPRISE */

    if (!$client_data) {
        die("Client introuvable ou non autorisé.");
    }

    /* CHARGEMENT DES OPERATIONS DU CLIENT */

    $sql2 = "SELECT * FROM mouvement_totales
             WHERE Id_client = ?
             AND company_id = ?
             ORDER BY Id DESC";

    $stmt2 = mysqli_prepare($conn, $sql2);
    mysqli_stmt_bind_param($stmt2, "ii", $Id_client, $company_id);
    mysqli_stmt_execute($stmt2);

    $result2 = mysqli_stmt_get_result($stmt2);

    /* RECUPERATION DU SOLDE DE LA CAISSE */

    $sqlCaisse = "SELECT * FROM caisse
                  WHERE company_id = ?";

    $stmtCaisse = mysqli_prepare($conn, $sqlCaisse);
    mysqli_stmt_bind_param($stmtCaisse, "i", $company_id);
    mysqli_stmt_execute($stmtCaisse);

    $resCaisse = mysqli_stmt_get_result($stmtCaisse);
    $caisse_data = mysqli_fetch_assoc($resCaisse);
}

    
/* =====================================================
   TRAITEMENT SECURISE DU RETRAIT
===================================================== */

if (isset($_POST['btn_valider_retrait'])) {

    date_default_timezone_set('Africa/Bamako');

    $Date = trim($_POST['txtDate'] ?? date('d/m/Y'));
    $Id_client = (int)($_POST['txtIdClient'] ?? 0);
    $Regiment = (int)($_POST['txtRegiment'] ?? 0);
    $R_client = trim($_POST['txtRepClient'] ?? '');

    $montantBrut = preg_replace(
        '/\s+/',
        '',
        $_POST['txtMontant'] ?? '0'
    );

    $Montant_retrait = (int)$montantBrut;

    $Montant_depot = 0;
    $Prix = 0;
    $Quantite = 0;

    $Nature = "RETRAIT ARGENT";
    $Transactions = "RETRAIT ARGENT";

    $Utilisateur = trim(
        ($_SESSION['Prenom'] ?? '') . ' ' .
        ($_SESSION['Nom'] ?? '')
    );

    $Nom_R_client = $R_client;
    $SansCaisse = isset($_POST['checkbox']);

    if (
        $Id_client <= 0 ||
        $Regiment <= 0 ||
        $Montant_retrait <= 0 ||
        $R_client === '' ||
        $Utilisateur === ''
    ) {

        $message = "Veuillez sélectionner un client et remplir correctement les champs.";

    } else {

        $transactionActive = false;

        try {

            /* =========================================
               1. DEMARRER LA TRANSACTION
            ========================================= */

            if (!mysqli_begin_transaction($conn)) {
                throw new Exception("Impossible de démarrer la transaction.");
            }

            $transactionActive = true;

            /* =========================================
               2. VERROUILLER LE CLIENT
            ========================================= */

            $sqlClient = "
                SELECT Numero, Prenom, Nom, Telephone, Solde
                FROM clients
                WHERE Id = ?
                AND company_id = ?
                LIMIT 1
                FOR UPDATE
            ";

            $stmt = mysqli_prepare($conn, $sqlClient);

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $Id_client,
                $company_id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_bind_result(
                $stmt,
                $Compte,
                $PrenomClient,
                $NomClient,
                $TelephoneClient,
                $Ancien_solde
            );

            $clientExiste = mysqli_stmt_fetch($stmt);

            mysqli_stmt_close($stmt);

            if (!$clientExiste) {
                throw new Exception("Client introuvable dans cette entreprise.");
            }

            $Compte = (int)$Compte;

            $Client = trim(
                $PrenomClient . ' ' . $NomClient . ' ' . $TelephoneClient
            );

            $Ancien_solde = (float)$Ancien_solde;

            /* =========================================
               3. VERIFIER LE SOLDE DU CLIENT
            ========================================= */

           

            $nouveau_solde = $Ancien_solde - $Montant_retrait;

            /* =========================================
               4. VERIFIER LE REGIMENT
            ========================================= */

            $sqlRegiment = "
                SELECT Numero
                FROM regiments
                WHERE Numero = ?
                AND company_id = ?
                LIMIT 1
            ";

            $stmt = mysqli_prepare($conn, $sqlRegiment);

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $Regiment,
                $company_id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_store_result($stmt);

            $regimentExiste = mysqli_stmt_num_rows($stmt) > 0;

            mysqli_stmt_close($stmt);

            if (!$regimentExiste) {
                throw new Exception("Numéro de régiment invalide.");
            }

            /* =========================================
               5. VERROUILLER LA CAISSE SI NECESSAIRE
            ========================================= */

            $nouveau_solde_caisse = 0;

            if (!$SansCaisse) {

                $sqlCaisse = "
                    SELECT Id, Solde
                    FROM caisse
                    WHERE company_id = ?
                    LIMIT 1
                    FOR UPDATE
                ";

                $stmt = mysqli_prepare($conn, $sqlCaisse);

                if (!$stmt) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $company_id
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }

                mysqli_stmt_bind_result(
                    $stmt,
                    $IdCaisse,
                    $Ancien_solde_caisse
                );

                $caisseExiste = mysqli_stmt_fetch($stmt);

                mysqli_stmt_close($stmt);

                if (!$caisseExiste) {
                    throw new Exception("Aucune caisse trouvée pour cette entreprise.");
                }

                $Ancien_solde_caisse = (float)$Ancien_solde_caisse;

               

                $nouveau_solde_caisse =
                    $Ancien_solde_caisse - $Montant_retrait;
            }

            /* =========================================
               6. ENREGISTRER LE MOUVEMENT CLIENT
            ========================================= */

            $R_client_mouvement = "RETRAIT / " . $R_client;
            $Heure = date('H:i:s');

            $sqlRetrait = "
                INSERT INTO mouvement_totales (
                    Date,
                    Compte,
                    Client,
                    R_client,
                    Prix,
                    Quantite,
                    Montant_depot,
                    Montant_retrait,
                    Solde,
                    Transactions,
                    Regiment,
                    Id_client,
                    Utilisateur,
                    Nature,
                    Heure,
                    Nom_R_client,
                    company_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = mysqli_prepare($conn, $sqlRetrait);

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "sissdddddsiissssi",
                $Date,
                $Compte,
                $Client,
                $R_client_mouvement,
                $Prix,
                $Quantite,
                $Montant_depot,
                $Montant_retrait,
                $nouveau_solde,
                $Transactions,
                $Regiment,
                $Id_client,
                $Utilisateur,
                $Nature,
                $Heure,
                $Nom_R_client,
                $company_id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            $idRetrait = mysqli_insert_id($conn);

            mysqli_stmt_close($stmt);

            if ($idRetrait <= 0) {
                throw new Exception("Impossible de récupérer la facture du retrait.");
            }

            /* =========================================
               7. METTRE A JOUR LE SOLDE CLIENT
            ========================================= */

            $sqlUpdateClient = "
                UPDATE clients
                SET Solde = ?
                WHERE Id = ?
                AND company_id = ?
            ";

            $stmt = mysqli_prepare($conn, $sqlUpdateClient);

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "dii",
                $nouveau_solde,
                $Id_client,
                $company_id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);

            /* =========================================
               8. METTRE A JOUR LA CAISSE
                  ET ENREGISTRER SON MOUVEMENT
            ========================================= */

            if (!$SansCaisse) {

                $sqlUpdateCaisse = "
                    UPDATE caisse
                    SET Solde = ?
                    WHERE Id = ?
                    AND company_id = ?
                ";

                $stmt = mysqli_prepare($conn, $sqlUpdateCaisse);

                if (!$stmt) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_bind_param(
                    $stmt,
                    "dii",
                    $nouveau_solde_caisse,
                    $IdCaisse,
                    $company_id
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }

                mysqli_stmt_close($stmt);

                $Debit = 0;
                $Credit = $Montant_retrait;
                $ClientCaisse = "RETRAIT / " . $Client;
                $TransactionCaisse = $Nature;

                $sqlMouvementCaisse = "
                    INSERT INTO mouvement_caisse (
                        Date,
                        Client,
                        Debit,
                        Credit,
                        Solde,
                        Transaction,
                        Utilisateur,
                        company_id
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ";

                $stmt = mysqli_prepare($conn, $sqlMouvementCaisse);

                if (!$stmt) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssdddssi",
                    $Date,
                    $ClientCaisse,
                    $Debit,
                    $Credit,
                    $nouveau_solde_caisse,
                    $TransactionCaisse,
                    $Utilisateur,
                    $company_id
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }

                mysqli_stmt_close($stmt);
            }

            /* =========================================
               9. VALIDER LA TRANSACTION
            ========================================= */

            if (!mysqli_commit($conn)) {
                throw new Exception("Impossible de valider la transaction.");
            }

            $transactionActive = false;

            /* =========================================
               10. OUVRIR LA FACTURE
            ========================================= */

            echo "
                <script>
                    window.open(
                        '../pdf/facture_retrait.php?Id=" . (int)$idRetrait . "',
                        '_blank'
                    );

                    window.location.href = '_retrait.php';
                </script>
            ";

            exit;

        } catch (Throwable $e) {

            if ($transactionActive) {
                mysqli_rollback($conn);
            }

            error_log("Erreur retrait atomique : " . $e->getMessage());

            $message = "Le retrait n'a pas été enregistré : " .
                       $e->getMessage();
        }
    }
}

//AFFICHER LES OPERATIONS A INTERVALLE DATE

  if (isset($_POST['btn_afficher'])) {

    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin   = $_POST['date_fin'] ?? '';
    $id_client  = $_POST['txtIdClient'] ?? '';
    $nom_client = $_POST['txtNomComplet'] ?? '';
    $compte_client = $_POST['txtCompte'] ?? '';

    if (empty($id_client)) {
        die("Erreur : aucun client sélectionné.");
    }

    $sql3 = "SELECT *
             FROM mouvement_totales
             WHERE Id_client = '$id_client'
             AND STR_TO_DATE(Date, '%d/%m/%Y')
                 BETWEEN STR_TO_DATE('$date_debut', '%Y-%m-%d')
                 AND STR_TO_DATE('$date_fin', '%Y-%m-%d')
             ORDER BY Id DESC";
    ?>

    <script>
    window.open(
        '../pdf/facture_client.php?date_debut=<?= urlencode($date_debut) ?>&date_fin=<?= urlencode($date_fin) ?>&id_client=<?= urlencode($id_client) ?>&nom_client=<?= urlencode($nom_client) ?>&compte_client=<?= urlencode($compte_client) ?>',
        '_blank'
    );
    </script>

    <?php

} else {

    $sql3 = "SELECT *
             FROM mouvement_totales
             ORDER BY Id DESC";
}

$result3 = mysqli_query($conn, $sql3);



?>
    
    <body>
        <?php
    // ==================================================
    // NAVIGATION
    // ==================================================

    $page = "_retrait";
    include "../includes/nav_gestion_clients.php";
    ?>

    <!-- ==================================================
         CONTENU PRINCIPAL
    =================================================== -->

    <div class="container-depot">

        <!-- ==============================================
             1. FORMULAIRE DE RETRAIT
        =============================================== -->

        <div class="content-form">

            <div class="btn-choisir">
                <button
                    type="button"
                    class="btn_choisir"
                    onclick="ouvrirModal()"
                >
                    Choisir client
                </button>
            </div>

            <div class="input-field-depot">

            <?php if (!empty($message)) { ?>
                <div class="message-erreur">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php } ?>

                <form
                    action="#"
                    method="post"
                    id="form-client"
                    autocomplete="off"
                >

                    <!-- INFORMATIONS GENERALES -->

                    <div class="groupe-field">

                        <input
                            type="hidden"
                            name="txtIdClient"
                            id="txtIdClient"
                            value="<?= htmlspecialchars($client_data['Id'] ?? '') ?>"
                        >

                        <input
                            type="hidden"
                            name="txtSolde"
                            id="txtSolde"
                            value="<?= htmlspecialchars($client_data['Solde'] ?? '') ?>"
                        >

                        <input
                            type="hidden"
                            name="txtSoldeCaisse"
                            id="txtSoldeCaisse"
                            value="<?= htmlspecialchars($caisse_data['Solde'] ?? '') ?>"
                        >

                        <label class="lbl">Compte:</label>

                        <input
                            type="text"
                            class="compte"
                            name="txtCompte"
                            id="txtCompte"
                            value="<?= htmlspecialchars($client_data['Numero'] ?? '') ?>"
                            readonly
                        >

                        <label class="lbl">Rgmt:</label>

                        <input type="text"
                        class="rgmt"
                        name="txtRegiment"
                        id="txtRegiment"
                        value="<?= htmlspecialchars($_GET['txtRegiment'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        readonly>

                        <label class="lbl">Date:</label>

                        <input
                            type="text"
                            name="txtDate"
                            class="date"
                            id="txtDate"
                            value="<?= date('d/m/Y') ?>"
                            readonly
                        >

                        <input
                            type="hidden"
                            name="txtHeure"
                            class="txtHeure"
                            id="txtHeure"
                            readonly
                        >

                        <!-- OPTION REPORTING -->

                        <span class="groupe_radio">

                            <input
                                type="checkbox"
                                name="checkbox"
                                class="txtcheckbox"
                                id="txtcheckbox"
                                value="1"
                            >

                            <span class="reporting">Reporting</span>

                        </span>

                    </div>


                    <!-- INFORMATIONS DU RETRAIT -->

                    <div class="groupe-field">

                        <div class="lbl-fiel">

                            <label class="lbl">Client:</label>

                            <input
                                type="text"
                                class="nomcomplet"
                                name="txtNomComplet"
                                id="txtNomComplet"
                                value="<?= htmlspecialchars(
                                    ($client_data['Prenom'] ?? '') . ' ' .
                                    ($client_data['Nom'] ?? '') . ' ' .
                                    ($client_data['Telephone'] ?? '')
                                ) ?>"
                                readonly
                            >

                        </div>


                        <div class="lbl-fiel">

                            <label class="lbl">Montant:</label>

                            <input
                                type="text"
                                class="montant"
                                name="txtMontant"
                                id="txtMontant"
                            >

                        </div>


                        <div class="lbl-fiel">

                            <label class="lbl">Rep. Client:</label>

                            <input
                                type="text"
                                class="repclient"
                                name="txtRepClient"
                                id="txtRepClient"
                                value="<?= htmlspecialchars(
                                    ($client_data['Prenom'] ?? '') . ' ' .
                                    ($client_data['Nom'] ?? '') . ' ' .
                                    ($client_data['Telephone'] ?? '')
                                ) ?>"
                            >

                        </div>


                        <!-- BOUTON DE VALIDATION -->

                        <div class="btn-valider">

                            <button
                                type="submit"
                                name="btn_valider_retrait"
                                class="btn_valider"
                                id="btn_valider"
                            >
                                RETRAIT
                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>


        <!-- ==============================================
             2. TABLEAU DES MOUVEMENTS DU CLIENT
        =============================================== -->

        <div class="content-table">

            <table border="1" class="table-mouvement">

                <thead>

                    <tr>
                        <th style="text-align: left;">Voir</th>
                        <th style="text-align: left;">Date</th>
                        <th style="text-align: left;">Mouvements</th>
                        <th style="text-align: left;">Quantité</th>
                        <th style="text-align: left;">Prix</th>
                        <th style="text-align: left;">Montant dépôt</th>
                        <th style="text-align: left;">Montant retrait</th>
                        <th style="text-align: left;">Solde disponible</th>
                        <th style="text-align: left;">Transactions</th>
                        <th style="text-align: left;">Heure</th>
                        <th style="text-align: left;">Utilisateur</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($result2 && mysqli_num_rows($result2) > 0) { ?>

                        <?php while ($row = mysqli_fetch_assoc($result2)) { ?>

                            <tr>

                                <!-- IMPRESSION DES FACTURES -->

                                <td>

                                    <?php
                                    if (
                                        $row['Transactions'] == 'DEPOT ARGENT' &&
                                        $row['Nature'] == 'DEPOT ARGENT'
                                    ) {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/revoir_facture_depot.php?Id=<?= urlencode($row['Regiment']) ?>')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>

                                    <?php
                                    } elseif (
                                        $row['Transactions'] == 'RETRAIT ARGENT' &&
                                        $row['Nature'] == 'RETRAIT ARGENT'
                                    ) {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/revoir_facture_retrait.php?Id=<?= urlencode($row['Regiment']) ?>')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>

                                    <?php
                                    } elseif (
                                        $row['Transactions'] == 'DEPOT ARGENT' &&
                                        $row['Nature'] == 'VIREMENT DEPOT ARGENT'
                                    ) {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/facture_depot_virement.php?Id=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('VIREMENT DEPOT ARGENT') ?>')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>

                                    <?php
                                    } elseif (
                                        $row['Transactions'] == 'RETRAIT ARGENT' &&
                                        $row['Nature'] == 'VIREMENT RETRAIT ARGENT'
                                    ) {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/facture_retrait_virement.php?Id=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('VIREMENT RETRAIT ARGENT') ?>')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>

                                    <?php
                                    } elseif ($row['Transactions'] == 'ACHAT DEVISE') {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/facture_a_devise.php?Id=<?= urlencode($row['Regiment']) ?>')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>

                                    <?php
                                    } elseif ($row['Transactions'] == 'VENTE DEVISE') {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/facture_v_devise.php?Id=<?= urlencode($row['Regiment']) ?>')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>

                                    <?php
                                    } elseif ($row['Transactions'] == 'DEPOT OR') {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/revoir_facture_a_gold.php?rgmt=<?= urlencode($row['Regiment']) ?>&date=<?= urlencode($row['Date']) ?>&heure=<?= urlencode($row['Heure']) ?>','_blank')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>

                                    <?php
                                    } elseif ($row['Transactions'] == 'VENTE OR') {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/revoir_facture_v_gold.php?rgmt=<?= urlencode($row['Regiment']) ?>&date=<?= urlencode($row['Date']) ?>&heure=<?= urlencode($row['Heure']) ?>','_blank')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>

                                    <?php
                                    } elseif (
                                        $row['Transactions'] == 'RETRAIT ARGENT' &&
                                        $row['Nature'] == 'RETRAIT ARGENT CLIENT DIRECT'
                                    ) {
                                    ?>

                                        <button
                                            onclick="window.open('../pdf/revoir_facture_retrait_client_direct.php?Id=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('RETRAIT ARGENT CLIENT DIRECT') ?>')"
                                            class="btn-print"
                                        >
                                            <i class="bi bi-printer"></i>
                                        </button>
                                           <?php
                            } elseif (
                                $row['Transactions'] == 'RETRAIT ARGENT' &&
                                $row['Nature'] == 'RETRAIT ARGENT DIFFERENCE'
                            ) {
                            ?>

                                <button onclick="window.open(
                                    '../pdf/revoir_facture_engagement_achat.php?rgmt=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('RETRAIT ARGENT DIFFERENCE') ?>&date=<?= urlencode($row['Date']) ?>&heure=<?= urlencode($row['Heure']) ?>',
                                    '_blank'
                                    )" class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>
                            <?php

                            } elseif (
                                $row['Transactions'] == 'DEPOT ARGENT' &&
                                $row['Nature'] == 'DEPOT ARGENT DIFFERENCE'
                            ) {
                            ?>

                                <button onclick="window.open(
                                    '../pdf/revoir_facture_engagement_achat.php?rgmt=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('DEPOT ARGENT DIFFERENCE') ?>&date=<?= urlencode($row['Date']) ?>&heure=<?= urlencode($row['Heure']) ?>',
                                    '_blank'
                                    )" class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>
                            
                            <?php

                            } elseif (
                                $row['Transactions'] == 'DEPOT ARGENT' &&
                                $row['Nature'] == 'DEPOT VENTE ARGENT DIFFERENCE'
                            ) {
                            ?>

                                <button onclick="window.open(
                                    '../pdf/revoir_facture_engagement_vente.php?rgmt=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('DEPOT VENTE ARGENT DIFFERENCE') ?>&date=<?= urlencode($row['Date']) ?>&heure=<?= urlencode($row['Heure']) ?>',
                                    '_blank'
                                    )" class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>
                            <?php

                            } elseif (
                                $row['Transactions'] == 'RETRAIT ARGENT' &&
                                $row['Nature'] == 'RETRAIT VENTE ARGENT DIFFERENCE'
                            ) {
                            ?>

                                <button onclick="window.open(
                                    '../pdf/revoir_facture_engagement_vente.php?rgmt=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('RETRAIT VENTE ARGENT DIFFERENCE') ?>&date=<?= urlencode($row['Date']) ?>&heure=<?= urlencode($row['Heure']) ?>',
                                    '_blank'
                                    )" class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>
                                    

                                    <?php } ?>

                                </td>


                                <!-- INFORMATIONS DU MOUVEMENT -->

                                <td style="text-align: left;">
                                    <?= htmlspecialchars($row['Date'] ?? '') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= htmlspecialchars($row['R_client'] ?? '') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= number_format((float)$row['Quantite'], 2, ',', ' ') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= number_format((float)$row['Prix'], 0, ',', ' ') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= number_format((float)$row['Montant_depot'], 0, ',', ' ') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= number_format((float)$row['Montant_retrait'], 0, ',', ' ') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= number_format((float)$row['Solde'], 0, ',', ' ') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= htmlspecialchars($row['Transactions'] ?? '') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= htmlspecialchars($row['Heure'] ?? '') ?>
                                </td>

                                <td style="text-align: left;">
                                    <?= htmlspecialchars($row['Utilisateur'] ?? '') ?>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="11">Aucune opération</td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>


        <!-- ==============================================
             3. FILTRAGE DES OPERATIONS PAR DATE
        =============================================== -->

        <form method="POST">

            <div class="container_date">

                <input
                    type="hidden"
                    class="compte"
                    name="txtCompte"
                    id="txtCompte"
                    value="<?= htmlspecialchars($client_data['Numero'] ?? '') ?>"
                >

                <input
                    type="hidden"
                    class="nomcomplet"
                    name="txtNomComplet"
                    id="txtNomComplet"
                    value="<?= htmlspecialchars(
                        ($client_data['Prenom'] ?? '') . ' ' .
                        ($client_data['Nom'] ?? '') . ' ' .
                        ($client_data['Telephone'] ?? '')
                    ) ?>"
                >

                <input
                    type="hidden"
                    name="txtIdClient"
                    id="txtIdClient"
                    value="<?= htmlspecialchars($client_data['Id'] ?? '') ?>"
                >


                <div class="date_intervalle">

                    <div class="content_date_debut">

                        <label for="date_debut">Début :</label>

                        <input
                            type="date"
                            class="date_debut"
                            name="date_debut"
                            id="date_debut"
                            value="<?= date('Y-m-d') ?>"
                        >

                    </div>


                    <div class="content_date_fin">

                        <label for="date_fin">Fin :</label>

                        <input
                            type="date"
                            class="date_fin"
                            name="date_fin"
                            id="date_fin"
                            value="<?= date('Y-m-d') ?>"
                        >

                    </div>

                </div>


                <button
                    type="submit"
                    name="btn_afficher"
                    class="btn_afficher"
                >
                    AFFICHER
                </button>

            </div>

        </form>

    </div>

        <!-- MODAL -->

<div class="modal" id="modalClient">

    <div class="modal-content"   >

        <span class="close" onclick="fermerModal()">
            &times;
        </span>

        <h3>Liste des clients</h3>
		<div class="barre_recherche">
            <input type="text" class="rechercheClient" id="rechercheClient" placeholder="Rechercher un client..." onkeyup="filtrerClient()">
        </div>
            <br>
    <div class="table-responsive">
       <table border="1" class="table-client" id="tableClient">

    <tr>
        <th>Numero</th>
        <th>Prenom</th>
        <th>Nom</th>
        <th>Telephone</th>
        <th>Solde</th>
    </tr>

     <?php while($row = mysqli_fetch_assoc($result)) { ?>

       <tr class="select_client" onclick="selectionnerClient(
       '<?php echo $row['Prenom'] . ' ' . $row['Nom']. ' ' . $row['Telephone']; ?>',
       '<?php echo $row['Numero']; ?>',
       '<?php echo $row['Id']; ?>',
       '<?php echo $row['Solde']; ?>'
      
       )">

            <td><?php echo $row['Numero']; ?></td>

            <td><?php echo $row['Prenom']; ?></td>

            <td><?php echo $row['Nom']; ?></td>

            <td><?php echo $row['Telephone']; ?></td>

            <td><?php echo number_format($row['Solde'], 0, ',', ' '); ?></td>

        </tr>

        <?php } ?>

    </table>
</div>
       
    </div>
</div>

    </body>
    </html>