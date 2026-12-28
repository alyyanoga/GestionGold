
<?php

include("functions.php");

$company_id = (int) company_id_actuelle();
$user_id = (int) ($_SESSION['Id'] ?? 0);

if ($company_id <= 0 || $user_id <= 0) {
    http_response_code(401);
    exit;
}

$sql = "
    SELECT *
    FROM temptransactionor
    WHERE company_id = ?
    AND user_id = ?
    ORDER BY Id ASC
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $company_id, $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
?>

<tr data-id="<?= (int)$row['Id']; ?>">
    <td><?= number_format((float)$row['Base'], 0, ',', ' '); ?></td>
    <td><?= number_format((float)$row['PoidsAir'], 2, ',', ' '); ?></td>
    <td><?= number_format((float)$row['PoidsEau'], 2, ',', ' '); ?></td>
    <td><?= number_format((float)$row['Densite'], 2, ',', ' '); ?></td>
    <td><?= number_format((float)$row['Carat'], 2, ',', ' '); ?></td>
    <td><?= number_format((float)$row['Montant'], 0, ',', ' '); ?></td>
</tr>

<?php
}

mysqli_stmt_close($stmt);
?>
