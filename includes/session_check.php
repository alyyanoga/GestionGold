<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// 30 minutes d'inactivité (au lieu de 5 secondes).
$timeout = 1800;
if (empty($_SESSION['Identifiant']) || empty($_SESSION['company_id'])) {
    header('Location: ../pages/login.php');
    exit;
}
if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) >= $timeout) {
    session_unset();
    session_destroy();
    header('Location: ../pages/login.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

// Vérifier à chaque requête que l'entreprise de la session est toujours active.
require_once __DIR__ . '/../serveur/bdd.php';
$company_id = (int)($_SESSION['company_id'] ?? 0);
$stmt_company = mysqli_prepare($conn, 'SELECT statut FROM entreprises WHERE id = ? LIMIT 1');
$company_active = false;
if ($stmt_company) {
    mysqli_stmt_bind_param($stmt_company, 'i', $company_id);
    mysqli_stmt_execute($stmt_company);
    $company_result = mysqli_stmt_get_result($stmt_company);
    $company_row = $company_result ? mysqli_fetch_assoc($company_result) : null;
    $company_active = $company_row && $company_row['statut'] === 'actif';
    mysqli_stmt_close($stmt_company);
}
if (!$company_active) {
    session_unset();
    session_destroy();
    header('Location: ../pages/login.php?suspended=1');
    exit;
}
