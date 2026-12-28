
<?php

// =====================================================
// 1. SESSION ET CONNEXION
// =====================================================

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/../functions/functions.php';

// =====================================================
// 2. IDENTIFICATION DE L'ENTREPRISE
// =====================================================

$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    die("Erreur : entreprise non identifiée.");
}

// =====================================================
// 3. RECUPERATION DES BROUILLONS DE L'ENTREPRISE
// =====================================================

$sql = "SELECT *
        FROM brouillon_vente_or
        WHERE company_id = ?
        ORDER BY Id DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Erreur de préparation : " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// =====================================================
// 4. FONCTION DE PROTECTION DES TEXTES
// =====================================================

function h($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// =====================================================
// 5. AFFICHAGE DES BROUILLONS
// =====================================================

while ($row = mysqli_fetch_assoc($result)) {

    // Préparation sécurisée des arguments JavaScript
    $arguments = [
        $row['Id'] ?? '',
        $row['Dates'] ?? '',
        $row['CompteClient'] ?? '',
        $row['ClientFournisseur'] ?? '',
        $row['RepClientFournisseur'] ?? '',
        $row['Quantites'] ?? '',
        $row['Bases'] ?? '',
        $row['Montants'] ?? '',
        $row['Mouvements'] ?? '',
        $row['Rgmt'] ?? '',
        $row['PoidsEau'] ?? '',
        $row['Densite'] ?? '',
        $row['Carat'] ?? '',
        $row['Agents'] ?? '',
        $row['idClient'] ?? ''
        
    ];

    $argumentsJS = implode(',', array_map(
        function ($value) {
            return json_encode(
                (string)$value,
                JSON_HEX_APOS |
                JSON_HEX_QUOT |
                JSON_HEX_TAG |
                JSON_HEX_AMP
            );
        },
        $arguments
    ));

    echo "
    <tr class='select_client'
        onclick=\"selectionnerBrouillon($argumentsJS)\">

        <td>" . h($row['Id']) . "</td>

        <td>" . h($row['Dates']) . "</td>

        <td>" . h($row['CompteClient']) . "</td>

        <td>" . h($row['ClientFournisseur']) . "</td>

        <td>" . h($row['RepClientFournisseur']) . "</td>

        <td>" . number_format((float)$row['Quantites'], 2, ',', ' ') . "</td>

        <td>" . number_format((float)$row['Bases'], 0, ',', ' ') . "</td>

        <td>" . number_format((float)$row['Montants'], 0, ',', ' ') . "</td>

        <td>" . h($row['Mouvements']) . "</td>

        <td>" . h($row['Rgmt']) . "</td>
        <td>" . number_format((float)$row['PoidsEau'], 2, ',', ' ') . "</td>
         <td>" . number_format((float)$row['Densite'], 4, ',', ' ') . "</td>
          <td>" . number_format((float)$row['Carat'], 2, ',', ' ') . "</td>

        <td>" . h($row['Agents']) . "</td>
       

    </tr>";
}

// =====================================================
// 6. FERMETURE
// =====================================================

mysqli_stmt_close($stmt);

?>
