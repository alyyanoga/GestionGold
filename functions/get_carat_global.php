
<?php

include("../functions/functions.php");

header('Content-Type: text/plain; charset=utf-8');

// --------------------------------------------------
// 1. RECUPERATION DE LA DENSITE
// --------------------------------------------------

$densite = isset($_POST['txt_densite_montant'])
    ? (float) str_replace(',', '.', $_POST['txt_densite_montant'])
    : 0;

if ($densite <= 0) {
    echo "";
    exit;
}

// --------------------------------------------------
// 2. RECHERCHE DU CARAT DANS LE BAREME
// --------------------------------------------------

$sql = "
    SELECT Carat
    FROM bareme
    WHERE ? BETWEEN Densite_min AND Densite_max
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("Erreur préparation carat global : " . mysqli_error($conn));
    echo "";
    exit;
}

mysqli_stmt_bind_param($stmt, "d", $densite);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Erreur exécution carat global : " . mysqli_stmt_error($stmt));
    echo "";
    mysqli_stmt_close($stmt);
    exit;
}

$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    echo $row['Carat'];
} else {
    echo "";
}

mysqli_stmt_close($stmt);
