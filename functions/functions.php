<?php

include "../serveur/bdd.php";

//Vider les caches
header("Cache-Control: no-cache, must-revalidate");
header("Pragma: no-cache");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
 

function ajout_user($Prenom, $Nom, $Identifiant, $Password){

global $conn;

    $company_id = (int) company_id_actuelle();
    if ($company_id <= 0) return false;

    $sql = "INSERT INTO Utilisateurs
            (company_id, Prenom, Nom, Identifiant, Password)
            VALUES
            ('$company_id', '$Prenom', '$Nom','$Identifiant', '$Password')";

    $result = mysqli_query($conn, $sql);

    return $result;
}
/*----------AJOUT CLIENT----------*/

function company_id_actuelle()
{
    return isset($_SESSION['company_id'])
        ? (int) $_SESSION['company_id']
        : 0;
}

function ajout_client($Numero, $Prenom, $Nom,$Solde, $Adresse, $Telephone ){
    global $conn;
    $company_id = company_id_actuelle();
    if ($company_id <= 0) return false;
    $sql = "INSERT INTO clients (company_id, Numero, Prenom, Nom, Solde, Adresse, Telephone)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iissdss", $company_id, $Numero, $Prenom, $Nom, $Solde, $Adresse, $Telephone);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $result;
}

function estConnecte()
{
    // Vérifie si la session existe
    if(!isset($_SESSION['Identifiant']))
    {
        // Redirection login
        header("Location: ../pages/login.php");

        exit();
    }
}

function dernier_numero_compte($conn)
{
    $company_id = (int) company_id_actuelle();
    if ($company_id <= 0) return 0;
    $stmt = mysqli_prepare($conn, "SELECT MAX(Numero) AS lastNum FROM clients WHERE company_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $company_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if($row['lastNum'])
    {
        return $row['lastNum'] + 1;
    }

    return 411000;
}

// ======================================================
// DERNIER NUMERO DE REGIMENT DEPOT ET RETRAIT
// ======================================================

function dernier_numero_regiment($conn, $company_id = null)
{
    if ($company_id === null) {
        $company_id = (int) company_id_actuelle();
    } else {
        $company_id = (int) $company_id;
    }

    if ($company_id <= 0) {
        return 1;
    }

    $sql = "
        SELECT MAX(Numero) AS lastNum
        FROM regiments
        WHERE company_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return 1;
    }

    mysqli_stmt_bind_param($stmt, "i", $company_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return ((int)($row['lastNum'] ?? 0)) + 1;
}


// ======================================================
// DERNIER NUMERO DE REGIMENT PROFORMA DEVISE
// ======================================================

function dernier_numero_regiment_proforma($conn, $company_id = null)
{
    if ($company_id === null) {
        $company_id = (int) company_id_actuelle();
    } else {
        $company_id = (int) $company_id;
    }

    if ($company_id <= 0) {
        return 1;
    }

    $sql = "
        SELECT MAX(Numero) AS lastNum
        FROM regiment_devise_proforma
        WHERE company_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return 1;
    }

    mysqli_stmt_bind_param($stmt, "i", $company_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return ((int)($row['lastNum'] ?? 0)) + 1;
}


// ======================================================
// AJOUTER OPERATIONS DEPOT
// ======================================================

function faire_depot(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Prix,
    $Quantite,
    $Montant_depot,
    $Montant_retrait,
    $Ancien_solde,
    $Transactions,
    $Regiment,
    $Id_client,
    $Utilisateur,
    $Nature,
    $Nom_R_client,
    $company_id = null
) {

    global $conn;

    // Récupérer explicitement l'entreprise
    if ($company_id === null) {
        $company_id = (int) company_id_actuelle();
    } else {
        $company_id = (int) $company_id;
    }

    if ($company_id <= 0) {
        return false;
    }

    $Heure = date("H:i:s");

    $sql = "
        INSERT INTO mouvement_totales (
            company_id,
            `Date`,
            Compte,
            Client,
            R_client,
            Prix,
            Quantite,
            Montant_depot,
            Montant_retrait,
            Solde,
            Transactions,
            Regiment,
            Id_client,
            Utilisateur,
            Nature,
            Heure,
            Nom_R_client
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        error_log("Erreur préparation faire_depot : " . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "issssssssssisssss",
        $company_id,
        $Date,
        $Compte,
        $Client,
        $R_client,
        $Prix,
        $Quantite,
        $Montant_depot,
        $Montant_retrait,
        $Ancien_solde,
        $Transactions,
        $Regiment,
        $Id_client,
        $Utilisateur,
        $Nature,
        $Heure,
        $Nom_R_client
    );

    $result = mysqli_stmt_execute($stmt);

    if (!$result) {
        error_log("Erreur insertion faire_depot : " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    return $result;
}


//----------AJOUTER OPERATIONS RETRAIT------------

function faire_retrait(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Prix,
    $Quantite,
    $Montant_depot,
    $Montant_retrait,
    $Ancien_solde ,
    $Transactions,
    $Regiment,
    $Id_client,
    $Utilisateur,
    $Nature,
    $Nom_R_client
){

global $conn;

$company_id = (int) company_id_actuelle();
if ($company_id <= 0) {
    return false;
}


$Heure = date("H:i:s");

$sql = "INSERT INTO mouvement_totales
(company_id,

    Date,
    Compte,
    Client,
    R_client,
    Prix,
    Quantite,
    Montant_depot,
    Montant_retrait,
    Solde,
    Transactions,
    Regiment,
    Id_client,
    Utilisateur,
    Nature,
    Heure,
    Nom_R_client
)

VALUES
('$company_id',

    '$Date',
    '$Compte',
    '$Client',
    '$R_client',
    '$Prix',
    '$Quantite',
    '$Montant_depot',
    '$Montant_retrait',
    '$Ancien_solde',
    '$Transactions',
    '$Regiment',
    '$Id_client',
    '$Utilisateur',
    '$Nature',
    '$Heure',
    '$Nom_R_client'
)";

$result = mysqli_query($conn, $sql);

return $result;
}

//----------AJOUTER OPERATIONS DEVISE FACTURE PROFORMA------------

function ajout_proforma(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Prix,
    $Quantite,
    $Montant_depot,
    $Montant_retrait,
    $Ancien_solde ,
    $Transactions,
    $Regiment,
    $Id_client,
    $Utilisateur,
    $Nature,
    $Nom_R_client
){

global $conn;

$company_id = (int) company_id_actuelle();
if ($company_id <= 0) {
    return false;
}


$Heure = date("H:i:s");

$sql = "INSERT INTO devise_proforma
(company_id,

    Date,
    Compte,
    Client,
    R_client,
    Prix,
    Quantite,
    Montant_depot,
    Montant_retrait,
    Solde,
    Transactions,
    Regiment,
    Id_client,
    Utilisateur,
    Nature,
    Heure,
    Nom_R_client
)

VALUES
('$company_id',

    '$Date',
    '$Compte',
    '$Client',
    '$R_client',
    '$Prix',
    '$Quantite',
    '$Montant_depot',
    '$Montant_retrait',
    '$Ancien_solde',
    '$Transactions',
    '$Regiment',
    '$Id_client',
    '$Utilisateur',
    '$Nature',
    '$Heure',
    '$Nom_R_client'
)";

$result = mysqli_query($conn, $sql);

return $result;
}


//--------INSERTION DANS LA TABLE REGIMENTS

function ajout_regiments($Numero, $company_id = null)
{
    global $conn;

    if ($company_id === null) {
        $company_id = (int) company_id_actuelle();
    } else {
        $company_id = (int) $company_id;
    }

    if ($company_id <= 0) {
        return false;
    }

    $sql = "
        INSERT INTO regiments (company_id, Numero)
        VALUES (?, ?)
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        error_log("Erreur ajout_regiments : " . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param($stmt, "ii", $company_id, $Numero);

    $result = mysqli_stmt_execute($stmt);

    if (!$result) {
        error_log("Erreur insertion régiment : " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    return $result;
}

//INSERER REGIMENT FACTURE PROFORMA 

function devise_proforma_regiment(
    $Numero,
){
global $conn;

$company_id = (int) company_id_actuelle();
if ($company_id <= 0) {
    return false;
}


$sql = "INSERT INTO regiment_devise_proforma
(company_id,

    Numero
)
VALUES
('$company_id',

    '$Numero'
    
)";

$result = mysqli_query($conn, $sql);

return $result;
}

function modifier_solde_client($Id_client, $Solde)
{
    global $conn;

    $company_id = (int) company_id_actuelle();

    if ($company_id <= 0) {
        return false;
    }

    $sql = "
        UPDATE clients
        SET Solde = ?
        WHERE Id = ?
        AND company_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        error_log("Erreur modifier_solde_client : " . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "dii",
        $Solde,
        $Id_client,
        $company_id
    );

    $result = mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    return $result;
}

//--------INSERTION DANS LA TABLE OPERATIONS CAISSE

function ajout_caisse(
    $Date,
    $Client,
    $Debit,
    $Credit,
    $Ancien_solde_caisse,
    $Transaction,
    $Utilisateur
){

global $conn;

$company_id = (int) company_id_actuelle();
if ($company_id <= 0) {
    return false;
}

$sql = "INSERT INTO mouvement_caisse
(company_id,

   
    Date,
    Client,
    Debit,
    Credit,
    Solde,
    Transaction,
    Utilisateur
)

VALUES
('$company_id',

    '$Date',
    '$Client',
    '$Debit',
    '$Credit',
    '$Ancien_solde_caisse',
    '$Transaction',
    '$Utilisateur'
    
)";
    
$result = mysqli_query($conn, $sql);

return $result;
}

function modifier_solde_caisse($Solde){

    global $conn;

    $company_id = (int) company_id_actuelle();
    if ($company_id <= 0) return false;
    $sql = "UPDATE caisse SET Solde = '$Solde' WHERE company_id = $company_id";

    $result = mysqli_query($conn, $sql);

    return $result;
}

//------CONVERTIR EN LETTRE ------///

function convertir_en_lettres($nombre)
{
    $f = new NumberFormatter("fr", NumberFormatter::SPELLOUT);
    return ucfirst($f->format($nombre));
}


//---------OPERATION VIREMENT INTER CLIENT--------------//

function faire_retrait_virement(
    $Date,
    $Depot,
    $Retrait,
    $Transaction,
    $Montant,
    $Regiment
){

global $conn;

$company_id = (int) company_id_actuelle();
if ($company_id <= 0) {
    return false;
}

$Heure = date("H:i:s");

$sql = "INSERT INTO virement
(company_id,

    Date,
    Depot,
    Retrait,
    Transaction,
    Montant,
    Regiment,
    Heure
)

VALUES
('$company_id',

    '$Date',
    '$Depot',
    '$Retrait',
    '$Transaction',
    '$Montant',
    '$Regiment',
    '$Heure'
)";

$result = mysqli_query($conn, $sql);

return $result;
}


function faire_depot_virement(
    $Date,
    $Depot,
    $Retrait,
    $Transaction,
    $Montant,
    $Regiment
){

global $conn;

$company_id = (int) company_id_actuelle();
if ($company_id <= 0) {
    return false;
}


$Heure = date("H:i:s");

$sql = "INSERT INTO virement
(company_id,

    Date,
    Depot,
    Retrait,
    Transaction,
    Montant,
    Regiment,
    Heure
)

VALUES
('$company_id',

    '$Date',
    '$Depot',
    '$Retrait',
    '$Transaction',
    '$Montant',
    '$Regiment',
    '$Heure'
)";

$result = mysqli_query($conn, $sql);

return $result;
}

//RECUPERER LE DERNIER SOLDE DE LA TABLE MOUVEMENT CAISSE
function dernier_solde_caisse($conn)
{
    $company_id = (int) company_id_actuelle();
    if ($company_id <= 0) return 0;
    $sql = "SELECT Solde FROM mouvement_caisse WHERE company_id = $company_id ORDER BY Id DESC LIMIT 1";

    $result = mysqli_query($conn, $sql);

    if ($row = mysqli_fetch_assoc($result)) {
        return $row['Solde'];
    }

    return 0;
}

/***----------FAIRE DEPOT OR-------------- */

//----------AJOUTER OPERATIONS DEPOT------------

function faire_depot_or(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Prix,
    $Quantite,
    $Montant_depot,
    $Montant_retrait,
    $Ancien_solde ,
    $Transactions,
    $Regiment,
    $Id_client,
    $Utilisateur,
    $Nature,
    $Nom_R_client
){

global $conn;

$Heure = date("H:i:s");
$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    return false;
}

$sql = "INSERT INTO mouvement_totales
(company_id,

    Date,
    Compte,
    Client,
    R_client,
    Prix,
    Quantite,
    Montant_depot,
    Montant_retrait,
    Solde,
    Transactions,
    Regiment,
    Id_client,
    Utilisateur,
    Nature,
    Heure,
    Nom_R_client
)

VALUES
('$company_id',

    '$Date',
    '$Compte',
    '$Client',
    '$R_client',
    '$Prix',
    '$Quantite',
    '$Montant_depot',
    '$Montant_retrait',
    '$Ancien_solde',
    '$Transactions',
    '$Regiment',
    '$Id_client',
    '$Utilisateur',
    '$Nature',
    '$Heure',
    '$Nom_R_client'
)";

$result = mysqli_query($conn, $sql);

return $result;
}

//-----------OPERATION VENTE OR----------//
function faire_vente_or(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Prix,
    $Quantite,
    $Montant_depot,
    $Montant_retrait,
    $Ancien_solde ,
    $Transactions,
    $Regiment,
    $Id_client,
    $Utilisateur,
    $Nature,
    $Nom_R_client
){

global $conn;

$Heure = date("H:i:s");
$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    return false;
}

$sql = "INSERT INTO mouvement_totales
(company_id,

    Date,
    Compte,
    Client,
    R_client,
    Prix,
    Quantite,
    Montant_depot,
    Montant_retrait,
    Solde,
    Transactions,
    Regiment,
    Id_client,
    Utilisateur,
    Nature,
    Heure,
    Nom_R_client
)

VALUES
('$company_id',

    '$Date',
    '$Compte',
    '$Client',
    '$R_client',
    '$Prix',
    '$Quantite',
    '$Montant_depot',
    '$Montant_retrait',
    '$Ancien_solde',
    '$Transactions',
    '$Regiment',
    '$Id_client',
    '$Utilisateur',
    '$Nature',
    '$Heure',
    '$Nom_R_client'
)";

$result = mysqli_query($conn, $sql);

return $result;
}


//----------AJOUTER OPERATIONS ENGAGEMENT ACHAT ------------

function faire_depot_or_engagement(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Base,
    $PoidsAir,
    $PoidsEau,
    $Densite,
    $Carat,
    $Prix,
    $Montant,
    $Mouvement,
    $Regiment,
    $Id_client,
    $Utilisateur
) {

    global $conn;

    $company_id = (int) company_id_actuelle();
    $Heure = date("H:i:s");

    if ($company_id <= 0 || empty($Regiment)) {
        return false;
    }

    // Récupérer toutes les opérations du régiment
    $sql = "INSERT INTO table_engagement_achat (
                company_id,
                Dates,
                compteClient,
                NomClient,
                NomRepClient,
                Base,
                PoidsAir,
                PoidsEau,
                Densite,
                Carat,
                PrixUnitaire,
                Montant,
                Mouvement,
                Rgmt,
                idClient,
                NomUser,
                Heure
            )

            SELECT
                t.company_id,
                t.Dates,
                t.compteClient,
                t.NomClient,
                t.NomRepClient,
                t.Base,
                t.PoidsAir,
                t.PoidsEau,
                t.Densite,
                t.Carat,
                t.PrixUnitaire,
                t.Montant,
                t.Mouvement,
                t.Rgmt,
                t.idClient,
                t.NomUser,
                t.Heure

            FROM transaction_totale_or t

            WHERE t.Rgmt = ?
            AND t.company_id = ?

            ORDER BY t.Id ASC";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        error_log("Erreur préparation engagement : " . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $Regiment,
        $company_id
    );

    $result = mysqli_stmt_execute($stmt);

    if (!$result) {
        error_log(
            "Erreur insertion engagement : " .
            mysqli_stmt_error($stmt)
        );
    }

    $nombre_operations = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    return $result && $nombre_operations > 0;
}


//----------AJOUTER OPERATIONS ENGAGEMENT VENTE ------------

function faire_depot_or_engagement_vente(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Base,
    $PoidsAir,
    $PoidsEau,
    $Densite,
    $Carat,
    $Prix,
    $Montant,
    $Mouvement,
    $Regiment,
    $Id_client,
    $Utilisateur
) {

    global $conn;

    $company_id = (int) company_id_actuelle();
    $Heure = date("H:i:s");

    if ($company_id <= 0 || empty($Regiment)) {
        return false;
    }

    // Récupérer toutes les opérations du régiment
    $sql = "INSERT INTO table_engagement_vente (
                company_id,
                Dates,
                compteClient,
                NomClient,
                NomRepClient,
                Base,
                PoidsAir,
                PoidsEau,
                Densite,
                Carat,
                PrixUnitaire,
                Montant,
                Mouvement,
                Rgmt,
                idClient,
                NomUser,
                Heure
            )

            SELECT
                t.company_id,
                t.Dates,
                t.compteClient,
                t.NomClient,
                t.NomRepClient,
                t.Base,
                t.PoidsAir,
                t.PoidsEau,
                t.Densite,
                t.Carat,
                t.PrixUnitaire,
                t.Montant,
                t.Mouvement,
                t.Rgmt,
                t.idClient,
                t.NomUser,
                t.Heure

            FROM transaction_totale_or t

            WHERE t.Rgmt = ?
            AND t.company_id = ?

            ORDER BY t.Id ASC";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        error_log("Erreur préparation engagement : " . mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $Regiment,
        $company_id
    );

    $result = mysqli_stmt_execute($stmt);

    if (!$result) {
        error_log(
            "Erreur insertion engagement : " .
            mysqli_stmt_error($stmt)
        );
    }

    $nombre_operations = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    return $result && $nombre_operations > 0;
}


//----------AJOUTER OPERATIONS STOCK OR DEPOT------------

function faire_stock_depot_or(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Prix,
    $Quantite,
    $Montant_depot,
    $Montant_retrait,
    $Ancien_solde ,
    $Transactions,
    $Regiment,
    $Id_client,
    $Utilisateur,
    $Nature,
    $Nom_R_client
){

global $conn;

$Heure = date("H:i:s");
$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    return false;
}

$sql = "INSERT INTO stock_or
(company_id,

    Date,
    Compte,
    Client,
    R_client,
    Prix,
    Quantite,
    Montant_depot,
    Montant_retrait,
    Solde,
    Transactions,
    Regiment,
    Id_client,
    Utilisateur,
    Nature,
    Heure,
    Nom_R_client
)

VALUES
('$company_id',

    '$Date',
    '$Compte',
    '$Client',
    '$R_client',
    '$Prix',
    '$Quantite',
    '$Montant_depot',
    '$Montant_retrait',
    '$Ancien_solde',
    '$Transactions',
    '$Regiment',
    '$Id_client',
    '$Utilisateur',
    '$Nature',
    '$Heure',
    '$Nom_R_client'
)";

$result = mysqli_query($conn, $sql);

return $result;
}

//-----------OPERATION STOCK OR VENTE----------//
function faire_stock_vente_or(
    $Date,
    $Compte,
    $Client,
    $R_client,
    $Prix,
    $Quantite,
    $Montant_depot,
    $Montant_retrait,
    $Ancien_solde ,
    $Transactions,
    $Regiment,
    $Id_client,
    $Utilisateur,
    $Nature,
    $Nom_R_client
){

global $conn;

$Heure = date("H:i:s");
$company_id = (int) company_id_actuelle();

if ($company_id <= 0) {
    return false;
}

$sql = "INSERT INTO stock_or
(company_id,

    Date,
    Compte,
    Client,
    R_client,
    Prix,
    Quantite,
    Montant_depot,
    Montant_retrait,
    Solde,
    Transactions,
    Regiment,
    Id_client,
    Utilisateur,
    Nature,
    Heure,
    Nom_R_client
)

VALUES
('$company_id',

    '$Date',
    '$Compte',
    '$Client',
    '$R_client',
    '$Prix',
    '$Quantite',
    '$Montant_depot',
    '$Montant_retrait',
    '$Ancien_solde',
    '$Transactions',
    '$Regiment',
    '$Id_client',
    '$Utilisateur',
    '$Nature',
    '$Heure',
    '$Nom_R_client'
)";

$result = mysqli_query($conn, $sql);

return $result;
}
?>





