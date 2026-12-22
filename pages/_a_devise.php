<?php
require_once __DIR__ . '/../includes/session_check.php';

include "../includes/header.php";
include(__DIR__ . "/../functions/functions.php");

    /*---INITIALISATION----*/
    $Regiment= dernier_numero_regiment($conn);
    date_default_timezone_set('Africa/Bamako');
    $heure = date('H:i:s');

    //* Charger uniquement les clients de l'entreprise connectée */

$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Erreur : entreprise non identifiée.");
}

$sql = "SELECT * FROM clients WHERE company_id = ? ORDER BY Id DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

    /* RECUPERATION DES DONNEES CLIENT */

if (isset($_GET['txtIdClient']) && !empty($_GET['txtIdClient'])) {

    $Id_client = (int) $_GET['txtIdClient'];
    $company_id = (int)($_SESSION['company_id'] ?? 0);

    $sqlClient = "SELECT * FROM clients
                  WHERE Id = ?
                  AND company_id = ?";

    $stmtClient = mysqli_prepare($conn, $sqlClient);

    mysqli_stmt_bind_param($stmtClient, "ii", $Id_client, $company_id);

    mysqli_stmt_execute($stmtClient);

    $resClient = mysqli_stmt_get_result($stmtClient);

    $client_data = mysqli_fetch_assoc($resClient);
}

     /* INSERER L'ACHAT DEVISE DANS LE COMPTE CLIENT */
if (isset($_POST['btn_valider_devise'])) {

    $Date = $_POST['txtDate'] ?? '';
    $Compte = $_POST['txtCompte'] ?? '';
    $Client = $_POST['txtNomComplet'] ?? '';
    $R_client = $_POST['txtRepClient'] ?? '';
    $Prix =$_POST['txtTaux'] ?? '';
    $Quantite = str_replace(' ', '', $_POST['txtMontantUSD'] ?? '');
   $Montant_depot = str_replace(' ', '', $_POST['txtMontantCFA']);
    $Montant_retrait = "0";
    $Ancien_solde  =  str_replace(' ', '', $_POST['txtSolde']);
    $Regiment = $_POST['txtRegiment'] ?? '';
    $Id_client = $_POST['txtIdClient'] ?? '';
    $Nature = "ACHAT DEVISE";
    $Transactions = $Nature;
    $Utilisateur = ($_SESSION['Prenom'] ?? '') . " " . ($_SESSION['Nom'] ?? '');
    $Nom_R_client = $_POST['txtRepClient'] ?? '';
    /*------RECUPERER L'ANCIEN SOLDE DE LA CAISSE-------*/
    $Ancien_solde_caisse  = (int) str_replace(' ', '', $_POST['txtSoldeCaisse']);

    /*----INSERTION DANS LA TABLE MOUVEMENT CAISE------*/

    $Debit = (int) str_replace(' ', '', $_POST['txtMontantCFA']);
    $Credit = "0";
    $Transaction = $Nature;   

    if (
        empty($Montant_depot)
    ) {

        echo "
        <script>
            alert('Veuillez remplir tous les champs !!!');
        </script>
        ";

    } else {
        $nouveau_solde = $Ancien_solde + $Montant_depot;
       // $nouveau_solde_caisse = $Ancien_solde_caisse + $Montant_depot;

        $save = modifier_solde_client($Id_client, $nouveau_solde);
      //  $save_caisse = modifier_solde_caisse($nouveau_solde_caisse);

        $save = faire_depot(
            $Date,
            $Compte,
            $Client,
            "ACHAT $$$ / ". $R_client,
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
        $save = ajout_regiments($Regiment);
        $idAchat = $Regiment;

         if ($save) {

         
            echo "
            <script>
            window.location='_a_devise.php';
            window.open('../pdf/facture_a_devise.php?Id=$idAchat');
            
            </script>
            ";
        
            $Regiment = dernier_numero_regiment($conn);

        } else {

            echo mysqli_error($conn);

        }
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
                                    <input type="text" class="rgmtDevise" name="txtRegiment" id="txtRegiment"  value="<?php echo sprintf("%04d", $Regiment); ?>" readonly>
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