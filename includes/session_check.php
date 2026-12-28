
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// 30 minutes d'inactivité
$timeout = 1800;

if (empty($_SESSION['Identifiant']) || empty($_SESSION['company_id'])) {
    header('Location: ../pages/login.php');
    exit;
}

if (
    isset($_SESSION['last_activity']) &&
    (time() - (int)$_SESSION['last_activity']) >= $timeout
) {
    session_unset();
    session_destroy();

    header('Location: ../pages/login.php?timeout=1');
    exit;
}

$_SESSION['last_activity'] = time();

// =====================================================
// CONNEXION À LA BASE DE DONNÉES
// =====================================================

require_once __DIR__ . '/../serveur/bdd.php';

$company_id = (int) $_SESSION['company_id'];

// =====================================================
// 1. VÉRIFIER LA DATE DE FIN DU DERNIER ABONNEMENT
// =====================================================

$stmt_abonnement = mysqli_prepare(
    $conn,
    "SELECT id, date_fin
     FROM abonnements
     WHERE company_id = ?
     ORDER BY id DESC
     LIMIT 1"
);

if (!$stmt_abonnement) {
    exit('Erreur lors de la vérification de l’abonnement.');
}

mysqli_stmt_bind_param($stmt_abonnement, 'i', $company_id);
mysqli_stmt_execute($stmt_abonnement);

$result_abonnement = mysqli_stmt_get_result($stmt_abonnement);
$abonnement = $result_abonnement
    ? mysqli_fetch_assoc($result_abonnement)
    : null;

mysqli_stmt_close($stmt_abonnement);

// =====================================================
// 2. SUSPENSION AUTOMATIQUE SI LA DATE EST DÉPASSÉE
// =====================================================

if (
    $abonnement &&
    !empty($abonnement['date_fin']) &&
    $abonnement['date_fin'] < date('Y-m-d')
) {

    $abonnement_id = (int) $abonnement['id'];

    // Suspendre le dernier abonnement
    $stmt_suspendre_abonnement = mysqli_prepare(
        $conn,
        "UPDATE abonnements
         SET statut = 'suspendu'
         WHERE id = ?
         AND statut = 'actif'"
    );

    if ($stmt_suspendre_abonnement) {
        mysqli_stmt_bind_param(
            $stmt_suspendre_abonnement,
            'i',
            $abonnement_id
        );

        mysqli_stmt_execute($stmt_suspendre_abonnement);
        mysqli_stmt_close($stmt_suspendre_abonnement);
    }

    // Suspendre également l'entreprise
    $stmt_suspendre_entreprise = mysqli_prepare(
        $conn,
        "UPDATE entreprises
         SET statut = 'suspendu'
         WHERE id = ?
         AND statut = 'actif'"
    );

    if ($stmt_suspendre_entreprise) {
        mysqli_stmt_bind_param(
            $stmt_suspendre_entreprise,
            'i',
            $company_id
        );

        mysqli_stmt_execute($stmt_suspendre_entreprise);
        mysqli_stmt_close($stmt_suspendre_entreprise);
    }
}

// =====================================================
// 3. VÉRIFIER QUE L'ENTREPRISE EST TOUJOURS ACTIVE
// =====================================================

$stmt_company = mysqli_prepare(
    $conn,
    "SELECT statut
     FROM entreprises
     WHERE id = ?
     LIMIT 1"
);

$company_active = false;

if ($stmt_company) {

    mysqli_stmt_bind_param($stmt_company, 'i', $company_id);
    mysqli_stmt_execute($stmt_company);

    $company_result = mysqli_stmt_get_result($stmt_company);

    $company_row = $company_result
        ? mysqli_fetch_assoc($company_result)
        : null;

    $company_active = (
        $company_row &&
        $company_row['statut'] === 'actif'
    );

    mysqli_stmt_close($stmt_company);
}

if (!$company_active) {

    session_unset();
    session_destroy();

    header('Location: ../pages/login.php?suspended=1');
    exit;
}
