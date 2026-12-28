<?php
// Authentification Gesco Gold - première préparation multi-entreprises
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../serveur/bdd.php';
$message = '';
if (isset($_GET['suspended'])) { $message = 'Votre entreprise est suspendue ou inactive. Contactez l’administrateur de Gesco Gold.'; }

if (isset($_POST['btn_connexion'])) {
    $identifiant = trim($_POST['txtIdentifiant'] ?? '');
    $password = $_POST['txtPassword'] ?? '';

    if ($identifiant === '' || $password === '') {
        $message = 'Veuillez saisir votre identifiant et votre mot de passe.';
    } else {
        // Compatibilité provisoire avec les mots de passe actuels.
        // Le passage à password_hash/password_verify sera réalisé séparément.
        $stmt = mysqli_prepare($conn, 'SELECT u.Id, u.Prenom, u.Nom, u.Identifiant, u.Role, u.company_id, u.Password, e.statut AS entreprise_statut FROM utilisateurs u LEFT JOIN entreprises e ON e.id = u.company_id WHERE u.Identifiant = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $identifiant);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($user && $user['entreprise_statut'] === 'actif' && (password_get_info((string)$user['Password'])['algo'] !== null ? password_verify($password, (string)$user['Password']) : hash_equals((string)$user['Password'], (string)$password))) {
                // Réduit le risque de fixation de session.
                session_regenerate_id(true);
                $_SESSION['Id'] = (int)$user['Id'];
                $_SESSION['Prenom'] = $user['Prenom'];
                $_SESSION['Nom'] = $user['Nom'];
                $_SESSION['Identifiant'] = $user['Identifiant'];
                $_SESSION['Role'] = $user['Role'];
                $_SESSION['company_id'] = (int)$user['company_id'];
                $_SESSION['last_activity'] = time();
                header('Location: main.php');
                exit;
            }
            if ($user && ($user['entreprise_statut'] ?? null) !== 'actif') {
                $message = 'Cette entreprise est suspendue. Contactez l’administrateur de Gesco Gold. Tel : 75 15 70 15 // 66 55 26 72';
            } else {
                $message = 'Identifiant ou mot de passe incorrect.';
            }
        } else {
            $message = 'Erreur technique lors de la connexion. Vérifiez la structure de la base.';
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>

<?php
// ==================================================
// CONNEXION GESCO GOLD
// ==================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../serveur/bdd.php';

$message = '';

if (isset($_GET['suspended'])) {
    $message = 'Votre entreprise est suspendue ou inactive. Contactez l’administrateur de Gesco Gold. Tel : 75 15 70 15 / 75 77 20 01';
}

// ==================================================
// TRAITEMENT DE LA CONNEXION
// ==================================================

if (isset($_POST['btn_connexion'])) {

    $identifiant = trim($_POST['txtIdentifiant'] ?? '');
    $password = $_POST['txtPassword'] ?? '';

    if ($identifiant === '' || $password === '') {

        $message = 'Veuillez saisir votre identifiant et votre mot de passe.';

    } else {

        $stmt = mysqli_prepare(
            $conn,
            'SELECT u.Id, u.Prenom, u.Nom, u.Identifiant,
                    u.Role, u.company_id, u.Password,
                    e.statut AS entreprise_statut
             FROM utilisateurs u
             LEFT JOIN entreprises e ON e.id = u.company_id
             WHERE u.Identifiant = ?
             LIMIT 1'
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, 's', $identifiant);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $user = $result ? mysqli_fetch_assoc($result) : null;

            mysqli_stmt_close($stmt);

            $mot_de_passe_valide = false;

            if ($user) {

                $mot_de_passe_enregistre = (string)$user['Password'];

                if (
                    password_get_info($mot_de_passe_enregistre)['algo'] !== null
                ) {
                    $mot_de_passe_valide = password_verify(
                        $password,
                        $mot_de_passe_enregistre
                    );
                } else {
                    $mot_de_passe_valide = hash_equals(
                        $mot_de_passe_enregistre,
                        (string)$password
                    );
                }
            }

            if (
                $user &&
                $user['entreprise_statut'] === 'actif' &&
                $mot_de_passe_valide
            ) {

                session_regenerate_id(true);

                $_SESSION['Id'] = (int)$user['Id'];
                $_SESSION['Prenom'] = $user['Prenom'];
                $_SESSION['Nom'] = $user['Nom'];
                $_SESSION['Identifiant'] = $user['Identifiant'];
                $_SESSION['Role'] = $user['Role'];
                $_SESSION['company_id'] = (int)$user['company_id'];
                $_SESSION['last_activity'] = time();

                header('Location: main.php');
                exit;

            } elseif (
                $user &&
                ($user['entreprise_statut'] ?? null) !== 'actif'
            ) {

                $message = 'Cette entreprise est suspendue. Contactez l’administrateur de Gesco Gold. Tel : 75 15 70 15 // 66 55 26 72';

            } else {

                $message = 'Identifiant ou mot de passe incorrect.';
            }

        } else {

            $message = 'Erreur technique lors de la connexion. Vérifiez la structure de la base.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<body>

<div class="login-page">

    <div class="login-container">

        <!-- LOGO ET NOM -->
        <div class="login-brand">

            <img src="../assets/icone/gold.ico"
                 alt="Icône or"
                 class="login-logo">

            <h1>GESCO GOLD</h1>

            <p>GESTION ET COMMERCE DE L'OR</p>

        </div>

        <!-- FORMULAIRE -->
        <form action="" method="POST"
              class="form-login"
              autocomplete="off">

            <h2>Connexion</h2>

            <p class="login-description">
                Connectez-vous à votre espace de gestion.
            </p>

            <!-- MESSAGE -->
            <?php if ($message !== ''): ?>

                <div class="message-erreur">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <!-- IDENTIFIANT -->
            <div class="login-input-group">

                <label for="txtIdentifiant">Identifiant</label>

                <div class="login-input">

                    <i class="bi bi-person-fill"></i>

                    <input
                        type="text"
                        id="txtIdentifiant"
                        name="txtIdentifiant"
                        placeholder="Votre identifiant"
                        autocomplete="username"
                        required
                    >

                </div>

            </div>

            <!-- MOT DE PASSE -->
            <div class="login-input-group">

                <label for="txtPassword">Mot de passe</label>

                <div class="login-input">

                    <i class="bi bi-lock-fill"></i>

                    <input
                        type="password"
                        id="txtPassword"
                        name="txtPassword"
                        placeholder="Votre mot de passe"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        id="togglePassword"
                        aria-label="Afficher le mot de passe"
                    >
                        <i class="bi bi-eye"></i>
                    </button>

                </div>

            </div>

            <!-- BOUTON CONNEXION -->
            <button
                type="submit"
                name="btn_connexion"
                class="login-submit"
            >
                <i class="bi bi-box-arrow-in-right"></i>
                Se connecter
            </button>

        </form>

        <!-- ACCES ADMINISTRATEUR GENERAL -->
        <div class="admin-access">

            <a href="login_administrateur.php">

                <i class="bi bi-shield-lock-fill"></i>

                Administration générale

            </a>

        </div>

        <!-- PIED DE PAGE -->
        <div class="login-footer">

            <p>© <?= date('Y') ?> GESCO GOLD</p>

            <span>Gestion professionnelle de l'or</span>

        </div>

    </div>

</div>

<!-- AFFICHER / MASQUER LE MOT DE PASSE -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const passwordInput = document.getElementById('txtPassword');
    const toggleButton = document.getElementById('togglePassword');

    if (passwordInput && toggleButton) {

        toggleButton.addEventListener('click', function () {

            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            toggleButton.innerHTML = isPassword
                ? '<i class="bi bi-eye-slash"></i>'
                : '<i class="bi bi-eye"></i>';

            toggleButton.setAttribute(
                'aria-label',
                isPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'
            );

        });

    }

});
</script>

<style>

/* ==========================================
   PAGE DE CONNEXION GESCO GOLD
   ========================================== */

.login-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px 15px;
    background: #f5f5f5;
    font-family: Arial, sans-serif;
}

/* CONTENEUR */

.login-container {
    width: 100%;
    max-width: 410px;
    background: #ffffff;
    border-radius: 14px;
    padding: 35px 30px 20px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
    border: 1px solid #eeeeee;
}

/* LOGO */

.login-brand {
    text-align: center;
    margin-bottom: 30px;
}

.login-logo {
    width: 75px;
    height: 75px;
    object-fit: contain;
    margin-bottom: 10px;
}

.login-brand h1 {
    font-size: 25px;
    font-weight: bold;
    color: #b8860b;
    margin: 0;
    letter-spacing: 2px;
}

.login-brand p {
    font-size: 10px;
    color: #777777;
    letter-spacing: 1.5px;
    margin-top: 6px;
}

/* FORMULAIRE */

.form-login h2 {
    text-align: center;
    font-size: 22px;
    color: #333333;
    font-weight: 600;
    margin-bottom: 5px;
}

.login-description {
    text-align: center;
    color: #888888;
    font-size: 13px;
    margin-bottom: 25px;
}

/* CHAMPS */

.login-input-group {
    margin-bottom: 18px;
}

.login-input-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #444444;
    margin-bottom: 7px;
}

.login-input {
    display: flex;
    align-items: center;
    border: 1px solid #dddddd;
    border-radius: 7px;
    padding: 0 12px;
    height: 48px;
    background: #ffffff;
}

.login-input:focus-within {
    border-color: #b8860b;
    box-shadow: 0 0 0 2px rgba(184,134,11,0.12);
}

.login-input > i {
    color: #b8860b;
    font-size: 18px;
    margin-right: 10px;
}

.login-input input {
    width: 100%;
    height: 100%;
    border: none;
    outline: none;
    background: transparent;
    font-size: 14px;
    color: #333333;
}

/* BOUTON MOT DE PASSE */

.password-toggle {
    border: none;
    background: transparent;
    color: #777777;
    font-size: 18px;
    cursor: pointer;
    padding: 5px;
}

/* BOUTON CONNEXION */

.login-submit {
    width: 100%;
    height: 48px;
    border: none;
    border-radius: 7px;
    background: #b8860b;
    color: #ffffff;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 8px;
    transition: background 0.2s;
}

.login-submit:hover {
    background: #96700a;
}

/* MESSAGE */

.message-erreur {
    background: #fff3f3;
    color: #b02a37;
    border: 1px solid #f1c6c8;
    border-radius: 6px;
    padding: 10px;
    font-size: 13px;
    margin-bottom: 18px;
}

/* ADMINISTRATION */

.admin-access {
    margin-top: 20px;
    text-align: center;
}

.admin-access a {
    display: block;
    padding: 11px;
    border: 1px solid #dddddd;
    border-radius: 7px;
    color: #555555;
    text-decoration: none;
    font-size: 13px;
    transition: all 0.2s;
}

.admin-access a i {
    color: #b8860b;
    margin-right: 7px;
}

.admin-access a:hover {
    background: #fffaf0;
    border-color: #b8860b;
    color: #96700a;
}

/* PIED DE PAGE */

.login-footer {
    text-align: center;
    margin-top: 25px;
    border-top: 1px solid #eeeeee;
    padding-top: 15px;
}

.login-footer p {
    color: #777777;
    font-size: 12px;
    margin-bottom: 3px;
}

.login-footer span {
    color: #aaaaaa;
    font-size: 11px;
}

/* TELEPHONE */

@media (max-width: 480px) {

    .login-container {
        padding: 28px 20px 18px;
    }

    .login-brand h1 {
        font-size: 22px;
    }

}

</style>

</body>
</html>

</html>
