
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Supprimer les informations du super-administrateur
unset(
    $_SESSION['super_admin_id'],
    $_SESSION['super_admin_prenom'],
    $_SESSION['super_admin_nom'],
    $_SESSION['super_admin_last_activity']
);

// Détruire complètement la session
$_SESSION = array();

// Supprimer le cookie de session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Détruire la session PHP
session_destroy();

// Rediriger vers la connexion administrateur
header('Location: login_administrateur.php');
exit;
