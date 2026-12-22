<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../serveur/bdd.php';

$message = '';
$table_disponible = false;
try {
    $check = mysqli_query($conn, "SELECT Id FROM administrateurs_generaux LIMIT 1");
    $table_disponible = ($check !== false);
} catch (Throwable $e) {
    $table_disponible = false;
}

if (!isset($_SESSION['csrf_admin_login'])) {
    $_SESSION['csrf_admin_login'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_connexion_admin'])) {
    if (!$table_disponible) {
        $message = "La table d'administration n'est pas installée. Contactez l'administrateur technique.";
    } elseif (!hash_equals($_SESSION['csrf_admin_login'], $_POST['csrf_token'] ?? '')) {
        $message = "La session du formulaire a expiré. Rechargez la page.";
    } else {
        $identifiant = trim($_POST['identifiant'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($identifiant === '' || $password === '') {
            $message = "Veuillez saisir votre identifiant et votre mot de passe.";
        } else {
            $stmt = mysqli_prepare($conn, "SELECT Id, Prenom, Nom, Identifiant, Password, Statut FROM administrateurs_generaux WHERE Identifiant = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $identifiant);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $admin = $result ? mysqli_fetch_assoc($result) : null;
                mysqli_stmt_close($stmt);

                if ($admin && (int)$admin['Statut'] === 1 && password_verify($password, $admin['Password'])) {
                    session_regenerate_id(true);
                    unset($_SESSION['Id'], $_SESSION['Prenom'], $_SESSION['Nom'], $_SESSION['Identifiant'], $_SESSION['Role'], $_SESSION['company_id'], $_SESSION['last_activity']);
                    $_SESSION['super_admin_id'] = (int)$admin['Id'];
                    $_SESSION['super_admin_prenom'] = $admin['Prenom'];
                    $_SESSION['super_admin_nom'] = $admin['Nom'];
                    $_SESSION['super_admin_last_activity'] = time();
                    header('Location: accueil_administrateur.php');
                    exit;
                }
                $message = "Identifiant ou mot de passe incorrect, ou compte suspendu.";
            } else {
                $message = "Erreur technique lors de la connexion.";
            }
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<body>
<div class="container py-5" style="max-width:480px">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h3 text-center mb-4"><i class="bi bi-shield-lock"></i> Administration générale</h1>
            <?php if ($message !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (!$table_disponible): ?>
                <div class="alert alert-warning">La table d'administration n'est pas installée. Importez d'abord le fichier SQL fourni.</div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_admin_login'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label" for="identifiant">Identifiant</label>
                    <input class="form-control" id="identifiant" name="identifiant" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Mot de passe</label>
                    <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-warning w-100" type="submit" name="btn_connexion_admin" <?= !$table_disponible ? 'disabled' : '' ?>>Se connecter</button>
            </form>
            <div class="text-center mt-3">
                <a href="configuration_administrateur.php">Configuration du premier administrateur</a><br>
                <a href="login.php">Retour à la connexion Gesco Gold</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
