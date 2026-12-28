
<?php
require_once __DIR__ . '/../includes/session_check.php';

include "../includes/header.php";
include(__DIR__ . "/../functions/functions.php");
include "../includes/aside.php";

// ==================================================
// RECUPERATION DE L'IMAGE DE FOND DE L'ENTREPRISE
// ==================================================

$company_id = (int)($_SESSION['company_id'] ?? 0);

$image_fond = '../assets/images/fond_img.png';

if ($company_id > 0) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT image_fond
         FROM entreprises
         WHERE id = ?
         LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, 'i', $company_id);
        mysqli_stmt_execute($stmt);

        $resultat = mysqli_stmt_get_result($stmt);
        $entreprise = $resultat ? mysqli_fetch_assoc($resultat) : null;

        mysqli_stmt_close($stmt);

        if (!empty($entreprise['image_fond'])) {

            $chemin = __DIR__ . '/../' . $entreprise['image_fond'];

            if (is_file($chemin)) {
                $image_fond = '../' . $entreprise['image_fond'];
            }
        }
    }
}

// ==================================================
// INFORMATIONS SUR L'ABONNEMENT DE L'ENTREPRISE
// ==================================================

date_default_timezone_set('Africa/Bamako');

$abonnement_info = null;

if ($company_id > 0) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT date_fin, statut
         FROM abonnements
         WHERE company_id = ?
         ORDER BY id DESC
         LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, 'i', $company_id);
        mysqli_stmt_execute($stmt);

        $resultat = mysqli_stmt_get_result($stmt);

        $abonnement_info = $resultat
            ? mysqli_fetch_assoc($resultat)
            : null;

        mysqli_stmt_close($stmt);
    }
}

// Calcul du nombre de jours restants
$jours_restants = null;
$date_fin_affichee = '';

if (!empty($abonnement_info['date_fin'])) {

    $date_fin = new DateTime($abonnement_info['date_fin']);
    $aujourd_hui = new DateTime(date('Y-m-d'));

    $jours_restants = (int)$aujourd_hui->diff($date_fin)->format('%r%a');

    $date_fin_affichee = $date_fin->format('d/m/Y');
}

?>



<body>

    <?php
    include "../includes/nav_index.php";
    ?>

    <div class="main-container">

    <?php if (
    $abonnement_info
    && $jours_restants !== null
    && $jours_restants <= 3
): ?>

        <div class="notification-abonnement" id="notificationAbonnement">

    <button
        type="button"
        class="fermer-notification"
        onclick="document.getElementById('notificationAbonnement').style.display='none';"
        aria-label="Fermer la notification">
        &times;
    </button>

    <div class="notification-abonnement-titre">
        <i class="bi bi-calendar-check"></i>
        Informations sur votre abonnement
    </div>

        <div class="notification-abonnement-date">
            Date de fin :
            <strong><?= htmlspecialchars($date_fin_affichee) ?></strong>
        </div>

        <?php if ($abonnement_info['statut'] !== 'actif'): ?>

            <div class="notification-abonnement-danger">
                <i class="bi bi-exclamation-triangle"></i>
                Votre abonnement est suspendu.
            </div>

        <?php elseif ($jours_restants < 0): ?>

            <div class="notification-abonnement-danger">
                Votre abonnement est expiré.
            </div> <br>
              <div class="administrateur_contact">
                <strong>Contacter : 75 15 70 15 // 66 55 26 72</strong>
            </div>
            
            

        <?php elseif ($jours_restants === 0): ?>

            <div class="notification-abonnement-warning">
                Votre abonnement expire aujourd'hui !
            </div><br>
            <div class="administrateur_contact">
                <strong>Contacter : 75 15 70 15 // 66 55 26 72</strong>
            </div>

        <?php else: ?>

            <div class="notification-abonnement-jours">
                <strong><?= $jours_restants ?></strong>
                jour<?= $jours_restants > 1 ? 's' : '' ?> restant<?= $jours_restants > 1 ? 's' : '' ?>
            </div><br>
              <div class="administrateur_contact">
                <strong>Contacter : 75 15 70 15 // 66 55 26 72</strong>
            </div>

        <?php endif; ?>

    </div>

<?php endif; ?>

        <div class="fond-img">

            <img
                class="img"
                src="<?= htmlspecialchars($image_fond, ENT_QUOTES, 'UTF-8') ?>"
                alt="Image de fond de l'entreprise">

        </div>

    </div>

</body>
</html>
