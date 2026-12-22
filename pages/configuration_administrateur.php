<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../serveur/bdd.php';

$message = '';
$nombre_admins = null;
$table_disponible = false;

try {
    $check = mysqli_query($conn, "SELECT COUNT(*) AS total FROM administrateurs_generaux");
    if ($check) {
        $row = mysqli_fetch_assoc($check);
        $nombre_admins = (int)($row['total'] ?? 0);
        $table_disponible = true;
    }
} catch (Throwable $e) {
    $table_disponible = false;
}

if (!isset($_SESSION['csrf_admin_setup'])) {
    $_SESSION['csrf_admin_setup'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['creer_premier_admin'])) {
    if (!$table_disponible) {
        $message = "La table d'administration n'est pas installée. Importez d'abord le fichier SQL fourni.";
    } elseif ($nombre_admins !== 0) {
        $message = "La configuration initiale est déjà terminée. Cette page est désactivée.";
    } elseif (!hash_equals($_SESSION['csrf_admin_setup'], $_POST['csrf_token'] ?? '')) {
        $message = "La session du formulaire a expiré. Rechargez la page.";
    } else {
        $prenom = trim($_POST['prenom'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $identifiant = trim($_POST['identifiant'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        if ($prenom === '' || $nom === '' || $identifiant === '') {
            $message = "Veuillez remplir tous les champs.";
        } elseif (strlen($identifiant) > 190) {
            $message = "L'identifiant est trop long (190 caractères maximum).";
        } elseif (strlen($password) < 12) {
            $message = "Choisissez un mot de passe d'au moins 12 caractères.";
        } elseif ($password !== $confirmation) {
            $message = "Les deux mots de passe ne correspondent pas.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO administrateurs_generaux (Prenom, Nom, Identifiant, Password, Statut) VALUES (?, ?, ?, ?, 1)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssss", $prenom, $nom, $identifiant, $hash);
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Le premier administrateur général a été créé. Vous pouvez maintenant vous connecter.";
                    $nombre_admins = 1;
                    unset($_SESSION['csrf_admin_setup']);
                } else {
                    $message = "Impossible de créer le compte. Vérifiez que l'identifiant n'est pas déjà utilisé.";
                }
                mysqli_stmt_close($stmt);
            } else {
                $message = "Erreur technique lors de la préparation de la création du compte.";
            }
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<body>
<div class="container py-5" style="max-width:560px">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h3 mb-3">Configuration du premier administrateur général</h1>
            <?php if ($message !== ''): ?>
                <div class="alert alert-info"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if (!$table_disponible): ?>
                <div class="alert alert-warning">La table <strong>administrateurs_generaux</strong> n'existe pas encore. Importez le fichier <strong>01_creation_table_administrateurs_generaux.sql</strong> dans la base bdd_gestion.</div>
            <?php elseif ($nombre_admins > 0): ?>
                <div class="alert alert-success">Un administrateur général existe déjà. La création initiale est définitivement désactivée.</div>
                <a class="btn btn-warning" href="login_administrateur.php">Accéder à la connexion administrateur</a>
            <?php else: ?>
                <p class="text-muted">Cette page ne permet de créer que le tout premier compte. Elle se désactive automatiquement après sa création.</p>
                <form method="post" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_admin_setup'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label" for="prenom">Prénom</label>
                        <input class="form-control" id="prenom" name="prenom" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="nom">Nom</label>
                        <input class="form-control" id="nom" name="nom" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="identifiant">Identifiant administrateur</label>
                        <input class="form-control" id="identifiant" name="identifiant" maxlength="190" autocomplete="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Mot de passe (12 caractères minimum)</label>
                        <input class="form-control" type="password" id="password" name="password" minlength="12" autocomplete="new-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirmation">Confirmer le mot de passe</label>
                        <input class="form-control" type="password" id="confirmation" name="confirmation" minlength="12" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-warning w-100" type="submit" name="creer_premier_admin">Créer le premier administrateur</button>
                </form>
            <?php endif; ?>
            <a class="btn btn-link mt-3" href="login.php">Retour à la connexion Gesco Gold</a>
        </div>
    </div>
</div>
</body>
</html>
