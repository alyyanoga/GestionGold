
<?php

require_once __DIR__ . '/../includes/session_check.php';

include "../includes/header.php";
include(__DIR__ . "/../functions/functions.php");

date_default_timezone_set('Africa/Bamako');

$heure = date('H:i:s');

// ======================================================
// 1. INITIALISATION
// ======================================================

$Regiment = dernier_numero_regiment($conn);

$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Erreur : entreprise non identifiée.");
}

// ======================================================
// 2. CHARGEMENT DES CLIENTS DE L'ENTREPRISE
// ======================================================

$sql = "
    SELECT *
    FROM clients
    WHERE company_id = ?
    ORDER BY Id DESC
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $company_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

mysqli_stmt_close($stmt);

// ======================================================
// 3. RECUPERATION DES DONNEES CLIENT
// ======================================================

$client_data = [];

if (isset($_GET['txtIdClient']) && !empty($_GET['txtIdClient'])) {

    $Id_client = (int) $_GET['txtIdClient'];

    $sqlClient = "
        SELECT *
        FROM clients
        WHERE Id = ?
        AND company_id = ?
    ";

    $stmtClient = mysqli_prepare($conn, $sqlClient);

    mysqli_stmt_bind_param(
        $stmtClient,
        "ii",
        $Id_client,
        $company_id
    );

    mysqli_stmt_execute($stmtClient);

    $resClient = mysqli_stmt_get_result($stmtClient);

    $client_data = mysqli_fetch_assoc($resClient) ?: [];

    mysqli_stmt_close($stmtClient);
}

// ======================================================
// 4. ENREGISTREMENT ACHAT DEVISE
//    PROTECTION CONTRE LES ACHATS SIMULTANES
// ======================================================

if (isset($_POST['btn_valider_devise'])) {

    $transactionActive = false;
    $save = false;

    try {

        // ----------------------------------------------
        // A. RECUPERATION DES DONNEES
        // ----------------------------------------------

        $Date = trim($_POST['txtDate'] ?? '');
        $Compte = trim($_POST['txtCompte'] ?? '');
        $Client = trim($_POST['txtNomComplet'] ?? '');
        $R_client = trim($_POST['txtRepClient'] ?? '');

        $Prix = trim($_POST['txtTaux'] ?? '');

        $Quantite = str_replace(
            [" ", "\xC2\xA0"],
            "",
            $_POST['txtMontantUSD'] ?? ''
        );

        $Montant_depot = str_replace(
            [" ", "\xC2\xA0"],
            "",
            $_POST['txtMontantCFA'] ?? ''
        );

        $Montant_depot = str_replace(',', '.', $Montant_depot);

        $Montant_retrait = "0";

        $Regiment = trim($_POST['txtRegiment'] ?? '');

        $Id_client = (int)($_POST['txtIdClient'] ?? 0);

        $Nature = "ACHAT DEVISE";
        $Transactions = $Nature;

        $Utilisateur =
            ($_SESSION['Prenom'] ?? '') . " " .
            ($_SESSION['Nom'] ?? '');

        $Nom_R_client = $R_client;

        // ----------------------------------------------
        // B. VERIFICATION DES DONNEES
        // ----------------------------------------------

        if (
            $Id_client <= 0 ||
            $Montant_depot === '' ||
            !is_numeric($Montant_depot) ||
            (float)$Montant_depot <= 0 ||
            $Prix === '' ||
            $Regiment === ''
        ) {
            throw new Exception(
                "Veuillez vérifier le client, le montant, le taux et le règlement."
            );
        }

        $Montant_depot = (float)$Montant_depot;

        // ----------------------------------------------
        // C. DEMARRER LA TRANSACTION SQL
        // ----------------------------------------------

        if (!mysqli_begin_transaction($conn)) {
            throw new Exception(
                "Impossible de démarrer la transaction SQL."
            );
        }

        $transactionActive = true;

        // ----------------------------------------------
        // D. VERROUILLER LE COMPTE CLIENT
        // ----------------------------------------------

        $sqlVerrou = "
            SELECT
                Solde,
                Numero,
                Prenom,
                Nom,
                Telephone
            FROM clients
            WHERE Id = ?
            AND company_id = ?
            FOR UPDATE
        ";

        $stmtVerrou = mysqli_prepare($conn, $sqlVerrou);

        if (!$stmtVerrou) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmtVerrou,
            "ii",
            $Id_client,
            $company_id
        );

        if (!mysqli_stmt_execute($stmtVerrou)) {
            throw new Exception(mysqli_stmt_error($stmtVerrou));
        }

        $resultat = mysqli_stmt_get_result($stmtVerrou);

        $client = mysqli_fetch_assoc($resultat);

        mysqli_stmt_close($stmtVerrou);

        if (!$client) {
            throw new Exception(
                "Le compte client est introuvable dans cette entreprise."
            );
        }

        // ----------------------------------------------
        // E. RECUPERER LE SOLDE REEL
        // ----------------------------------------------

        // Ne pas utiliser le solde caché envoyé par le formulaire.
        // On utilise celui qui vient d'être lu dans la base.

        $Ancien_solde = (float)$client['Solde'];

        $nouveau_solde = $Ancien_solde + $Montant_depot;

        // Récupérer les informations réelles du client
        $Compte = $client['Numero'];

        $Client = $client['Prenom'] . " " .
                  $client['Nom'] . " " .
                  $client['Telephone'];

        // ----------------------------------------------
        // F. METTRE A JOUR LE SOLDE CLIENT
        // ----------------------------------------------

        $miseAJour = modifier_solde_client(
            $Id_client,
            $nouveau_solde
        );

        if (!$miseAJour) {
            throw new Exception(
                "Erreur lors de la mise à jour du solde client."
            );
        }

        // ----------------------------------------------
        // G. ENREGISTRER LE MOUVEMENT
        // ----------------------------------------------

        $save = faire_depot(
            $Date,
            $Compte,
            $Client,
            "ACHAT $$$ / " . $R_client,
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
            $Nom_R_client,
            $company_id
        );

        if (!$save) {
            throw new Exception(
                "Erreur lors de l'enregistrement du mouvement."
            );
        }

        // ----------------------------------------------
        // H. VALIDER LA TRANSACTION
        // ----------------------------------------------

        if (!mysqli_commit($conn)) {
            throw new Exception(
                "Impossible de valider l'achat."
            );
        }

        $transactionActive = false;

        $save = true;

    } catch (Throwable $e) {

        // Annuler toutes les opérations en cas d'erreur

        if ($transactionActive) {
            mysqli_rollback($conn);
            $transactionActive = false;
        }

        error_log(
            "ERREUR ACHAT DEVISE : " . $e->getMessage()
        );

        echo "<script>
            alert(" .
            json_encode(
                "Erreur lors de l'achat : " . $e->getMessage()
            ) .
            ");
        </script>";

        $save = false;
    }

    // ==================================================
    // 5. REDIRECTION ET FACTURE
    // ==================================================

    if ($save) {

        $idAchat = $Regiment;

        echo "
        <script>
            window.open(
                '../pdf/facture_a_devise.php?Id=" .
                rawurlencode($idAchat) .
                "',
                '_blank'
            );

            window.location.href = '_a_devise.php';
        </script>
        ";
    }
}

?>


<body>

 <?php
        include "../includes/aside.php";
        $page = "_achat_devise";
        include "../includes/nav_devise.php";
        ?>

        <div class="container_devise">
            <div class="section">
                  <div class="modal-devise" id="modalClient">
                    <div class="modal-content-devise"   >
                        <span class="close" onclick="fermerModal()">
                            &times;
                        </span>

                        <h3>Liste des clients</h3>
                        <div class="barre_recherche">
                            <input type="text" class="rechercheClient" id="rechercheClientDevise" placeholder="Rechercher un client..." onkeyup="filtrerClientDevise()">
                        </div>
                        <br>
                        <div class="table-responsive-devise">
                            <table border="1" class="table-client" id="tableClientDevise">

                                <tr>
                                    <th>Prenom et Nom</th>
                                    <th>Solde</th>
                                </tr>

                                    <?php while($row = mysqli_fetch_assoc($result)) { ?>

                                    <tr onclick='selectionnerClientDevise(
                                    <?php echo json_encode($row["Numero"]); ?>,
                                    <?php echo json_encode($row["Prenom"]." ".$row["Nom"]." ".$row["Telephone"]); ?>,
                                    <?php echo json_encode($row["Id"]); ?>,
                                    <?php echo json_encode($row["Solde"]); ?>
                                         )'>

                                    <td><?php echo $row['Prenom'] . ' ' . $row['Nom']. ' - ' . $row['Telephone']; ?></td>

                                    <td><?php echo number_format($row['Solde'], 0, ',', ' '); ?></td>

                                    </tr>

                                    <?php } ?>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="field_groupe">
                        <div class="btn-choisir">
                            <button type="button" class="btn_choisir_devise" onclick="ouvrirModal()">Choisir client</button>
                        </div>
                    <form action="#" method="post" id="form-client"  autocomplete="off">
                       
                            <input type="hidden" name="txtIdClient" id="txtIdClient" value="<?php echo $client_data['Id'] ?? ''; ?>">
                            <input type="hidden" name="txtSolde" id="txtSolde" value="<?php echo $client_data['Solde'] ?? ''; ?>">
                            <input type="hidden" name="txtSoldeCaisse" id="txtSoldeCaisse" value="<?php echo $caisse_data['Solde'] ?? ''; ?>">
                            <div class="input_field_groupe1">
                                <div class="lbl-fiel">
                                    <label class="lbl">Rgmt:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
                                    <input type="text" class="rgmtDevise" name="txtRegiment" id="txtRegiment" value="<?= htmlspecialchars($_GET['txtRegiment'] ?? '', ENT_QUOTES, 'UTF-8') ?>" readonly>
                                </div>

                        
                                <div class="lbl-fiel">
                                    <label class="lbl">Date:&nbsp;&nbsp;&nbsp;</label>
                                    <input type="text" name="txtDate" class="txtDateDevise" id="txtDate" value="<?php echo date('d/m/Y'); ?>" readonly><br>
                                    <input type="hidden" name="txtHeure" class="txtHeure" id="txtHeure" readonly> 
                                </div>
                            </div>
                            <div class="input_field_groupe2">
                                <div class="lbl-fiel">
                                    <label class="lbl">N° Compte:&nbsp;&nbsp;&nbsp; </label>
                                    <input type="text" class="compte" name="txtCompte" id="txtCompte" value="<?php echo $client_data['Numero'] ?? ''; ?>" readonly>
                                </div>
                                <div class="lbl-fiel">
                                    <label class="lbl">Nom Client: &nbsp;&nbsp; </label>
                                    <input type="text" class="nomcomplet" name="txtNomComplet" id="txtNomComplet" value="<?php echo ($client_data['Prenom'] ?? '') . ' ' . ($client_data['Nom'] ?? ''). ' ' . ($client_data['Telephone'] ?? ''); ?>"  readonly>
                                </div>
                                <div class="lbl-fiel">
                                    <label class="lbl">Rep - Client:&nbsp;&nbsp;&nbsp; </label>
                                    <input type="text" class="repClient" name="txtRepClient" id="txtRepClient"  value="<?php echo ($client_data['Prenom'] ?? '') . ' ' . ($client_data['Nom'] ?? ''). ' ' . ($client_data['Telephone'] ?? ''); ?>">
                                </div>
                                <div class="lbl-fiel">
                                    <label class="lbl">Montant USD:</label>
                                    <input type="text" class="montantUSD" name="txtMontantUSD" id="txtMontantUSD" oninput="calculerDHS()" >
                                </div>
                                <div class="lbl-fiel">
                                    <label class="lbl">Taux Devise:&nbsp;&nbsp;&nbsp;</label>
                                    <input type="text" class="tauxdevise" name="txtTaux" id="txtTaux" oninput="calculerCFA()" >
                                </div>
                                <div class="lbl-fiel">
                                    <label class="lbl">Montant XOF:</label>
                                    <input type="text" class="montantCFA" name="txtMontantCFA" id="txtMontantCFA" >
                                </div>
                                <div class="lbl-fiel">
                                    <label class="lbl">Montant DHS:</label>
                                    <input type="text" class="montantDHS" name="txtMontantDHS" id="txtMontantDHS" >
                                </div>
                                
                                <div class="btn-valider-devise">
                                    <button type="submit"  class="btn_valider" name="btn_valider_devise" id="btn_valider_devise" readonly> EFFECTUER ACHAT</button>
                                </div>

                            </div>

                    
                    </form>
            </div>
        </div>
    
</body>