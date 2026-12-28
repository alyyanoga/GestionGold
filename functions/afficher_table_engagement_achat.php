<?php

include("functions.php");

$company_id = company_id_actuelle();
if ($company_id <= 0) { http_response_code(401); exit; }
$sql = "SELECT * FROM table_engagement_achat WHERE company_id = $company_id ORDER BY Id ASC";
$result = mysqli_query($conn, $sql);

while($row = mysqli_fetch_assoc($result)){
?>

<tr data-id="<?= $row['Id']; ?>">
    <td><?= number_format($row['Base'],0,',',' '); ?></td>
    <td><?= number_format($row['PoidsAir'],2,',',' '); ?></td>
    <td><?= number_format($row['PoidsEau'],2,',',' '); ?></td>
    <td><?= number_format($row['Densite'],2,',',' '); ?></td>
    <td><?= number_format($row['Carat'],2,',',' '); ?></td>
    <td><?= number_format($row['Montant'],0,',',' '); ?></td>
</tr>

<?php
}
?>