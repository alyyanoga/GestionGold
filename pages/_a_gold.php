<?php
require_once __DIR__ . '/../includes/session_check.php';


    include "../includes/header.php";
    include(__DIR__ . "/../functions/functions.php");
    include "../includes/aside.php";


  function cleanNumber($value) {
     $value = str_replace([' ', "\u{00A0}"], '', $value);
    $value = str_replace(',', '.', $value);
    return number_format((float)$value, 2, '.', '');
}

    $user = ($_SESSION['Prenom'] ?? '') . " " . ($_SESSION['Nom'] ?? '');
    $company_id = company_id_actuelle();

    
      /*---INITIALISATION----*/
    $Regiment= dernier_numero_regiment($conn);
    date_default_timezone_set('Africa/Bamako');
    $heure = date('H:i:s');
    $date = date('d/m/Y');
   

    /* TOUJOURS charger les clients pour Modal */

    $sql = "SELECT * FROM clients WHERE company_id = $company_id";
    $result = mysqli_query($conn, $sql);

      /* Charger les donnée Table Brouillons pour Modal */
    $sql_brouillon = "SELECT * FROM brouillon_achat_or WHERE company_id = $company_id ORDER BY Id DESC";
    $result_brouillon = mysqli_query($conn, $sql_brouillon);


    $client_data = null;
    $result2 = null;

   if (isset($_GET['txtIdClient']) && !empty($_GET['txtIdClient'])) {

    $Id_client = $_GET['txtIdClient'];

    /* RECUPERATION DES DONNEES CLIENT */

    $sqlClient = "SELECT * FROM clients
                  WHERE Id = '$Id_client' AND company_id = $company_id";

    $resClient = mysqli_query($conn, $sqlClient);

    $client_data = mysqli_fetch_assoc($resClient);
    
    /* RECUPERER LE SOLDE DE LA CAISSE */

    $sqlCaisse = "SELECT * FROM caisse WHERE company_id = $company_id LIMIT 1";

    $resCaisse = mysqli_query($conn, $sqlCaisse);

    $caisse_data = mysqli_fetch_assoc($resCaisse);
    }

    /* FAIRE LE DEPOT OR DANS LE COMPTE CLIENT */


if (isset($_POST['btn_finale_achat'])) {

    // =====================================================
    // 1. RECUPERATION DES DONNEES
    // =====================================================

    $company_id = (int) company_id_actuelle();

    $Date = $_POST['txt_Date'] ?? '';
    $Compte = $_POST['txt_numero'] ?? '';
    $Client = $_POST['txt_Client'] ?? '';
    $R_client = $_POST['txt_Val_Rep_client'] ?? '';

    $Base = cleanNumber($_POST['txt_Base'] ?? 0);
    $Prix = cleanNumber($_POST['txt_Prix'] ?? $_POST['txt_Base'] ?? 0);

    $Quantite = cleanNumber($_POST['txt_Quantite'] ?? 0);
    $PoidsEau = cleanNumber($_POST['txt_PoidsEau'] ?? 0);

    $Carat = cleanNumber($_POST['txt_Carat'] ?? 0);
    $Densite = cleanNumber($_POST['txt_Densite'] ?? 0);

    $Montant = cleanNumber($_POST['txt_Montant'] ?? 0);
    $Montant_depot = $Montant;

    $Mouvement = $_POST['txt_Mouvement'] ?? 'DEPOT OR';

    // Ces valeurs POST ne seront plus utilisées
    // pour calculer les nouveaux soldes.
    $Ancien_solde = cleanNumber($_POST['txt_solde_client'] ?? 0);
    $Ancien_solde_caisse = cleanNumber($_POST['txt_solde_caisse'] ?? 0);

    $Regiment = $_POST['txt_Rgmt'] ?? '';
    $Id_client = (int) ($_POST['txt_id_client'] ?? 0);

    $Nom_R_client = $R_client;

    $Nature = "DEPOT OR";
    $Transactions = $Nature;

    $Utilisateur = ($_SESSION['Prenom'] ?? '') . " " .
                   ($_SESSION['Nom'] ?? '');

    $Type_operation = $_POST['txt_type_operation'] ?? '';

    // =====================================================
    // 2. INITIALISATION
    // =====================================================

    $save02 = true;
    $save1 = false;
    $save2 = false;
    $save3 = true;
    $save_stock = false;
    $save_caisse = true;
    $save5 = true;

    $save = false;

    $transactionActive = false;

    try {

        if ($company_id <= 0) {
            throw new Exception("Entreprise non identifiée.");
        }

        if ($Id_client <= 0) {
            throw new Exception("Identifiant du client invalide.");
        }

        // =================================================
        // 3. DEMARRAGE DE LA TRANSACTION
        // =================================================

        if (!mysqli_begin_transaction($conn)) {
            throw new Exception("Impossible de démarrer la transaction.");
        }

        $transactionActive = true;

        // =================================================
        // 4. VERROUILLAGE ET LECTURE DU SOLDE CLIENT
        // =================================================

        $sqlClient = "
            SELECT Solde
            FROM clients
            WHERE Id = ?
            AND company_id = ?
            FOR UPDATE
        ";

        $stmtClient = mysqli_prepare($conn, $sqlClient);

        if (!$stmtClient) {
            throw new Exception(
                "Erreur préparation verrou client : " . mysqli_error($conn)
            );
        }

        mysqli_stmt_bind_param(
            $stmtClient,
            "ii",
            $Id_client,
            $company_id
        );

        if (!mysqli_stmt_execute($stmtClient)) {
            $erreur = mysqli_stmt_error($stmtClient);
            mysqli_stmt_close($stmtClient);

            throw new Exception("Erreur lecture client : " . $erreur);
        }

        $resultClient = mysqli_stmt_get_result($stmtClient);
        $rowClient = mysqli_fetch_assoc($resultClient);

        mysqli_stmt_close($stmtClient);

        if (!$rowClient) {
            throw new Exception(
                "Client introuvable dans cette entreprise."
            );
        }

        // Véritable ancien solde enregistré dans MySQL
        $Ancien_solde = (float) $rowClient['Solde'];

        // Calcul effectué à partir du solde verrouillé
        $nouveau_solde = $Ancien_solde + $Montant_depot;

        // =================================================
        // 5. ENREGISTREMENT DE L'ENGAGEMENT
        // =================================================

        if ($Mouvement == "Engagement") {

            $save02 = faire_depot_or_engagement(
                $Date,
                $Compte,
                $Client,
                $R_client,
                $Base,
                $Quantite,
                $PoidsEau,
                $Densite,
                $Carat,
                $Prix,
                $Montant,
                $Mouvement,
                $Regiment,
                $Id_client,
                $Utilisateur
            );

            if (!$save02) {
                throw new Exception(
                    "Impossible d'enregistrer l'engagement."
                );
            }
        }

        // =================================================
        // 6. CAS DU CLIENT DIRECT
        // =================================================

        if ($Client == "CLIENT DIRECT") {

            $Montant_retrait = $Montant_depot;

            // ---------------------------------------------
            // DEPOT DANS LE COMPTE CLIENT
            // ---------------------------------------------

            $soldeClient = $nouveau_solde;

            $save1 = faire_depot_or(
                $Date,
                $Compte,
                $Client,
                "DEPOT OR / " . $R_client,
                $Prix,
                $Quantite,
                $Montant_depot,
                0,
                $soldeClient,
                $Transactions,
                $Regiment,
                $Id_client,
                $Utilisateur,
                $Nature,
                $Nom_R_client
            );

            if (!$save1) {
                throw new Exception("Erreur enregistrement dépôt OR.");
            }

            // ---------------------------------------------
            // DEPOT DANS LE STOCK OR
            // ---------------------------------------------

            $save_stock = faire_stock_depot_or(
                $Date,
                $Compte,
                $Client,
                "DEPOT OR / " . $R_client,
                $Prix,
                $Quantite,
                $Montant_depot,
                0,
                $soldeClient,
                $Transactions,
                $Regiment,
                $Id_client,
                $Utilisateur,
                $Nature,
                $Nom_R_client
            );

            if (!$save_stock) {
                throw new Exception("Erreur enregistrement stock OR.");
            }

            // ---------------------------------------------
            // RETRAIT ARGENT
            // ---------------------------------------------

            $soldeClient -= $Montant_retrait;

            $save2 = modifier_solde_client(
                $Id_client,
                $soldeClient
            );

            if (!$save2) {
                throw new Exception("Erreur mise à jour solde client.");
            }

            $save3 = faire_retrait(
                $Date,
                $Compte,
                $Client,
                "RETRAIT ARGENT / " . $R_client,
                0,
                0,
                0,
                $Montant_retrait,
                $soldeClient,
                "RETRAIT ARGENT",
                $Regiment,
                $Id_client,
                $Utilisateur,
                "RETRAIT ARGENT CLIENT DIRECT",
                $Nom_R_client
            );

            if (!$save3) {
                throw new Exception("Erreur enregistrement retrait.");
            }

            // ---------------------------------------------
            // VERROUILLAGE ET LECTURE DE LA CAISSE
            // ---------------------------------------------

            $sqlCaisse = "
                SELECT Id, Solde
                FROM caisse
                WHERE company_id = ?
                ORDER BY Id ASC
                FOR UPDATE
            ";

            $stmtCaisse = mysqli_prepare($conn, $sqlCaisse);

            if (!$stmtCaisse) {
                throw new Exception(
                    "Erreur préparation verrou caisse : " . mysqli_error($conn)
                );
            }

            mysqli_stmt_bind_param(
                $stmtCaisse,
                "i",
                $company_id
            );

            if (!mysqli_stmt_execute($stmtCaisse)) {
                $erreur = mysqli_stmt_error($stmtCaisse);
                mysqli_stmt_close($stmtCaisse);

                throw new Exception("Erreur lecture caisse : " . $erreur);
            }

            $resultCaisse = mysqli_stmt_get_result($stmtCaisse);

            $rowCaisse = mysqli_fetch_assoc($resultCaisse);
            $deuxiemeCaisse = mysqli_fetch_assoc($resultCaisse);

            mysqli_stmt_close($stmtCaisse);

            if (!$rowCaisse) {
                throw new Exception("Aucune caisse trouvée pour cette entreprise.");
            }

            if ($deuxiemeCaisse) {
                throw new Exception(
                    "Plusieurs lignes de caisse existent pour cette entreprise. Vérification nécessaire."
                );
            }

            // Véritable solde caisse lu dans MySQL
            $Ancien_solde_caisse = (float) $rowCaisse['Solde'];

            // Nouveau solde caisse
            $soldeCaisse = $Ancien_solde_caisse - $Montant_retrait;

            // ---------------------------------------------
            // MISE A JOUR DU SOLDE CAISSE
            // ---------------------------------------------

            $save_caisse = modifier_solde_caisse($soldeCaisse);

            if (!$save_caisse) {
                throw new Exception("Erreur mise à jour solde caisse.");
            }

            // ---------------------------------------------
            // HISTORIQUE CAISSE
            // ---------------------------------------------

            $save5 = ajout_caisse(
                $Date,
                $Client . "/ " . $Nom_R_client,
                0,
                $Montant_retrait,
                $soldeCaisse,
                "ACHAT OR",
                $Utilisateur
            );

            if (!$save5) {
                throw new Exception("Erreur enregistrement historique caisse.");
            }

            $save = true;

        } else {

            // =================================================
            // 7. CAS DES AUTRES CLIENTS
            // =================================================

            $Montant_retrait = 0;

            // Mise à jour du solde client
            $save1 = modifier_solde_client(
                $Id_client,
                $nouveau_solde
            );

            if (!$save1) {
                throw new Exception("Erreur mise à jour solde client.");
            }

            // Dépôt OR
            $save2 = faire_depot_or(
                $Date,
                $Compte,
                $Client,
                "DEPOT OR",
                $Prix,
                $Quantite,
                $Montant_depot,
                0,
                $nouveau_solde,
                $Transactions,
                $Regiment,
                $Id_client,
                $Utilisateur,
                $Nature,
                $Nom_R_client
            );

            if (!$save2) {
                throw new Exception("Erreur enregistrement dépôt OR.");
            }

            // Stock OR
            $save_stock = faire_stock_depot_or(
                $Date,
                $Compte,
                $Client,
                "DEPOT OR",
                $Prix,
                $Quantite,
                $Montant_depot,
                0,
                $nouveau_solde,
                $Transactions,
                $Regiment,
                $Id_client,
                $Utilisateur,
                $Nature,
                $Nom_R_client
            );

            if (!$save_stock) {
                throw new Exception("Erreur enregistrement stock OR.");
            }

            $save = true;
        }

        // =================================================
        // 8. SUPPRESSION DU BROUILLON
        // =================================================

        $id_op = (int) ($_POST['txt_id_op'] ?? 0);

        if ($id_op > 0) {

            $sqlDel = "
                DELETE FROM brouillon_achat_or
                WHERE Id = ?
                AND company_id = ?
            ";

            $stmtDel = mysqli_prepare($conn, $sqlDel);

            if (!$stmtDel) {
                throw new Exception(
                    "Erreur préparation DELETE : " . mysqli_error($conn)
                );
            }

            mysqli_stmt_bind_param(
                $stmtDel,
                "ii",
                $id_op,
                $company_id
            );

            if (!mysqli_stmt_execute($stmtDel)) {
                $erreur = mysqli_stmt_error($stmtDel);
                mysqli_stmt_close($stmtDel);

                throw new Exception("Erreur DELETE : " . $erreur);
            }

            mysqli_stmt_close($stmtDel);
        }

        // =================================================
        // 9. VALIDATION DEFINITIVE
        // =================================================

        if (!$save) {
            throw new Exception(
                "Une ou plusieurs opérations n'ont pas été enregistrées."
            );
        }

        mysqli_commit($conn);
        $transactionActive = false;

        // =================================================
        // 10. REDIRECTION
        // =================================================

        if ($Client == "CLIENT DIRECT") {

            echo "
            <script>
                window.open(
                    '../pdf/facture_retrait_client_direct.php?Id=" .
                    urlencode($Regiment) .
                    "&Nature=" .
                    urlencode("RETRAIT ARGENT CLIENT DIRECT") .
                    "',
                    '_blank'
                );

                window.location = '_a_gold.php';
            </script>
            ";

        } else {

            echo "<script>window.location='_a_gold.php';</script>";
        }

        exit;

    } catch (Throwable $e) {

        if ($transactionActive) {
            mysqli_rollback($conn);
        }

        error_log(
            "Erreur btn_finale_achat : " . $e->getMessage()
        );

        echo "<script>
            alert(" . json_encode(
                "Échec de l'enregistrement : " . $e->getMessage()
            ) . ");
        </script>";
    }
}


    
    ?>

<body>
       

     <?php
     $page = "_a_gold";
     include "../includes/nav_gold.php";
     ?>
    <div class="container_gold">
        <form action="" method="post" autocomplete="off">
            <div class="header_content">
                <div class="btn_client_gold">
                    <button type="submit" name="btn_choisir_client" class="btn_choisir_client" id="btn_choisir_client" onclick="ouvrirModal(); return false;"> Choisir Client</button>
                </div>
            <div class="content_input">
                    <input type="hidden" name="txtUser" id="txtUser" value="<?php echo $user; ?>">
                    <input type="hidden" name="txtIdClient" id="txtIdClient" value="<?php echo $client_data['Id'] ?? ''; ?>">
                     <input type="hidden" name="txt_prix_unitaire" id="txt_prix_unitaire" >
                    <input type="hidden" name="txtSoldeClient" id="txtSoldeClient" value="<?php echo $client_data['Solde'] ?? ''; ?>">
                    <input type="hidden" name="txtSoldeCaisse" id="txtSoldeCaisse" value="<?php echo $caisse_data['Solde'] ?? ''; ?>">
                <div class="input_one">
                    <label for="" class="lbl_compte"> N° Compte</label>
                    <input type="text" name="txt_numero_compte" class="numero_compte" id="numero_compte" value="<?php echo $client_data['Numero'] ?? ''; ?>" readonly><br>
                    <label for="" class="lbl_client"> Client</label>
                    <input type="text" name="txt_nom_client" class="nom_client" id="nom_client" value="<?php echo ($client_data['Prenom'] ?? '') . ' ' . ($client_data['Nom'] ?? ''). ' ' . ($client_data['Telephone'] ?? ''); ?>" readonly>
                    <label for="" class="lbl_date"> Date</label>
                    <input type="text" name="txt_date" class="date" id="date" value="<?php echo $date ?>" readonly>
                    
                </div>
                <div class="input_two">
                     <label for="" class="lbl_rep_client"> Representant Client</label>
                     <input type="text" name="txt_rep_client" class="rep_client" id="rep_client" value="<?php echo ($client_data['Prenom'] ?? '') . ' ' . ($client_data['Nom'] ?? ''). ' ' . ($client_data['Telephone'] ?? ''); ?>" ><br>
                    <label for="" class="lbl_regiment"> Rgmt:</label>
                    <input type="text" name="txt_rgmt" class="rgmt" id="rgmt" value="" readonly><br>
                     <select name="txt_type_operation" id="type_operation" class="type_operation">
                                <option value="" selected disabled>choisir</option>
                                <option value="Achat">Achat</option>
                                <option value="Depot">Depot</option>
                                <option value="Engagement">Engagement</option>
                                <option value="Ecart">Ecart</option>
                                <option value="Achat B51">Achat B51</option>
                                <option value="Achat B55">Achat B55</option>
                    </select>
                </div>
            </div>
               
            </div>
            <div class="middle_content">
                <div class="middle_content_table">
                <br><br>
            <table border="1" class="table_gold">

                <thead>
                    <tr>
                        <th>Base</th>
                        <th>Poids Air</th>
                        <th>Poids Eau</th>
                        <th>Densité</th>
                        <th>Carat</th>
                        <th>Montant</th>
                    </tr>
                </thead>

                <tbody id="tableauTransaction"></tbody>

            </table>
                </div>
        

                <div class="middle_content_side">
                    <button type="button" name="btn_creer" class="btn_creer" id="btn_creer" disabled onclick="active_input()"; return false;> Créer</button><br>
                    <button type="submit" name="btn_brouillon" class="btn_brouillon" id="btn_brouillon"  onclick="ouvrirModalBrouillon(); return false;"> Brouillons</button>
                    <div class="img_content">
                        <img src="../assets/Icone/lingot-dor.png" alt="" srcset="" width="110px">
                    </div>
                    <input type="text" class="txt_numero_barre" name="numero_barre" id="numero_barre" value="0" readonly >
                    <label for="" class="title_solde">SOLDE CLIENT</label><br>
                    <input type="text" class="txt_solde_client" name="solde_client" id="solde_client"value="<?php echo number_format($client_data['Solde'] ?? 0, 0, ',', ' '); ?>" readonly >
                </div>
            </div>         
            <hr class="hr">
            <div class="footer_content">
                <div class="section_one">
                    <div class="input_one">
                        <label for="">Base</label><br>
                        <input type="text" name="txt_base" class="base" id="base" disabled  ><br>
                    </div>
                    <div class="input_two">
                        <label for="">Poids Air</label><br>
                        <input type="text" name="txt_poids_air" class="poids_air" id="poids_air" disabled ><br>
                    </div>
                    <div class="input_three">
                        <label for="">Poids Eau</label><br>
                        <input type="text" name="txt_poids_eau" class="poids_eau" id="poids_eau" disabled ><br>
                    </div>
                    <div class="input_four">
                        <label for="">Densité</label><br>
                        <input type="text" name="txt_densite" class="densite" id="densite"  readonly ><br>
                    </div>
                    <div class="input_five">
                        <label for="">Carat</label><br>
                        <input type="text" name="txt_carat" class="carat" id="carat" disabled ><br>
                    </div>
                    <div class="input_six">
                        <label for="">Montant</label><br>
                        <input type="text" name="txt_montant" class="achat_gold_montant" id="achat_gold_montant" readonly><br>
                    </div>
                    <div class="input_seven">
                        <div class="btn-plus">
                            <button type="button" class="btn_plus" id="btn_plus">
                                    <i class="bi bi-plus-circle-fill"></i>
                            </button>
                        </div>
                        <div class="groupe_btn">

                            <button type="button" name="btn_valide_achat" class="btn_valide_gold" id="btn_valide_achat"> Valider</button>
                            <button type="button" name="btn_affiche_achat" class="btn_affiche_gold" id="btn_affiche_achat"> Afficher</button>
                        </div>
                    </div>
                </div>

                <div class="section_two">
                    <label for="" class="lbl_sous_totaux">SOUS-TOTAUX</label>
                    <div class="input_section_two">
                        <input type="text" name="txt_base_montant" class="base_montant" id="base_montant" readonly >
                        <input type="text" name="txt_poids_air_montant" class="poids_air_montant" id="poids_air_montant" readonly >
                        <input type="text" name="txt_poids_eau_montant" class="poids_eau_montant" id="poids_eau_montant" readonly >
                        <input type="text" name="txt_densite_montant" class="densite_montant" id="densite_montant" readonly >
                        <input type="text" name="txt_carat_montant" class="carat_montant" id="carat_montant" readonly >
                        <input type="text" name="txt_somme_montant" class="somme_montant" id="somme_montant" readonly >
                    </div>
                </div>
            </div>
        </form>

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

                   <tr class="select_client" onclick="selectionnerClientGold(
                    '<?php echo $row['Prenom'] . ' ' . $row['Nom']. ' ' . $row['Telephone']; ?>',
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

        <!-- MODAL BROUILLON -->

        <div class="modalBrouillon" id="modalBrouillon">

            <div class="modal-content-brouillon"   >
        
                <span class="close-brouillon" onclick="fermerModalBrouillon()">
                    &times;
                </span> <br><br>
                 <h2>TABLEAU DE BROUILLON ACHAT OR</h2>
                <div class="table-responsive-brouillon">
                    <table border="1" class="table_brouillon" id="table">

                        <thead>
                            <tr>
                                <th>Id</th>
                                <th>Date</th>
                                <th>N° Compte</th>
                                <th>Client</th>
                                <th>Rep. Client</th>
                                <th>Quantité</th>
                                <th>Base</th>
                                <th>Montant</th>
                                <th>Mouvement</th>
                                <th>Regiment</th>
                                <th>PoidsEau</th>
                                <th>Densite</th>
                                <th>Carat</th>
                                <th>Agent</th>
                            </tr>
                        </thead>

                        <tbody id="tbodyBrouillon">

                            <?php while($row = mysqli_fetch_assoc($result_brouillon)) { ?>

                            <tr class="select_client" onclick="selectionnerBrouillon(
                                '<?= $row['Id'] ?? '' ?>',
                                '<?= date('d/m/Y', strtotime($row['Dates'])) ?? '' ?>',
                                '<?= $row['CompteClient'] ?? '' ?>',
                                '<?= $row['ClientFournisseur'] ?? '' ?>',
                                '<?= $row['RepClientFournisseur'] ?? '' ?>',
                                '<?= $row['Quantites'] ?? '' ?>',
                                '<?= $row['Bases'] ?? '' ?>',
                                '<?= $row['Montants'] ?? '' ?>',
                                '<?= $row['Mouvements'] ?? '' ?>',
                                '<?= $row['Rgmt'] ?? '' ?>',
                                 '<?= $row['PoidsEau'] ?? '' ?>',
                                  '<?= $row['Densite'] ?? '' ?>',
                                   '<?= $row['Carat'] ?? '' ?>',
                                '<?= $row['Agents'] ?? '' ?>',
                                '<?= $row['idClient'] ?? '' ?>'
                            )">
                                <td><?= $row['Id'] ?? '' ?></td>
                                <td><?= $row['Dates'] ?? '' ?></td>
                                <td><?= $row['CompteClient'] ?? '' ?></td>
                                <td><?= $row['ClientFournisseur'] ?? '' ?></td>
                                <td><?= $row['RepClientFournisseur'] ?? '' ?></td>
                                <td><?= number_format($row['Quantites']  ?? 0, 2, ',', ' ') ?></td>
                                <td><?= number_format((float)($row['Bases'] ?? 0), 0, ',', ' ') ?></td>
                                <td><?= number_format($row['Montants'] ?? 0, 0, ',', ' ') ?></td>
                                <td><?= $row['Mouvements'] ?? '' ?></td>
                                <td><?= $row['Rgmt'] ?? '' ?></td>
                                <td><?= $row['PoidsEau'] ?? '' ?></td>
                                 <td><?= $row['Densite'] ?? '' ?></td>
                                <td><?= $row['Carat'] ?? '' ?></td>
                                <td><?= $row['Agents'] ?? '' ?></td>

                            </tr>

                            <?php } ?>

                        </tbody>

                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL VALIDATION FINALE -->

        <div class="modalValidation" id="modalValidation">

            <div class="modal-content-validation"   >
        
                <span class="close-validation" onclick="fermerModalValidation()">
                    &times;
                </span> <br><br>
                <form action="" method="post">
                    <div class="content-validation">
                        <div class="input-content-validation">
                             <input type="hidden" class="numero" name="txt_numero" id="txt_numero" readonly>
                              <input type="hidden" class="id_client" name="txt_id_client" id="txt_id_client" readonly>
                             <input type="hidden" class="solde_client" name="txt_solde_client" id="txt_solde_client" readonly>
                            <input type="hidden" class="solde_caisse" name="txt_solde_caisse" id="txt_solde_caisse" readonly>
                            <input type="hidden" class="id_op" name="txt_id_op" id="txt_id_op" readonly >

                            <div class="input-content-validation-one">
                                <label for="">Operation Effectuée par :</label>
                                <input type="text" class="User" name="txt_User" id="txt_User" readonly>
                            </div>
                            <div class="input-content-validation-two">
                                <label for="">Date :</label>
                                <input type="text" class="Date" name="txt_Date" id="txt_Date" readonly> &nbsp;
                                 <label for="" class="lblFacture">N° Facture :</label>
                                <input type="text" class="Rgmt" name="txt_Rgmt" id="txt_Rgmt" readonly>
                            </div>
                            <div class="input-content-validation-three">
                                <label for="">Mouvement :</label>
                                <input type="text" class="Mouvement" name="txt_Mouvement" id="txt_Mouvement" readonly>
                            </div>
                            <div class="input-content-validation-four">
                                <label for="">Nom Client :</label>
                                <input type="text" class="Nom_client" name="txt_Client" id="txt_Client" readonly>
                            </div>
                            <div class="input-content-validation-five">
                                <label for="">Representant Client :</label>
                                <input type="text" class="Rep_client" name="txt_Val_Rep_client" id="txt_Rep_client" readonly>
                            </div>
                            <div class="input-content-validation-six">
                                <label for="">Base :</label>
                                <input type="text" class="Base" name="txt_Base" id="txt_Base" readonly>
                            </div>
                            <div class="input-content-validation-seven">
                                <label for="">Quantité :</label>
                                <input type="text" class="Quantite" name="txt_Quantite" id="txt_Quantite" readonly>
                                <input type="text" class="PoidsEau" name="txt_PoidsEau" id="txt_PoidsEau" readonly>
                                 <input type="text" class="Carat" name="txt_Carat" id="txt_Carat" readonly>
                                  <input type="text" class="Densite" name="txt_Densite" id="txt_Densite" readonly>
                            </div>
                             <div class="input-content-validation-eight">
                                <label for="">Montant :</label>
                                <input type="text" class="Montant" name="txt_Montant" id="txt_Montant" readonly>
                                <label for="">CFA</label>
                            </div>
                            <div class="input-content-validation-nine">
                                <button type="submit" name="btn_finale_achat" class="btn_finale_achat" id="btn_finale_achat"> Valider</button>
                            </div>
                        </div>
                        <div class="btn-content-modif-supprimer">
                            <div class="btn_supprimer_validation">
                                <button type="button" name="btn_supprimer_achat" class="btn_supprimer_achat" id="btn_supprimer_achat"> Supprimer</button>
                            </div>
                            <div class="btn_modifier_validation">
                                <button type="button" name="btn_modif_achat" class="btn_modif_achat" id="btn_modif_achat"> Modifier</button>
                            </div>
                        </div>
                        
                    </div>
                </form>
            </div>
        </div>
    </div>
    
</body>

<script>
window.addEventListener("pagehide", function () {

    const donnees = new FormData();

    navigator.sendBeacon(
        "../functions/vider_temptransactionor.php",
        donnees
    );

});
</script>