

<?php
require_once __DIR__ . '/../includes/session_check.php';
    include "../includes/header.php";
    include "../includes/aside.php";
    include(__DIR__ . "/../functions/functions.php");

    ?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Engagement Or</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php
     $page = "_engagement_vente";
     include "../includes/nav_gold.php";

     $date = date('d/m/Y');
     $user = ($_SESSION['Prenom'] ?? '') . " " . ($_SESSION['Nom'] ?? '');

    /* TOUJOURS charger les clients pour Modal */
    $resClient = false;

    $company_id = (int) company_id_actuelle();

$sql = "SELECT c.*
        FROM clients AS c
        WHERE c.company_id = $company_id
        AND EXISTS (
            SELECT 1
            FROM table_engagement_vente AS e
            WHERE e.idClient = c.Id
            AND e.company_id = c.company_id
        )";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Erreur SQL : " . mysqli_error($conn));
}

   /* CHARGEMENT DES BROUILLONS */

$sql_brouillon = "SELECT *
                  FROM brouillon_vente_or
                  WHERE company_id = $company_id
                  ORDER BY Id DESC";

$result_brouillon = mysqli_query($conn, $sql_brouillon);

/* INITIALISATION */

$client_data = null;
$resOperations = null;
$caisse_data = null;

$Id_client = (int) ($_GET['txtIdClient'] ?? 0);

/* RECUPERATION DES INFORMATIONS DU CLIENT */

if ($Id_client > 0) {

    $sqlClient = "SELECT *
                  FROM clients
                  WHERE Id = $Id_client
                  AND company_id = $company_id
                  LIMIT 1";

    $resInfo = mysqli_query($conn, $sqlClient);

    if (!$resInfo) {
        die("Erreur récupération client : " . mysqli_error($conn));
    }

    $client_data = mysqli_fetch_assoc($resInfo);

    /* RECUPERATION DES OPERATIONS DU CLIENT */

    $sqlOperations = "SELECT *
                      FROM table_engagement_vente
                      WHERE idClient = $Id_client
                      AND company_id = $company_id
                      ORDER BY Id DESC";

    $resOperations = mysqli_query($conn, $sqlOperations);

    if (!$resOperations) {
        die("Erreur récupération opérations : " . mysqli_error($conn));
    }
}

/* RECUPERATION DU SOLDE DE LA CAISSE */

$sqlCaisse = "SELECT *
              FROM caisse
              WHERE company_id = $company_id
              LIMIT 1";

$resCaisse = mysqli_query($conn, $sqlCaisse);

if (!$resCaisse) {
    die("Erreur caisse : " . mysqli_error($conn));
}

$caisse_data = mysqli_fetch_assoc($resCaisse);
    
     ?>
<div class="container" id="container_engagement">

 <!-- MODAL -->

        <div class="modal" id="modalClientEngagementVente">

            <div class="modal-content">

                <span class="close" onclick="fermerModalEngagementVente()">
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

                   <tr class="select_client" onclick="selectionnerClientGoldEngagementVente(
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

    <!-- EN-TÊTE -->
    <div class="top-section">

         <div class="header_content">
                <div class="btn_client_gold">
                    <button type="submit" name="btn_choisir_client" class="btn_choisir_client" id="btn_choisir_client_engagement_vente" onclick="ouvrirModalEngagementVente(); return false;"> Choisir Client</button>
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
                    <label for="" class="lbl_client" > Client</label>
                    <input type="text" name="txt_nom_client" class="nom_client" id="nom_client" value="<?php echo ($client_data['Prenom'] ?? '') . ' ' . ($client_data['Nom'] ?? ''). ' ' . ($client_data['Telephone'] ?? ''); ?>" readonly>
                    <label for="" class="lbl_date"> Date</label>
                    <input type="text" name="txt_date" class="date"
                    id="date" value="<?php echo $date; ?>" readonly>
                    
                </div>
                <div class="input_two">
                     <label for="" class="lbl_rep_client"> Representant Client</label>
                     <input type="text" name="txt_rep_client" class="rep_client" id="rep_client" value="<?php echo ($client_data['Prenom'] ?? '') . ' ' . ($client_data['Nom'] ?? ''). ' ' . ($client_data['Telephone'] ?? ''); ?>" ><br>
                    <label for="" class="lbl_regiment"> Rgmt:</label>
                    <input type="text" name="txt_rgmt" class="rgmt" id="rgmt_engagement" value="" readonly><br>
                     
                </div>
            </div>
               
            </div>
    </div>

    <!-- ZONE DES OPÉRATIONS -->
    <div class="operations">

    <table class="table-operations">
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

        <tbody id="tableEngagementVente"></tbody>
    </table>
    </div>

   <!-- ENGAGEMENT BAMAKO -->
<div class="engagement-comparaison">
<section class="engagement" id="engagement_bko">

    <h2>ENGAGEMENT BAMAKO</h2>

    <div class="engagement-inputs_bko">

        <div class="champ">
            <label>Base</label>
            <input type="text" name="base_bamako" id="base_bamako" readonly>
        </div>

        <div class="champ">
            <label>Poids Air</label>
            <input type="text" name="poids_air_bamako" id="poids_air_bamako" readonly>
        </div>

        <div class="champ">
            <label>Poids Eau</label>
            <input type="text" name="poids_eau_bamako" id="poids_eau_bamako" readonly>
        </div>

        <div class="champ">
            <label>Densité</label>
            <input type="text" name="densite_bamako" id="densite_bamako" readonly>
        </div>

        <div class="champ">
            <label>Carat</label>
            <input type="text" name="carat_bamako" id="carat_bamako" value="0,00" readonly>
        </div>

        <div class="champ">
            <label>Montant</label>
            <input type="text" name="montant_bamako" id="montant_bamako" readonly>
        </div>

    </div>

</section>

<hr class="ligne1">

<!-- ENGAGEMENT DUBAI -->
<section class="engagement" id="engagement_dubai">

    <h2>ENGAGEMENT DUBAI</h2>

    <div class="engagement-inputs_dubai">

        <div class="champ">
            <label class="lblBase">Base</label>
            <input type="text" name="base_dubai" id="base_dubai" readonly>
        </div>

        <div class="champ">
            <label  class="lblPoidsAir">Poids Air</label>
            <input type="text" name="poids_air_dubai" id="poids_air_dubai">
        </div>

        <div class="champ">
            <label class="lblPoidsEau">Poids Eau</label>
            <input type="text" name="poids_eau_dubai" id="poids_eau_dubai" value="0" readonly>
        </div>

        <div class="champ">
            <label class="lblDensite">Densité</label>
            <input type="text" name="densite_dubai" id="densite_dubai" readonly>
        </div>

        <div class="champ">
            <label class="lblCarat">Carat</label>
            <input type="text" name="carat_dubai" id="carat_dubai">
        </div>

        <div class="champ">
            <label class="lblMontant">Montant</label>
            <input type="text" name="montant_dubai" id="montant_dubai" readonly>
        </div>

         <input type="hidden" id="difference_montant" readonly>
         <input type="hidden" name="id_operation" id="id_operation">

    </div>

</section>

    <hr class="ligne2">

   <!-- VALIDATION -->
<div class="validation">
    <button type="button" id="btn_valider_engagement_vente">
        VALIDER
    </button>
</div>

</div>
</div>


</body>
</html>
