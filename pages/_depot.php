
<?php
require_once __DIR__ . '/../includes/session_check.php';

include "../includes/header.php";
include(__DIR__ . "/../functions/functions.php");
include "../includes/aside.php";

/* =====================================================
   INITIALISATION
===================================================== */

$Regiment = dernier_numero_regiment($conn);
$message = "";

date_default_timezone_set('Africa/Bamako');

$heure = date('H:i:s');
$date = date('d/m/Y');

$client_data = null;
$result2 = null;
$caisse_data = null;
$solde_caisse = 0;

$SansCaisse = isset($_POST['checkbox']);

/* =====================================================
   IDENTIFICATION DE L'ENTREPRISE
===================================================== */

$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Erreur : entreprise non identifiée.");
}

/* =====================================================
   RECUPERATION DU SOLDE DE LA CAISSE
===================================================== */

$sqlCaisse = "SELECT Solde
              FROM caisse
              WHERE company_id = ?
              LIMIT 1";

$stmtCaisse = mysqli_prepare($conn, $sqlCaisse);
mysqli_stmt_bind_param($stmtCaisse, "i", $company_id);
mysqli_stmt_execute($stmtCaisse);

$resCaisse = mysqli_stmt_get_result($stmtCaisse);
$caisse_data = mysqli_fetch_assoc($resCaisse);

$solde_caisse = (int)($caisse_data['Solde'] ?? 0);

mysqli_stmt_close($stmtCaisse);

/* =====================================================
   CHARGEMENT DES CLIENTS DE L'ENTREPRISE
===================================================== */

$sql = "SELECT *
        FROM clients
        WHERE company_id = ?
        ORDER BY Id DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

/* =====================================================
   RECUPERATION DES DONNEES DU CLIENT SELECTIONNE
===================================================== */

if (isset($_GET['txtIdClient']) && !empty($_GET['txtIdClient'])) {

    $Id_client = (int)$_GET['txtIdClient'];

    $sqlClient = "SELECT *
                  FROM clients
                  WHERE Id = ?
                  AND company_id = ?";

    $stmtClient = mysqli_prepare($conn, $sqlClient);

    mysqli_stmt_bind_param(
        $stmtClient,
        "ii",
        $Id_client,
        $company_id
    );

    mysqli_stmt_execute($stmtClient);

    $resClient = mysqli_stmt_get_result($stmtClient);

    $client_data = mysqli_fetch_assoc($resClient);

    mysqli_stmt_close($stmtClient);

    if (!$client_data) {
        die("Client introuvable ou non autorisé.");
    }

    /* OPERATIONS DU CLIENT */

    $sql2 = "SELECT *
             FROM mouvement_totales
             WHERE Id_client = ?
             AND company_id = ?
             ORDER BY Id DESC";

    $stmt2 = mysqli_prepare($conn, $sql2);

    mysqli_stmt_bind_param(
        $stmt2,
        "ii",
        $Id_client,
        $company_id
    );

    mysqli_stmt_execute($stmt2);

    $result2 = mysqli_stmt_get_result($stmt2);
}

/* =====================================================
   TRAITEMENT DU DEPOT
===================================================== */

if (isset($_POST['btn_valider_depot'])) {

    $Date = $_POST['txtDate'] ?? '';
    $Compte = $_POST['txtCompte'] ?? '';
    $Client = $_POST['txtNomComplet'] ?? '';
    $R_client = $_POST['txtRepClient'] ?? '';

    $Prix = "";
    $Quantite = "";

    $Montant_depot = (int)str_replace(
        ' ',
        '',
        $_POST['txtMontant'] ?? '0'
    );

    $Montant_retrait = 0;

    $Ancien_solde = (int)str_replace(
        ' ',
        '',
        $_POST['txtSolde'] ?? '0'
    );

    $Regiment = $_POST['txtRegiment'] ?? '';
    $Id_client = (int)($_POST['txtIdClient'] ?? 0);

    $Nature = "DEPOT ARGENT";
    $Transactions = $Nature;

    $Utilisateur = ($_SESSION['Prenom'] ?? '') . " " .
                   ($_SESSION['Nom'] ?? '');

    $Nom_R_client = $R_client;

    /* VERIFICATION DES INFORMATIONS */

    if (
    empty($Compte) ||
    empty($Client) ||
    empty($R_client) ||
    $Montant_depot == 0 ||
    $Id_client <= 0
) {

        $message = "Veuillez remplir tous les champs.";

    } else {

        /* VERIFICATION DE L'APPARTENANCE DU CLIENT */

        $sqlVerif = "SELECT Id
                     FROM clients
                     WHERE Id = ?
                     AND company_id = ?
                     LIMIT 1";

        $stmtVerif = mysqli_prepare($conn, $sqlVerif);

        mysqli_stmt_bind_param(
            $stmtVerif,
            "ii",
            $Id_client,
            $company_id
        );

        mysqli_stmt_execute($stmtVerif);

        $resVerif = mysqli_stmt_get_result($stmtVerif);

        $clientExiste = mysqli_fetch_assoc($resVerif);

        mysqli_stmt_close($stmtVerif);

        if (!$clientExiste) {

            die("Client introuvable ou non autorisé.");

        }

        /* NOUVEAU SOLDE CLIENT */

        $nouveau_solde = $Ancien_solde + $Montant_depot;

        /* =========================================
           DEPOT AVEC CAISSE
        ========================================= */

        if (!isset($_POST['checkbox'])) {

            $Ancien_solde_caisse = (int)$solde_caisse;

            $nouveau_solde_caisse =
                $Ancien_solde_caisse + $Montant_depot;

            $Debit = $Montant_depot;
            $Credit = 0;
            $Transaction = $Nature;

            $save = modifier_solde_client(
                $Id_client,
                $nouveau_solde
            );

            $save_caisse = modifier_solde_caisse(
                $nouveau_solde_caisse
            );

            $save = faire_depot(
                $Date,
                $Compte,
                $Client,
                "DEPOT / " . $R_client,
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
                $Nom_R_client
            );

            $idDepot = mysqli_insert_id($conn);

            $save = ajout_caisse(
                $Date,
                "DEPOT / " . $Client,
                $Debit,
                $Credit,
                $nouveau_solde_caisse,
                $Transaction,
                $Utilisateur
            );

            $save = ajout_regiments($Regiment);

            if ($save) {

                echo "
                <script>
                    window.location='_depot.php';
                    window.open('../pdf/facture_depot.php?Id=$idDepot');
                </script>
                ";

                $Regiment = dernier_numero_regiment($conn);

            } else {

                echo mysqli_error($conn);

            }

        }

        /* =========================================
           DEPOT EN MODE REPORTING
        ========================================= */

        else {

            $save = modifier_solde_client(
                $Id_client,
                $nouveau_solde
            );

            $save = faire_depot(
                $Date,
                $Compte,
                $Client,
                "DEPOT / " . $R_client,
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
                $Nom_R_client
            );

            $idDepot = mysqli_insert_id($conn);

            $save = ajout_regiments($Regiment);

            if ($save) {

                echo "
                <script>
                    window.location='_depot.php';
                    window.open('../pdf/facture_depot.php?Id=$idDepot');
                </script>
                ";

                $Regiment = dernier_numero_regiment($conn);

            } else {

                echo mysqli_error($conn);

            }

        }
    }
}

/* =====================================================
   AFFICHER LES OPERATIONS A INTERVALLE DE DATES
===================================================== */

if (isset($_POST['btn_afficher'])) {

    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';

    $id_client = (int)($_POST['txtIdClient'] ?? 0);

    $nom_client = $_POST['txtNomComplet'] ?? '';
    $compte_client = $_POST['txtCompte'] ?? '';

    if ($id_client <= 0) {
        die("Erreur : aucun client sélectionné.");
    }

    ?>

    <script>
        window.open(
            '../pdf/facture_client.php?date_debut=<?= urlencode($date_debut) ?>&date_fin=<?= urlencode($date_fin) ?>&id_client=<?= urlencode($id_client) ?>&nom_client=<?= urlencode($nom_client) ?>&compte_client=<?= urlencode($compte_client) ?>',
            '_blank'
        );
    </script>

    <?php

    $sql3 = "SELECT *
             FROM mouvement_totales
             WHERE Id_client = ?
             AND company_id = ?
             ORDER BY Id DESC";

    $stmt3 = mysqli_prepare($conn, $sql3);

    mysqli_stmt_bind_param(
        $stmt3,
        "ii",
        $id_client,
        $company_id
    );

    mysqli_stmt_execute($stmt3);

    $result3 = mysqli_stmt_get_result($stmt3);

} else {

    $sql3 = "SELECT *
             FROM mouvement_totales
             WHERE company_id = ?
             ORDER BY Id DESC";

    $stmt3 = mysqli_prepare($conn, $sql3);

    mysqli_stmt_bind_param(
        $stmt3,
        "i",
        $company_id
    );

    mysqli_stmt_execute($stmt3);

    $result3 = mysqli_stmt_get_result($stmt3);
}

?>

<body>

<?php
$page = "_depot";
include "../includes/nav_gestion_clients.php";

?>

<div class="container-depot">

    <div class="content-form">

        <div class="btn-choisir">
            <button type="button" class="btn_choisir" onclick="ouvrirModal()">
                Choisir client
            </button>
        </div>

        <div class="input-field-depot">

            <form action="" method="post" id="form-client" autocomplete="off">

                <div class="groupe-field">

                    <input type="hidden" name="txtIdClient" id="txtIdClient"
                           value="<?= htmlspecialchars($client_data['Id'] ?? '') ?>">

                    <input type="hidden" name="txtSolde" id="txtSolde"
                           value="<?= htmlspecialchars($client_data['Solde'] ?? '') ?>">

                    <!-- SOLDE DE LA CAISSE -->
                    <input
                        type="hidden"
                        name="txtSoldeCaisse"
                        id="txtSoldeCaisse"
                        value="<?= number_format($solde_caisse, 0, ',', ' ') ?>"
                        readonly
                    >

                    <label class="lbl">Compte:&nbsp;&nbsp;&nbsp;&nbsp;</label>

                    <input type="text" class="compte" name="txtCompte"
                           id="txtCompte"
                           value="<?= htmlspecialchars($client_data['Numero'] ?? '') ?>"
                           readonly>

                    <label class="lbl">Rgmt:</label>

                    <input type="text" class="rgmt" name="txtRegiment"
                           id="txtRegiment"
                           value="<?= sprintf("%04d", $Regiment) ?>"
                           readonly>

                    <label class="lbl">Date:</label>

                    <input type="text" name="txtDate" class="date"
                           id="txtDate"
                           value="<?= date('d/m/Y') ?>"
                           readonly>

                    <input type="hidden" name="txtHeure" class="txtHeure"
                           id="txtHeure" readonly>

                    <span class="groupe_radio">

                        <input type="checkbox" name="checkbox"
                               class="txtcheckbox" id="txtcheckbox" value="1">

                        <span class="reporting">Reporting</span>

                    </span>

                </div>

                <div class="groupe-field">

                    <div class="lbl-fiel">

                        <label class="lbl">Client:</label>

                        <input type="text" class="nomcomplet"
                               value="<?= htmlspecialchars(
                                   ($client_data['Prenom'] ?? '') . ' ' .
                                   ($client_data['Nom'] ?? '') . ' ' .
                                   ($client_data['Telephone'] ?? '')
                               ) ?>"
                               name="txtNomComplet"
                               id="txtNomComplet"
                               readonly>

                    </div>

                    <div class="lbl-fiel">

                        <label class="lbl">Montant:</label>

                        <input type="text" class="montant"
                               name="txtMontant" id="txtMontant">

                    </div>

                    <div class="lbl-fiel">

                        <label class="lbl">Rep. Client:</label>

                        <input type="text" class="repclient"
                               value="<?= htmlspecialchars(
                                   ($client_data['Prenom'] ?? '') . ' ' .
                                   ($client_data['Nom'] ?? '') . ' ' .
                                   ($client_data['Telephone'] ?? '')
                               ) ?>"
                               name="txtRepClient" id="txtRepClient">

                    </div>

                    <div class="btn-valider">

                        <button type="submit" name="btn_valider_depot"
                                class="btn_valider" id="btn_valider">
                            DEPOT
                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <div class="content-table">

        <table border="1" class="table-mouvement">

            <tr>
                <th>Voir</th>
                <th>Date</th>
                <th>Mouvements</th>
                <th>Quantité</th>
                <th>Prix</th>
                <th>Montant dépôt</th>
                <th>Montant retrait</th>
                <th>Solde disponible</th>
                <th>Transactions</th>
                <th>Heure</th>
                <th>Utilisateur</th>
            </tr>

            <?php if ($result2 && mysqli_num_rows($result2) > 0) { ?>

                <?php while ($row = mysqli_fetch_assoc($result2)) { ?>

                    <tr>

                        <td>

                            <?php
                            if (
                                $row['Transactions'] == 'DEPOT ARGENT' &&
                                $row['Nature'] == 'DEPOT ARGENT'
                            ) {
                            ?>

                                <button onclick="window.open('../pdf/revoir_facture_depot.php?Id=<?= urlencode($row['Regiment']) ?>')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php
                            } elseif (
                                $row['Transactions'] == 'RETRAIT ARGENT' &&
                                $row['Nature'] == 'RETRAIT ARGENT'
                            ) {
                            ?>

                                <button onclick="window.open('../pdf/revoir_facture_retrait.php?Id=<?= urlencode($row['Regiment']) ?>')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php
                            } elseif (
                                $row['Transactions'] == 'DEPOT ARGENT' &&
                                $row['Nature'] == 'VIREMENT DEPOT ARGENT'
                            ) {
                            ?>

                                <button onclick="window.open('../pdf/facture_depot_virement.php?Id=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('VIREMENT DEPOT ARGENT') ?>')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php
                            } elseif (
                                $row['Transactions'] == 'RETRAIT ARGENT' &&
                                $row['Nature'] == 'VIREMENT RETRAIT ARGENT'
                            ) {
                            ?>

                                <button onclick="window.open('../pdf/facture_retrait_virement.php?Id=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('VIREMENT RETRAIT ARGENT') ?>')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php
                            } elseif ($row['Transactions'] == 'ACHAT DEVISE') {
                            ?>

                                <button onclick="window.open('../pdf/facture_a_devise.php?Id=<?= urlencode($row['Regiment']) ?>')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php
                            } elseif ($row['Transactions'] == 'VENTE DEVISE') {
                            ?>

                                <button onclick="window.open('../pdf/facture_v_devise.php?Id=<?= urlencode($row['Regiment']) ?>')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php
                            } elseif ($row['Transactions'] == 'DEPOT OR') {
                            ?>

                                <button onclick="window.open('../pdf/revoir_facture_a_gold.php?rgmt=<?= urlencode($row['Regiment']) ?>&date=<?= urlencode($row['Date']) ?>&heure=<?= urlencode($row['Heure']) ?>','_blank')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php
                            } elseif ($row['Transactions'] == 'VENTE OR') {
                            ?>

                                <button onclick="window.open('../pdf/revoir_facture_v_gold.php?rgmt=<?= urlencode($row['Regiment']) ?>&date=<?= urlencode($row['Date']) ?>&heure=<?= urlencode($row['Heure']) ?>','_blank')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php
                            } elseif (
                                $row['Transactions'] == 'RETRAIT ARGENT' &&
                                $row['Nature'] == 'RETRAIT ARGENT CLIENT DIRECT'
                            ) {
                            ?>

                                <button onclick="window.open('../pdf/revoir_facture_retrait_client_direct.php?Id=<?= urlencode($row['Regiment']) ?>&Nature=<?= urlencode('RETRAIT ARGENT CLIENT DIRECT') ?>')"
                                        class="btn-print">
                                    <i class="bi bi-printer"></i>
                                </button>

                            <?php } ?>

                        </td>

                        <td><?= htmlspecialchars($row['Date'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['R_client'] ?? '') ?></td>
                        <td><?= number_format((float)$row['Quantite'], 2, ',', ' ') ?></td>
                        <td><?= number_format((float)$row['Prix'], 2, ',', ' ') ?></td>
                        <td><?= number_format((float)$row['Montant_depot'], 0, ',', ' ') ?></td>
                        <td><?= number_format((float)$row['Montant_retrait'], 0, ',', ' ') ?></td>
                        <td><?= number_format((float)$row['Solde'], 0, ',', ' ') ?></td>
                        <td><?= htmlspecialchars($row['Transactions'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['Heure'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['Utilisateur'] ?? '') ?></td>

                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="11">Aucune Operation</td>
                </tr>

            <?php } ?>

        </table>

    </div>

    <form method="POST">

        <div class="container_date">

            <input type="hidden" name="txtCompte"
                   value="<?= htmlspecialchars($client_data['Numero'] ?? '') ?>">

            <input type="hidden" name="txtNomComplet"
                   value="<?= htmlspecialchars(
                       ($client_data['Prenom'] ?? '') . ' ' .
                       ($client_data['Nom'] ?? '') . ' ' .
                       ($client_data['Telephone'] ?? '')
                   ) ?>">

            <input type="hidden" name="txtIdClient"
                   value="<?= htmlspecialchars($client_data['Id'] ?? '') ?>">

            <div class="date_intervalle">

                <div class="content_date_debut">

                    <label>Debut :</label>

                    <input type="date" class="date_debut"
                           name="date_debut" id="date_debut"
                           value="<?= date('Y-m-d') ?>">

                </div>

                <div class="content_date_fin">

                    <label>Fin :</label>

                    <input type="date" class="date_fin"
                           name="date_fin" id="date_fin"
                           value="<?= date('Y-m-d') ?>">

                </div>

            </div>

            <button type="submit" name="btn_afficher" class="btn_afficher">
                AFFICHER
            </button>

        </div>

    </form>

</div>

<!-- =====================================================
     MODAL CLIENTS
===================================================== -->

<div class="modal" id="modalClient">

    <div class="modal-content">

        <span class="close" onclick="fermerModal()">
            &times;
        </span>

        <h3>Liste des clients</h3>

        <div class="barre_recherche">

            <input type="text"
                   class="rechercheClient"
                   id="rechercheClient"
                   placeholder="Rechercher un client..."
                   onkeyup="filtrerClient()">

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

                <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                    <tr class="select_client"
                        onclick="selectionnerClient(
                            '<?= htmlspecialchars(addslashes($row['Prenom'] . ' ' . $row['Nom'] . ' ' . $row['Telephone']), ENT_QUOTES, 'UTF-8') ?>',
                            '<?= htmlspecialchars(addslashes($row['Numero']), ENT_QUOTES, 'UTF-8') ?>',
                            '<?= (int)$row['Id'] ?>',
                            '<?= htmlspecialchars((string)$row['Solde'], ENT_QUOTES, 'UTF-8') ?>'
                        )">

                        <td><?= htmlspecialchars($row['Numero'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['Prenom'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['Nom'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['Telephone'] ?? '') ?></td>
                        <td><?= number_format((float)$row['Solde'], 0, ',', ' ') ?></td>

                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
