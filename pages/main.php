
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

?>

<body>

    <?php
    include "../includes/nav_index.php";
    ?>

    <div class="main-container">

        <div class="fond-img">

            <img
                class="img"
                src="<?= htmlspecialchars($image_fond, ENT_QUOTES, 'UTF-8') ?>"
                alt="Image de fond de l'entreprise">

        </div>

    </div>

</body>
</html>
