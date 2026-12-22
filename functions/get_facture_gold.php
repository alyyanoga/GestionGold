
<?php

// ======================================================
// 1. SESSION ET CONNEXION
// ======================================================

require_once __DIR__ . '/../includes/session_check.php';
require_once __DIR__ . '/../functions/functions.php';

header('Content-Type: application/json; charset=utf-8');

// Récupérer l'entreprise connectée
$company_id = (int)($_SESSION['company_id'] ?? 0);

if ($company_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Session entreprise invalide. Reconnectez-vous."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ======================================================
// 2. RÉCUPÉRER LE NUMÉRO DE RÈGLEMENT
// ======================================================

// Accepter le paramètre en GET ou en POST
$rgmt = trim($_POST['rgmt'] ?? $_GET['rgmt'] ?? '');

if ($rgmt === '') {
    echo json_encode([
        "success" => false,
        "message" => "Rgmt manquant"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ======================================================
// 3. RECHERCHER LA FACTURE DE L'ENTREPRISE
// ======================================================

$sql = "SELECT Rgmt, Client, Montant, `Date`
        FROM facture
        WHERE Rgmt = ?
        AND company_id = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur de préparation de la recherche."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Rgmt est une chaîne pour préserver les zéros initiaux
mysqli_stmt_bind_param($stmt, "si", $rgmt, $company_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$row = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// ======================================================
// 4. CONSTRUIRE LA FACTURE HTML
// ======================================================

if ($row) {

    // Sécuriser les données affichées dans le HTML
    $numero = htmlspecialchars(
        (string)$row['Rgmt'],
        ENT_QUOTES,
        'UTF-8'
    );

    $client = htmlspecialchars(
        (string)$row['Client'],
        ENT_QUOTES,
        'UTF-8'
    );

    $montant = htmlspecialchars(
        (string)$row['Montant'],
        ENT_QUOTES,
        'UTF-8'
    );

    $date = htmlspecialchars(
        (string)$row['Date'],
        ENT_QUOTES,
        'UTF-8'
    );

    $html = "
        <h3>Facture #{$numero}</h3>
        <p>Client : {$client}</p>
        <p>Montant : {$montant}</p>
        <p>Date : {$date}</p>
    ";

    echo json_encode([
        "success" => true,
        "html" => $html
    ], JSON_UNESCAPED_UNICODE);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Facture introuvable pour cette entreprise."
    ], JSON_UNESCAPED_UNICODE);
}

exit;
