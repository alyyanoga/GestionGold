<?php

include("functions.php");

$typeSolde = $_GET['type_solde'] ?? 'Tous';
$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($typeSolde === 'Plus') {

    $sql = "SELECT * FROM clients WHERE Solde > 0 AND company_id = $company_id ORDER BY Id ASC";

} elseif ($typeSolde === 'Moins') {

    $sql = "SELECT * FROM clients WHERE Solde < 0 AND company_id = $company_id ORDER BY Id ASC";

} elseif ($typeSolde === 'Solde') {

    $sql = "SELECT * FROM clients WHERE Solde = 0 AND company_id = $company_id ORDER BY Id ASC";

} else {

    $sql = "SELECT * FROM clients WHERE company_id = $company_id ORDER BY Id ASC";
}

$result = mysqli_query($conn, $sql);

$html = '';
$totalSolde = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $totalSolde += (float)$row['Solde'];

    $html .= '<tr data-id="' . $row['Id'] . '">';

    $html .= '<td>';
    $html .= htmlspecialchars($row['Prenom'] . ' ' . $row['Nom']);
    $html .= '</td>';

    $html .= '<td>';
    $html .= number_format($row['Solde'], 2, ',', ' ');
    $html .= '</td>';

    $html .= '</tr>';
}

echo json_encode([
    'html' => $html,
    'total' => $totalSolde
]);
?>