
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/../serveur/bdd.php";
require_once __DIR__ . "/functions.php";

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "success" => false,
        "message" => "Requête invalide."
    ]);
    exit;
}

// IDENTIFICATION
$company_id = (int) company_id_actuelle();

$Id_client = (int) ($_POST['txtIdClient'] ?? 0);
$idOperation = (int) ($_POST['id_operation'] ?? 0);

// CONVERSION DES NOMBRES
$convertirNombre = function ($valeur) {

    $valeur = str_replace(
        [" ", "\xc2\xa0", "\xe2\x80\xaf"],
        "",
        (string) $valeur
    );

    $valeur = str_replace(",", ".", $valeur);

    return (float) $valeur;
};

// LES 12 VALEURS PROVENANT EXCLUSIVEMENT DES INPUTS

// BAMAKO
$baseBamako = $convertirNombre($_POST['base_bamako'] ?? 0);
$poidsAirBamako = $convertirNombre($_POST['poids_air_bamako'] ?? 0);
$poidsEauBamako = $convertirNombre($_POST['poids_eau_bamako'] ?? 0);
$densiteBamako = $convertirNombre($_POST['densite_bamako'] ?? 0);
$caratBamako = $convertirNombre($_POST['carat_bamako'] ?? 0);
$montantBamako = $convertirNombre($_POST['montant_bamako'] ?? 0);

// DUBAI
$baseDubai = $convertirNombre($_POST['base_dubai'] ?? 0);
$poidsAirDubai = $convertirNombre($_POST['poids_air_dubai'] ?? 0);
$poidsEauDubai = $convertirNombre($_POST['poids_eau_dubai'] ?? 0);
$densiteDubai = $convertirNombre($_POST['densite_dubai'] ?? 0);
$caratDubai = $convertirNombre($_POST['carat_dubai'] ?? 0);
$montantDubai = $convertirNombre($_POST['montant_dubai'] ?? 0);

// DIFFERENCE
$differenceBrute = $convertirNombre(
    $_POST['difference_montant'] ?? 0
);

$montant = abs($differenceBrute);

// INFORMATIONS COMPLEMENTAIRES PROVENANT DES INPUTS
$NomUser = trim($_POST['txtUser'] ?? '');
$compteClient = trim($_POST['txt_numero_compte'] ?? '');
$NomClient = trim($_POST['txt_nom_client'] ?? '');
$NomRepClient = trim($_POST['txt_rep_client'] ?? '');
$Regiment = trim($_POST['txt_rgmt'] ?? '');
$Dates = trim($_POST['txt_date'] ?? '');

$PrixUnitaire = $convertirNombre(
    $_POST['txt_prix_unitaire'] ?? 0
);

// IDENTIFICATION DU REGLEMENT EN SESSION
$engagement = $_SESSION['regiment_engagement'][$company_id] ?? null;



// VERIFICATION DU CLIENT EN SESSION
if ((int) ($engagement['client_id'] ?? 0) !== $Id_client) {
    echo json_encode([
        "success" => false,
        "message" => "Le client du règlement ne correspond pas au client sélectionné."
    ]);
    exit;
}

// VERIFICATION DES INFORMATIONS
if (
    $NomUser === '' ||
    $compteClient === '' ||
    $NomClient === '' ||
    $Dates === ''
) {
    echo json_encode([
        "success" => false,
        "message" => "Certaines informations du formulaire sont manquantes."
    ]);
    exit;
}

// TYPE D'OPERATION
$operation = ($montantDubai >= $montantBamako )
    ? "RETRAIT ARGENT"
    : "DEPOT ARGENT";

$montantDepot = ($differenceBrute >= 0)
    ? $differenceBrute
    : 0;

$montantRetrait = ($differenceBrute < 0)
    ? abs($differenceBrute)
    : 0;


$transactionDemarree = false;

try {

    mysqli_begin_transaction($conn);
    $transactionDemarree = true;

    // 1. VERROUILLER LE SOLDE DU CLIENT
    $sql = "SELECT Solde
            FROM clients
            WHERE Id = ?
            AND company_id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $Id_client,
        $company_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $client = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$client) {
        throw new Exception("Client introuvable.");
    }

    $soldeActuel = (float) $client['Solde'];

    // 2. CALCUL DU NOUVEAU SOLDE
    if ($operation === "DEPOT ARGENT") {

        $nouveauSolde = $soldeActuel + $montant;

    } else {

        $nouveauSolde = $soldeActuel - $montant;
    }

    // 3. MISE A JOUR DU SOLDE
    $sql = "UPDATE clients
            SET Solde = ?
            WHERE Id = ?
            AND company_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "dii",
        $nouveauSolde,
        $Id_client,
        $company_id
    );

    mysqli_stmt_execute($stmt);

    $nombreModifie = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

   
// 4. INSERTION D'UNE SEULE LIGNE
// TOUTES LES VALEURS BAMAKO ET DUBAI VIENNENT DES INPUTS

// HEURE LOCALE DE BAMAKO
date_default_timezone_set('Africa/Bamako');
$Heure = date('H:i:s');

$sql = "INSERT INTO table_engagement_vente_finale
(
    Base, PoidsAir, PoidsEau, Densite, Carat,
    PrixUnitaire, Montant, Rgmt, Dates, Mouvement,
    compteClient, NomClient, NomRepClient, NomUser,
    Heure, idClient, company_id,
    BaseDubai, PoidsAirDubai, PoidsEauDubai,
    DensiteDubai, CaratDubai, MontantDubai
)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    throw new Exception(mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $stmt,
    "dddddddssssssssiidddddd",
    $baseBamako,
    $poidsAirBamako,
    $poidsEauBamako,
    $densiteBamako,
    $caratBamako,
    $PrixUnitaire,
    $montantBamako,
    $Regiment,
    $Dates,
    $operation,
    $compteClient,
    $NomClient,
    $NomRepClient,
    $NomUser,
    $Heure,
    $Id_client,
    $company_id,
    $baseDubai,
    $poidsAirDubai,
    $poidsEauDubai,
    $densiteDubai,
    $caratDubai,
    $montantDubai
);

mysqli_stmt_execute($stmt);

$nombreTransfere = mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);

if ($nombreTransfere !== 1) {
    throw new Exception("L'enregistrement de l'opération a échoué.");
}


    // 5. SUPPRESSION UNIQUEMENT DE L'OPERATION SELECTIONNEE
    // L'ID NE SERT PAS A L'INSERTION

    $sql = "DELETE FROM table_engagement_vente
            WHERE Id = ?
            AND idClient = ?
            AND company_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $idOperation,
        $Id_client,
        $company_id
    );

    mysqli_stmt_execute($stmt);

    $nombreSupprime = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($nombreSupprime !== 1) {
        throw new Exception(
            "L'opération sélectionnée est introuvable ou ne peut pas être supprimée."
        );
    }

    // 6. VALIDATION DE LA TRANSACTION
    mysqli_commit($conn);

    echo json_encode([
        "success" => true,
        "message" => "Engagement validé avec succès.",
        "operation" => $operation,
        "ancien_solde" => $soldeActuel,
        "montant" => $montant,
        "nouveau_solde" => $nouveauSolde,
        "lignes_modifiees" => $nombreModifie,
        "lignes_transferees" => $nombreTransfere,
        "lignes_supprimees" => $nombreSupprime,
        "reglement" => $Regiment
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    if ($transactionDemarree) {
        mysqli_rollback($conn);
    }

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}


// 7. ENREGISTREMENT DU MOUVEMENT DANS mouvement_totales

$differenceMontant = $montantDubai - $montantBamako;

$montantRetrait = ($differenceMontant >= 0)
    ? $differenceMontant
    : 0;

$montantDepot = ($differenceMontant < 0)
    ? abs($differenceMontant)
    : 0;

// TYPE MOUVEMENT CLIENT
$repClient = ($montantDubai >= $montantBamako)
    ? "RETRAIT"
    : "DEPOT";
// NATURE
    $Nature = ($montantDubai >= $montantBamako)
    ? "RETRAIT VENTE ARGENT DIFFERENCE"
    : "DEPOT VENTE ARGENT DIFFERENCE";

    $referenceEngagement = $repClient . "/Engmt"."/" . $poidsAirDubai . "/" . $baseBamako;

$sql = "INSERT INTO mouvement_totales
(
    Date,
    Compte,
    Client,
    R_client,
    Prix,
    Montant_depot,
    Montant_retrait,
    Solde,
    Transactions,
    Regiment,
    Id_client,
    Utilisateur,
    Nature,
    Heure,
    Nom_R_client,
    company_id
)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    throw new Exception(mysqli_error($conn));
}


$referenceEngagement = $repClient . "/Engmt". "/" . $poidsAirDubai . "/" . $baseBamako;

mysqli_stmt_bind_param(
    $stmt,
    "ssssddddssissssi",
    $Dates,
    $compteClient,
    $referenceEngagement,
    $referenceEngagement,
    $PrixUnitaire,
    $montantDepot,
    $montantRetrait,
    $nouveauSolde,
    $operation,
    $Regiment,
    $Id_client,
    $NomUser,
    $Nature,
    $Heure,
    $NomRepClient,
    $company_id
);


mysqli_stmt_execute($stmt);

$nombreMouvement = mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);

if ($nombreMouvement !== 1) {
    throw new Exception(
        "L'enregistrement dans mouvement_totales a échoué."
    );
}
