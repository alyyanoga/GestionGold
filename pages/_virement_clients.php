
<?php
// ======================================================
// 1. SESSION ET CONNEXION
// ======================================================

require_once __DIR__ . '/../includes/session_check.php';

include __DIR__ . '/../functions/functions.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

date_default_timezone_set('Africa/Bamako');

$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    die("Entreprise non identifiée. Veuillez vous reconnecter.");
}

$message = "";
$heure = date('H:i:s');

// ======================================================
// 2. NUMERO DE REGIMENT
// ======================================================

$Regiment = dernier_numero_regiment($conn, $company_id);

// ======================================================
// 3. CHARGEMENT DES CLIENTS DE L'ENTREPRISE
// ======================================================

$sql = "SELECT Id, Numero, Prenom, Nom, Telephone, Solde
        FROM clients
        WHERE company_id = ?
        ORDER BY Id DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $company_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// ======================================================
// 4. RECUPERATION DU CLIENT SELECTIONNE
// ======================================================

$Id_client = isset($_POST['txtIdClient'])
    ? (int) $_POST['txtIdClient']
    : 0;

$client_data = null;

if ($Id_client > 0) {

    $sqlClient = "SELECT *
                  FROM clients
                  WHERE Id = ?
                  AND company_id = ?
                  LIMIT 1";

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
}

// ======================================================
// 5. CHARGEMENT DE L'HISTORIQUE DES VIREMENTS
// ======================================================

$sql2 = "SELECT *
         FROM virement
         WHERE company_id = ?
         AND (
             Transaction = 'DEPOT ARGENT'
             OR Transaction = 'RETRAIT ARGENT'
         )
         ORDER BY Id DESC";

$stmt2 = mysqli_prepare($conn, $sql2);
mysqli_stmt_bind_param($stmt2, "i", $company_id);
mysqli_stmt_execute($stmt2);

$result2 = mysqli_stmt_get_result($stmt2);


// ======================================================
// 6. VIREMENT ENTRE DEUX CLIENTS
// ======================================================

if (isset($_POST['btn_ajouter_virement'])) {

    mysqli_begin_transaction($conn);

    try {

        // --------------------------------------------------
        // A. RECUPERATION DES DONNEES
        // --------------------------------------------------

        $Date = $_POST['txtDate'] ?? date('Y-m-d');

        $MontantSaisi = $_POST['txtMontant'] ?? '';

        // Suppression des espaces dans le montant
        $MontantNettoye = preg_replace('/\s+/', '', $MontantSaisi);

        

        $Montant = (int) $MontantNettoye;

        $Regiment = (int) ($_POST['txtRegiment'] ?? 0);

        $Utilisateur = trim(
            ($_SESSION['Prenom'] ?? '') . ' ' .
            ($_SESSION['Nom'] ?? '')
        );

        $IdDebiteur = (int) ($_POST['txtIdClientDebiteur'] ?? 0);

        $IdCrediteur = (int) ($_POST['txtIdClientCrediteur'] ?? 0);


        // --------------------------------------------------
        // B. VALIDATION DES DONNEES
        // --------------------------------------------------

        

        if ($IdDebiteur <= 0 || $IdCrediteur <= 0) {
            throw new Exception("Veuillez sélectionner le débiteur et le créditeur.");
        }

        if ($IdDebiteur === $IdCrediteur) {
            throw new Exception(
                "Le débiteur et le créditeur doivent être différents."
            );
        }

        if ($Regiment <= 0) {
            throw new Exception("Numéro de régiment invalide.");
        }

        // --------------------------------------------------
        // C. VERIFICATION DU DEBITEUR
        // On récupère ses vraies informations en base
        // --------------------------------------------------

        $sqlDebiteur = "SELECT *
                        FROM clients
                        WHERE Id = ?
                        AND company_id = ?
                        LIMIT 1";

        $stmtDebiteur = mysqli_prepare($conn, $sqlDebiteur);

        mysqli_stmt_bind_param(
            $stmtDebiteur,
            "ii",
            $IdDebiteur,
            $company_id
        );

        mysqli_stmt_execute($stmtDebiteur);

        $resultDebiteur = mysqli_stmt_get_result($stmtDebiteur);

        $DebiteurData = mysqli_fetch_assoc($resultDebiteur);

        if (!$DebiteurData) {
            throw new Exception(
                "Le débiteur n'existe pas dans votre entreprise."
            );
        }

        // --------------------------------------------------
        // D. VERIFICATION DU CREDITEUR
        // --------------------------------------------------

        $sqlCrediteur = "SELECT *
                         FROM clients
                         WHERE Id = ?
                         AND company_id = ?
                         LIMIT 1";

        $stmtCrediteur = mysqli_prepare($conn, $sqlCrediteur);

        mysqli_stmt_bind_param(
            $stmtCrediteur,
            "ii",
            $IdCrediteur,
            $company_id
        );

        mysqli_stmt_execute($stmtCrediteur);

        $resultCrediteur = mysqli_stmt_get_result($stmtCrediteur);

        $CrediteurData = mysqli_fetch_assoc($resultCrediteur);

        if (!$CrediteurData) {
            throw new Exception(
                "Le créditeur n'existe pas dans votre entreprise."
            );
        }

        // --------------------------------------------------
        // E. RECUPERATION DES INFORMATIONS REELLES
        // --------------------------------------------------

        $CompteDebiteur = $DebiteurData['Numero'];

        $Debiteur = trim(
            $DebiteurData['Prenom'] . ' ' .
            $DebiteurData['Nom'] . ' ' .
            $DebiteurData['Telephone']
        );

        $AncienSoldeDebiteur = (int) $DebiteurData['Solde'];

        $CompteCrediteur = $CrediteurData['Numero'];

        $Crediteur = trim(
            $CrediteurData['Prenom'] . ' ' .
            $CrediteurData['Nom'] . ' ' .
            $CrediteurData['Telephone']
        );

        $AncienSoldeCrediteur = (int) $CrediteurData['Solde'];

      

        // --------------------------------------------------
        // G. CALCUL DES NOUVEAUX SOLDES
        // --------------------------------------------------

        $NouveauSoldeDebiteur =
            $AncienSoldeDebiteur - $Montant;

        $NouveauSoldeCrediteur =
            $AncienSoldeCrediteur + $Montant;

        // --------------------------------------------------
        // H. MISE A JOUR DES SOLDES
        // Les fonctions filtrent déjà par company_id
        // --------------------------------------------------

        modifier_solde_client(
            $IdDebiteur,
            $NouveauSoldeDebiteur
        );

        modifier_solde_client(
            $IdCrediteur,
            $NouveauSoldeCrediteur
        );

        // --------------------------------------------------
        // I. HISTORIQUE DU RETRAIT DU DEBITEUR
        // --------------------------------------------------

        faire_retrait(
            $Date,
            $CompteDebiteur,
            $Debiteur,
            "RETRAIT / " . $Crediteur,
            "",
            "",
            0,
            $Montant,
            $NouveauSoldeDebiteur,
            "RETRAIT ARGENT",
            $Regiment,
            $IdDebiteur,
            $Utilisateur,
            "VIREMENT RETRAIT ARGENT",
            $Crediteur
        );

        // --------------------------------------------------
        // J. HISTORIQUE DU DEPOT DU CREDITEUR
        // --------------------------------------------------

        faire_depot(
            $Date,
            $CompteCrediteur,
            $Crediteur,
            "DEPOT / " . $Debiteur,
            "",
            "",
            $Montant,
            0,
            $NouveauSoldeCrediteur,
            "DEPOT ARGENT",
            $Regiment,
            $IdCrediteur,
            $Utilisateur,
            "VIREMENT DEPOT ARGENT",
            $Debiteur
        );

        // --------------------------------------------------
        // K. HISTORIQUE GENERAL DU VIREMENT
        // --------------------------------------------------

        faire_retrait_virement(
            $Date,
            "",
            "RETRAIT / " . $Debiteur,
            "RETRAIT ARGENT",
            $Montant,
            $Regiment
        );

        faire_depot_virement(
            $Date,
            "DEPOT / " . $Crediteur,
            "",
            "DEPOT ARGENT",
            $Montant,
            $Regiment
        );

        // --------------------------------------------------
        // L. ENREGISTREMENT DU REGIMENT
        // --------------------------------------------------

        ajout_regiments($Regiment, $company_id);

        // --------------------------------------------------
        // M. VALIDATION DE TOUTES LES OPERATIONS
        // --------------------------------------------------

        mysqli_commit($conn);

        echo "
            <script>
                alert('Virement effectué avec succès.');
                window.location.href = '_virement_clients.php';
            </script>
        ";

        exit;

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        $message = $e->getMessage();

        echo "
            <script>
                alert(" . json_encode($message) . ");
            </script>
        ";
    }
}

?>

<body>

<?php
$page = "_virement_clients";
include "../includes/header.php";
include "../includes/aside.php";
include "../includes/nav_gestion_clients.php";
?>

<div class="container_virement">

    <div class="main">

        <div class="sign_container">

            <form action="#" method="post" autocomplete="off">

                <span class="group-h2-rgmt">

                    <h5>VIREMENT CLIENT</h5>

                    <input
                        type="text"
                        class="rgmt"
                        name="txtRegiment"
                        id="txtRegiment"
                        value="<?php echo sprintf("%04d", $Regiment); ?>"
                        readonly
                    >

                </span>

                <input
                    type="hidden"
                    name="txtDate"
                    class="txtDate"
                    id="txtDate"
                    value="<?php echo date('d/m/Y'); ?>"
                    readonly
                >

                <input
                    type="hidden"
                    name="txtHeure"
                    class="txtHeure"
                    id="txtHeure"
                    value="<?php echo htmlspecialchars($heure); ?>"
                    readonly
                >

                <!-- =========================
                     DEBITEUR
                ========================== -->

                <div class="field-group">

                    <label class="lbl_retrait">

                        <h3>Retrait</h3>

                        <label class="lbl">Débiteur</label>

                        <input
                            type="text"
                            class="CompteDebiteur"
                            name="txtCompteDebiteur"
                            id="txtCompteDebiteur"
                            readonly
                        >

                        <input
                            type="text"
                            class="Debiteur"
                            name="txtDebiteur"
                            id="txtDebiteur"
                            readonly
                        >

                        <input
                            type="hidden"
                            name="txtIdClientDebiteur"
                            id="txtIdClientDebiteur"
                        >

                        <input
                            type="hidden"
                            name="txtSoldeDebiteur"
                            id="txtSoldeDebiteur"
                        >

                        <i
                            class="bi bi-plus-circle"
                            onclick="ouvrirModal('debiteur')"
                        ></i>

                    </label>

                </div>


                <!-- =========================
                     CREDITEUR
                ========================== -->

                <div class="field-group">

                    <label class="lbl_depot">

                        <h3>Dépôt</h3>

                        <label class="lbl">Créditeur</label>

                        <input
                            type="text"
                            class="CompteCrediteur"
                            name="txtCompteCrediteur"
                            id="txtCompteCrediteur"
                            readonly
                        >

                        <input
                            type="text"
                            class="Crediteur"
                            name="txtCrediteur"
                            id="txtCrediteur"
                            readonly
                        >

                        <input
                            type="hidden"
                            name="txtIdClientCrediteur"
                            id="txtIdClientCrediteur"
                        >

                        <input
                            type="hidden"
                            name="txtSoldeCrediteur"
                            id="txtSoldeCrediteur"
                        >

                        <i
                            class="bi bi-plus-circle"
                            onclick="ouvrirModal('crediteur')"
                        ></i>

                    </label>

                    <label class="lbl_montant_virement">
                        Montant
                    </label>

                    <br>

                    <input
                        type="text"
                        class="Montant"
                        name="txtMontant"
                        id="txtMontant"
                        required
                    >

                </div>

                <button
                    type="submit"
                    name="btn_ajouter_virement"
                    class="btn_ajouter_virement"
                >
                    VALIDER
                </button>

            </form>

        </div>


        <!-- =========================
             HISTORIQUE DES VIREMENTS
        ========================== -->

        <div class="slide-table-virement">

            <h3>Tableau Virements</h3>

            <table border="1" class="table-virement">

                <tr>
                    <th style="text-align: left;">Date</th>
                    <th style="text-align: left;">Dépôt</th>
                    <th style="text-align: left;">Retrait</th>
                    <th style="text-align: left;">Transactions</th>
                    <th style="text-align: left;">Montant</th>
                </tr>

                <?php if ($result2 && mysqli_num_rows($result2) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($result2)) { ?>

                        <tr>

                            <td style="text-align: left;">
                                <?php
                                echo date(
                                    'd/m/Y',
                                    strtotime($row['Date'])
                                );
                                ?>
                            </td>

                            <td style="text-align: left;">
                                <?php
                                echo htmlspecialchars($row['Depot'] ?? '');
                                ?>
                            </td>

                            <td style="text-align: left;">
                                <?php
                                echo htmlspecialchars($row['Retrait'] ?? '');
                                ?>
                            </td>

                            <td style="text-align: left;">
                                <?php
                                echo htmlspecialchars($row['Transaction'] ?? '');
                                ?>
                            </td>

                            <td style="text-align: left;">
                                <?php
                                echo number_format(
                                    $row['Montant'],
                                    0,
                                    ',',
                                    ' '
                                );
                                ?>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="5">Aucun virement enregistré.</td>
                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</div>


<!-- =========================
     MODAL DE SELECTION CLIENT
========================== -->

<div class="modal" id="modalClient">

    <div class="modal-content">

        <span class="close" onclick="fermerModal()">
            &times;
        </span>

        <h3>Liste des clients</h3>

        <div class="barre_recherche">

            <input
                type="text"
                class="rechercheClient"
                id="rechercheClient"
                placeholder="Rechercher un client..."
                onkeyup="filtrerClient()"
            >

        </div>

        <br>

        <div class="table-responsive">

            <table border="1" class="table-client" id="tableClient">

                <tr>
                    <th>Numéro</th>
                    <th>Prénom</th>
                    <th>Nom</th>
                    <th>Téléphone</th>
                    <th>Solde</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                    <tr
                        class="select_client"
                        onclick='selectionnerVirementClient(
                            <?= json_encode(
                                $row["Prenom"] . " " .
                                $row["Nom"] . " " .
                                $row["Telephone"]
                            ) ?>,
                            <?= json_encode($row["Id"]) ?>,
                            <?= json_encode($row["Numero"]) ?>,
                            <?= json_encode($row["Solde"]) ?>
                        )'
                    >

                        <td>
                            <?php echo htmlspecialchars($row['Numero']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['Prenom']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['Nom']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['Telephone']); ?>
                        </td>

                        <td>
                            <?php
                            echo number_format(
                                $row['Solde'],
                                0,
                                ',',
                                ' '
                            );
                            ?>
                        </td>

                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
