<?php
require_once __DIR__ . '/../includes/session_check.php';


    include "../includes/header.php";
    include(__DIR__ . "/../functions/functions.php");
    include "../includes/aside.php";

?>

<body>
       

     <?php
     $page = "_stock_or";
     include "../includes/nav_gold.php";
    // IDENTIFICATION DE L'ENTREPRISE CONNECTEE
$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    die("Erreur : entreprise non identifiée.");
}

$transactionsAchat = "DEPOT OR";
$transactionsVente = "VENTE OR";


/* CHARGEMENT DES OPERATIONS DEPOT OR */

$sql = "SELECT * FROM stock_or
        WHERE Transactions = '$transactionsAchat'
        AND company_id = $company_id
        ORDER BY Id DESC";

$result = mysqli_query($conn, $sql);


/* CHARGEMENT DES OPERATIONS VENTE OR */

$sql2 = "SELECT * FROM stock_or
         WHERE Transactions = '$transactionsVente'
         AND company_id = $company_id
         ORDER BY Id DESC";

$result2 = mysqli_query($conn, $sql2);


/* STOCK OR DISPONIBLE */

$sqlStockOr = "SELECT
    COALESCE(SUM(CASE
        WHEN Transactions = 'DEPOT OR' THEN Quantite
        ELSE 0
    END), 0)
    -
    COALESCE(SUM(CASE
        WHEN Transactions = 'VENTE OR' THEN Quantite
        ELSE 0
    END), 0) AS StockOr
FROM stock_or
WHERE company_id = $company_id";

$resultStockOr = mysqli_query($conn, $sqlStockOr);

$stockOr = 0;

if ($resultStockOr && $rowStockOr = mysqli_fetch_assoc($resultStockOr)) {
    $stockOr = (float)($rowStockOr['StockOr'] ?? 0);
}


/* MONTANT DISPONIBLE */

$sqlTotalMontant = "SELECT
    COALESCE(SUM(CASE
        WHEN Transactions = 'DEPOT OR' THEN Montant_depot
        ELSE 0
    END), 0)
    -
    COALESCE(SUM(CASE
        WHEN Transactions = 'VENTE OR' THEN Montant_retrait
        ELSE 0
    END), 0) AS StockOr
FROM stock_or
WHERE company_id = $company_id";

$resulTotalMontant = mysqli_query($conn, $sqlTotalMontant);

$totalMontant = 0;

if ($resulTotalMontant && $rowTotal = mysqli_fetch_assoc($resulTotalMontant)) {
    $totalMontant = (float)($rowTotal['StockOr'] ?? 0);
}


/* TOTAL POIDS AIR DEPOT OR */

$sqlTotalDepotOr = "SELECT SUM(Quantite) AS totalPoidsAir
                    FROM stock_or
                    WHERE Transactions = 'DEPOT OR'
                    AND company_id = $company_id";

$resultTotalDepotOr = mysqli_query($conn, $sqlTotalDepotOr);

$totalDepotOr = 0;

if ($resultTotalDepotOr && $row = mysqli_fetch_assoc($resultTotalDepotOr)) {
    $totalDepotOr = (float)($row['totalPoidsAir'] ?? 0);
}


/* TOTAL MONTANT DEPOT OR */

$sqlTotalMontantDepotOr = "SELECT SUM(Montant_depot) AS totalMontant
                           FROM stock_or
                           WHERE Transactions = 'DEPOT OR'
                           AND company_id = $company_id";

$resultTotalMontantDepotOr = mysqli_query($conn, $sqlTotalMontantDepotOr);

$totalMontantDepotOr = 0;

if ($resultTotalMontantDepotOr && $row = mysqli_fetch_assoc($resultTotalMontantDepotOr)) {
    $totalMontantDepotOr = (float)($row['totalMontant'] ?? 0);
}


/* PRIX UNITAIRE MOYEN DEPOT OR */

$sqlPrixMoyen = "SELECT AVG(Prix) AS prixMoyen
                 FROM stock_or
                 WHERE Transactions = 'DEPOT OR'
                 AND company_id = $company_id";

$resultPrixMoyen = mysqli_query($conn, $sqlPrixMoyen);

$prixMoyen = 0;

if ($resultPrixMoyen && $row = mysqli_fetch_assoc($resultPrixMoyen)) {
    $prixMoyen = (float)($row['prixMoyen'] ?? 0);
}


/* TOTAL POIDS AIR VENTE OR */

$sqlTotalVenteOr = "SELECT SUM(Quantite) AS totalPoidsAir
                    FROM stock_or
                    WHERE Transactions = 'VENTE OR'
                    AND company_id = $company_id";

$resultTotalVenteOr = mysqli_query($conn, $sqlTotalVenteOr);

$totalVenteOr = 0;

if ($resultTotalVenteOr && $row = mysqli_fetch_assoc($resultTotalVenteOr)) {
    $totalVenteOr = (float)($row['totalPoidsAir'] ?? 0);
}


/* TOTAL MONTANT VENTE OR */

$sqlTotalMontantVenteOr = "SELECT SUM(Montant_retrait) AS totalMontant
                           FROM stock_or
                           WHERE Transactions = 'VENTE OR'
                           AND company_id = $company_id";

$resultTotalMontantVenteOr = mysqli_query($conn, $sqlTotalMontantVenteOr);

$totalMontantVenteOr = 0;

if ($resultTotalMontantVenteOr && $row = mysqli_fetch_assoc($resultTotalMontantVenteOr)) {
    $totalMontantVenteOr = (float)($row['totalMontant'] ?? 0);
}


/* PRIX UNITAIRE MOYEN VENTE OR */

$sqlPrixMoyenVente = "SELECT AVG(Prix) AS prixMoyenVente
                      FROM stock_or
                      WHERE Transactions = 'VENTE OR'
                      AND company_id = $company_id";

$resultPrixMoyenVente = mysqli_query($conn, $sqlPrixMoyenVente);

$prixMoyenVente = 0;

if ($resultPrixMoyenVente && $row = mysqli_fetch_assoc($resultPrixMoyenVente)) {
    $prixMoyenVente = (float)($row['prixMoyenVente'] ?? 0);
}


     ?>

    <div class="container_stock">
    <div class="header">
        <h2>LISTE DES STOCKS OR</h2>
    </div>

    <div class="sections">
        <div class="section_left">
              <div class="title-left">DEPOT OR</div>
            <div class="table-scroll">
                <table class="table-stock-depot">
                    <tr>
                        <th>Nom Client</th>
                        <th>Quantité</th>
                        <th>Prix</th>
                        <th>Montant</th>
                    </tr>

                    <?php if ($result && mysqli_num_rows($result) > 0) { ?>

                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                            <tr>
                                <td><?= htmlspecialchars($row['Client'] ?? '') ?></td>

                                <td>
                                    <?= number_format((float)($row['Quantite'] ?? 0), 2, ',', ' ') ?>
                                </td>

                                <td>
                                    <?= number_format((float)($row['Prix'] ?? 0), 0, ',', ' ') ?>
                                </td>

                                <td>
                                    <?= number_format((float)($row['Montant_depot'] ?? 0), 0, ',', ' ') ?>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="4">Aucune opération</td>
                        </tr>

                    <?php } ?>
                </table>
            </div>
            <div class="footer_left">
                <div class="total_prix">
                    <span>Prix Moyen</span> <br>
                    <span class="PrixMoyen"> <?= number_format($prixMoyen, 0, ',', ' ') ?></span>
                </div>
                <div class="total_quantite">
                    <span>Totale quantité</span> <br>
                    <span class="TotalQuantite"> <?= number_format($totalDepotOr, 2, ',', ' ') ?></span>
                </div>

                <div class="total_montant">
                    <span>Montant Total</span> <br>
                    <span class="TotalMontant"> <?= number_format($totalMontantDepotOr, 0, ',', ' ') ?></span>
                </div>
            </div>            
        </div>


        <div class="section_center">
      <span>Quantité Disponible</span>
      <h4> <?= number_format($stockOr, 2, ',', ' ') ?></h4>
      <span class="title_montant">Montant</span>
      <h4> <?= number_format($totalMontant, 0, ',', ' ') ?></h4>
        </div>


        <div class="section_right">
              <div class="title-right">VENTE OR</div>
           <div class="table-scroll">
                <table class="table-stock-vente">
                    <tr>
                        <th>Nom Client</th>
                        <th>Quantité</th>
                        <th>Prix</th>
                        <th>Montant</th>
                    </tr>

                    <?php if ($result2 && mysqli_num_rows($result2) > 0) { ?>

                        <?php while ($row = mysqli_fetch_assoc($result2)) { ?>

                            <tr>
                                <td><?= htmlspecialchars($row['Client'] ?? '') ?></td>

                                <td>
                                    <?= number_format((float)($row['Quantite'] ?? 0), 2, ',', ' ') ?>
                                </td>

                                <td>
                                    <?= number_format((float)($row['Prix'] ?? 0), 0, ',', ' ') ?>
                                </td>

                                <td>
                                    <?= number_format((float)($row['Montant_retrait'] ?? 0), 0, ',', ' ') ?>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="4">Aucune opération</td>
                        </tr>

                    <?php } ?>
                </table>
        </div>
        <div class="footer_left">
                <div class="total_prix">
                    <span>Prix Moyen</span> <br>
                    <span class="PrixMoyen"> <?= number_format($prixMoyenVente, 0, ',', ' ') ?></span>
                </div>
                <div class="total_quantite">
                    <span>Totale quantité</span> <br>
                    <span class="TotalQuantite"> <?= number_format($totalVenteOr, 2, ',', ' ') ?></span>
                </div>

                <div class="total_montant">
                    <span>Montant Total</span> <br>
                    <span class="TotalMontant"> <?= number_format($totalMontantVenteOr, 0, ',', ' ') ?></span>
                </div>
            </div> 
    </div>
</div>
