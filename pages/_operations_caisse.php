<?php
require_once __DIR__ . '/../includes/session_check.php';

    include "../includes/header.php";
    include(__DIR__ . "/../functions/functions.php");
    include "../includes/aside.php";

    /*---INITIALISATION----*/
    $message  ="";
    date_default_timezone_set('Africa/Bamako');
    $heure = date('H:i:s');
    $date = date('d-m-Y');
    $result2 = null;

    $date_debut = $_GET['date_debut'] ?? '';
    $date_fin   = $_GET['date_fin'] ?? '';
  

    /* Charger uniquement la caisse de l'entreprise connectee */
    $company_id = (int) company_id_actuelle();
    if ($company_id <= 0) {
        die("Entreprise non identifiee. Veuillez vous reconnecter.");
    }

    $sql = "SELECT * FROM caisse WHERE company_id = $company_id";
    $result = mysqli_query($conn, $sql);

    /* Recuperer le solde de la caisse de l'entreprise connectee */
    $sqlCaisse = "SELECT * FROM caisse WHERE company_id = $company_id";
    $resCaisse = mysqli_query($conn, $sqlCaisse);

    $caisse_data = mysqli_fetch_assoc($resCaisse);
    

     /* FAIRE LE DEPOT ARGENT DANS LE COMPTE CLIENT */
    if (isset($_POST['btn_valider_caisse'])) {

    $typeOperation =  $_POST['typeOperation'];
       
   
    $Date = $_POST['txtDate'] ?? '';
    $Client = $_POST['txtMotif'] ?? '';
    $Debit = (int) str_replace(' ', '', $_POST['txtMontant']);
    $Credit = "0";
    $Transaction = $_POST['txtMotif'] ?? '';
    $Utilisateur = ($_SESSION['Prenom'] ?? '') . " " . ($_SESSION['Nom'] ?? '');
    /*------RECUPERER L'ANCIEN SOLDE DE LA CAISSE-------*/
    $Ancien_solde_caisse  = (int) str_replace(' ', '', $_POST['txtSoldeCaisse']);

      $nouveau_solde_caisse = $Ancien_solde_caisse + $Debit;
      if ($typeOperation=='Depot') {

         $save_caisse = modifier_solde_caisse($nouveau_solde_caisse);

        /*-----Insertion dans table Mouvement caisse*/

        $save = ajout_caisse(
            $Date,
            $Client,
            $Debit,
            $Credit,
            $nouveau_solde_caisse,
            $Transaction,
            $Utilisateur
        );

        if ($save) {

         
            echo "
            <script>
             alert('Operation effectuée avec succès');
            window.location='_operations_caisse.php';
            </script>
            ";
        
        } else {

            echo mysqli_error($conn);

        }

        
        } else if ($typeOperation=='Retrait') {
          $Debit = "0";
          $Credit = (int) str_replace(' ', '', $_POST['txtMontant']);
          /***SI OPTION CHOISIR EST RETRAIT  */
           $nouveau_solde_caisse = $Ancien_solde_caisse - $Credit;
  
           $save_caisse = modifier_solde_caisse($nouveau_solde_caisse);
  
          /*-----Insertion dans table Mouvement caisse*/
  
          $save = ajout_caisse(
              $Date,
              $Client,
              $Debit,
              $Credit,
              $nouveau_solde_caisse,
              $Transaction,
              $Utilisateur
          );
  
          if ($save) {
  
           
              echo "
              <script>
               alert('Operation effectuée avec succès');
              window.location='_operations_caisse.php';
              </script>
              ";
          
          } else  {
  
              echo mysqli_error($conn);
  
          }
    } else{
       echo "
            <script>
             alert('Veuillez choisir le Type Operation');
              window.location='_operations_caisse.php';
            </script>
            ";
    }
   }
  // AFFICHER LES OPERATIONS SUR UNE PERIODE.
  // Les dates sont enregistrees dans mouvement_caisse au format JJ/MM/AAAA,
  // tandis que les champs HTML date transmettent AAAA-MM-JJ.
  if (isset($_POST['btn_afficher'])) {

    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin   = $_POST['date_fin'] ?? '';

    $date_debut_obj = DateTime::createFromFormat('Y-m-d', $date_debut);
    $date_fin_obj   = DateTime::createFromFormat('Y-m-d', $date_fin);

    if (!$date_debut_obj || !$date_fin_obj || $date_debut_obj > $date_fin_obj) {
        $sql2 = "SELECT * FROM mouvement_caisse
                 WHERE company_id = $company_id
                 ORDER BY Id DESC";
        $message = "Veuillez choisir une période valide.";
    } else {
        $sql2 = "SELECT *
                 FROM mouvement_caisse
                 WHERE company_id = ?
                   AND STR_TO_DATE(Date, '%d/%m/%Y')
                       BETWEEN ? AND ?
                 ORDER BY Id DESC";

        $stmt_operations = mysqli_prepare($conn, $sql2);
        if ($stmt_operations) {
            $date_debut_sql = $date_debut_obj->format('Y-m-d');
            $date_fin_sql   = $date_fin_obj->format('Y-m-d');
            mysqli_stmt_bind_param(
                $stmt_operations,
                "iss",
                $company_id,
                $date_debut_sql,
                $date_fin_sql
            );
            mysqli_stmt_execute($stmt_operations);
            $result2 = mysqli_stmt_get_result($stmt_operations);
        } else {
            $result2 = false;
            $message = "Impossible de charger les opérations de cette période.";
        }
    }
    ?>
    <script>
        window.open(
        '../pdf/facture_caisse.php?date_debut=<?= $date_debut ?>&date_fin=<?= $date_fin ?>',
        '_blank'
        );
    </script>
<?php
} else {

    $sql2 = "SELECT *
             FROM mouvement_caisse
             WHERE company_id = $company_id
             ORDER BY Id DESC";
    $result2 = mysqli_query($conn, $sql2);
}

?>
    
    <body>
        <?php
        $page = "_operations_caisse";
        include "../includes/nav_caisse.php";
        
        ?>

        <div class="container-caisse">
          <div class="content-form">

            <div class="input-field-depot">
              <form action="#" method="post" id="form-client"  autocomplete="off">
                <div class="groupe-field">
                  <input type="hidden" name="txtIdCaisse" id="txtIdCaisse" value="<?php echo $caisse_data['Id'] ?? ''; ?>">
                  <input type="hidden" name="txtSolde" id="txtSolde" >
                  <input type="hidden" name="txtSoldeCaisse" id="txtSoldeCaisse" value="<?php echo $caisse_data['Solde'] ?? ''; ?>">
                  <label class="lbl">Caisse:&nbsp;&nbsp;&nbsp;&nbsp;</label>
                  <input type="text" class="compte" name="txtCaisse" id="txtCaisse" value="<?php echo $caisse_data['Caisse'] ?? ''; ?>"  readonly >
                  <label class="lbl">Date:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
                  <input type="txt" name="txtDate" class="_txtDate" id="txtDate" value="<?php echo date('d/m/Y');?>" readonly>
                  <input type="hidden" name="txtHeure" class="txtHeure" id="txtHeure" readonly>
                  <select name="typeOperation" id="typeOperation">
                            <option value="" selected disabled>choisir</option>
                            <option value="Depot">Depot</option>
                            <option value="Retrait">Retrait</option>
                  </select>
                </div>
                <div class="groupe-field">
                    <div class="lbl-fiel">
                      <label class="lbl">Motif:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
                      <input type="text" class="motif" name="txtMotif" id="txtMotif"  >
                    </div>

                    <div class="lbl-fiel">
                      <label class="lbl">Montant:&nbsp;&nbsp;&nbsp;&nbsp;</label>
                      <input type="text" class="montant" name="txtMontant" id="txtMontant" >
                    </div>
                     
                  <div class="btn-valider">
                    <button type="submit" name="btn_valider_caisse" class="btn_valider_caisse" id="btn_valider_caisse" disabled> VALIDE</button>
                  </div>
                  
                </div>
                  <div class="lbl-fiel-solde">
                      <label class="lbl">Solde Disponible:&nbsp;&nbsp;&nbsp;&nbsp;</label>
                      <input type="text" class="soldeDispo" name="txtSoldeDispo" id="txtSoldeDispo" value="<?php echo number_format($caisse_data['Solde'] ?? 0, 0, ',', ' '); ?>" disabled >
                  </div>
              </form>
            </div>
          </div>

          <div class="content-table-caisse">

    <?php if (!empty($message)) { ?>
        <p class="message-caisse"><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <table class="table-caisse">

        <thead>
            <tr>
                <th>Date</th>
                <th>Mouvements</th>
                <th>Debit</th>
                <th>Credit</th>
                <th>Solde disponible</th>
                <th>Transactions</th>
                <th>Utilisateur</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($result2 && mysqli_num_rows($result2) > 0) { ?>

            <?php while ($row = mysqli_fetch_assoc($result2)) { ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($row['Date'] ?? '') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['Client'] ?? '') ?>
                    </td>

                    <td>
                        <?= number_format((float)($row['Debit'] ?? 0), 0, ',', ' ') ?>
                    </td>

                    <td>
                        <?= number_format((float)($row['Credit'] ?? 0), 0, ',', ' ') ?>
                    </td>

                    <td>
                        <?= number_format((float)($row['Solde'] ?? 0), 0, ',', ' ') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['Transaction'] ?? '') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['Utilisateur'] ?? '') ?>
                    </td>

                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>
                <td colspan="7">Aucune opération</td>
            </tr>

        <?php } ?>

        </tbody>

    </table>

</div>
          <form method="POST">
            <div class="container_date">
              <div class="date_intervalle">
                <div class="content_date_debut">
                  <label for="">Debut :</label>
                  <input type="date" class="date_debut" name="date_debut" id="date_debut" value="<?php echo date('Y-m-d');?>">
                </div>
                <div class="content_date_fin">
                  <label for="">Fin :</label>
                  <input type="date" class="date_fin" name="date_fin" id="date_fin" value="<?php echo date('Y-m-d');?>">
                </div>
                </div>
              <button type="submit" name="btn_afficher" class="btn_afficher">AFFICHER</button>
            </div>
          </form>


             <!-- MODAL -->

<div class="modal" id="modalClient">

    <div class="modal-content"   >

        <span class="close" onclick="fermerModal()">
            &times;
        </span>

        <h3>Liste des caisses</h3>

       <table border="1" class="table-client">

    <tr>
        <th>Nom Caisse</th>
        <th>Solde</th>
    </tr>

     <?php while($row = mysqli_fetch_assoc($result)) { ?>

       <tr class="select_client" onclick="selectionnerCaisse(
       '<?php echo $row['Id']; ?>',
       '<?php echo $row['Caisse']; ?>'
      
      
       )">

            <td><?php echo $row['Caisse']; ?></td>

            <td><?php echo number_format($row['Solde'], 0, ',', ' '); ?></td>

        </tr>

        <?php } ?>

    </table>
       
    </div>
</div>
       

    </body>
    </html>